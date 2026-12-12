<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ShoppingCart extends Model
{
    public const LIMIT = 300;

    protected $fillable = ['user_id', 'visitor_key'];

    protected $hidden = ['visitor_key'];

    protected array $reconciledProducts = [];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(CartItem::class);
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function context(): string
    {
        return hash_hmac('sha256', 'shopping:'.$this->id, config('app.key'));
    }

    // Call inside a transaction. Identity always comes from the session, never input.
    public static function forRequest(Request $request): self
    {
        $user = Auth::guard('web')->user();
        $verified = $user?->canEnterPortal('customer') && (! $user->hasEnabledTwoFactorAuthentication()
            || $request->session()->get('nexora.two_factor.web') === (string) $user->id);
        if ($verified && (int) $user->version !== (int) $request->session()->get('nexora.customer.version', 0)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $verified = false;
        }
        if ($verified) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->canEnterPortal('customer'), 403);
            Gate::forUser($user)->authorize('customer.account');
            $cart = self::firstOrCreate(['user_id' => $user->id]);
        } else {
            $token = $request->session()->get('nexora.shopping.visitor');
            if (! is_string($token) || strlen($token) !== 64) {
                $token = Str::random(64);
                $request->session()->put('nexora.shopping.visitor', $token);
            }
            $cart = self::firstOrCreate(['visitor_key' => hash('sha256', $token)]);
        }

        return self::whereKey($cart->id)->lockForUpdate()->firstOrFail();
    }

    public static function stateFor(Request $request): array
    {
        return DB::transaction(function () use ($request) {
            $cart = self::forRequest($request);
            $notices = array_merge($request->session()->pull('nexora.shopping.notices', []), $cart->reconcile());

            return $cart->snapshot($notices);
        }, 3);
    }

    public static function selection(Product $product, ?string $color, ?string $size): ?ProductVariant
    {
        $colors = $product->colors;
        $sizes = $product->sizes ?? [];
        if (($colors->isNotEmpty() ? ! $colors->contains('public_key', $color) : $color !== null)
            || ($sizes ? ! in_array($size, $sizes, true) : $size !== null)) {
            throw ValidationException::withMessages(['selection' => 'اختر لونًا ومقاسًا متاحين لهذا المنتج.']);
        }
        $variant = $product->variants->firstWhere('variant_key', ($color ?? '').'|'.($size ?? ''));
        if (($colors->isNotEmpty() || $sizes) && ! $variant) {
            throw ValidationException::withMessages(['selection' => 'هذا الخيار لم يعد متاحًا. حدّث المنتج واختر مجددًا.']);
        }

        return $variant;
    }

    public function addProduct(Product $product, ?ProductVariant $variant, int $quantity, bool $clamp = false): void
    {
        $key = hash('sha256', $product->id.'|'.($variant?->id ?? 'simple'));
        $item = $this->items()->where('selection_key', $key)->first();
        $available = $variant?->stock ?? $product->stock;
        $wanted = ($item?->quantity ?? 0) + $quantity;
        if (! $clamp && $wanted > $available) {
            throw ValidationException::withMessages(['quantity' => 'الكمية المطلوبة تتجاوز المتاح حاليًا لهذا اللون والمقاس.']);
        }
        $wanted = min($wanted, $available);
        if (! $wanted) {
            return;
        }
        if (! $item && $this->items()->count() >= self::LIMIT) {
            if ($clamp) {
                return;
            }
            throw ValidationException::withMessages(['quantity' => 'وصلت السلة إلى الحد الأقصى لعدد الاختيارات.']);
        }
        $this->items()->updateOrCreate(['selection_key' => $key], [
            'product_id' => $product->id, 'product_variant_id' => $variant?->id, 'quantity' => $wanted,
        ]);
    }

    public function reconcile(?Collection $products = null): array
    {
        $items = $this->items()->get();
        $products ??= Product::published()->with(['colors', 'variants'])->whereIn('id', $items->pluck('product_id'))->get()->keyBy('id');
        $changed = false;
        foreach ($items as $item) {
            $product = $products->get($item->product_id);
            $variant = $product?->variants->firstWhere('id', $item->product_variant_id);
            $valid = $product && ($item->product_variant_id ? $variant !== null : $product->variants->isEmpty());
            $available = $valid ? ($variant?->stock ?? $product->stock) : 0;
            if (! $available) {
                $this->reconciledProducts[] = $item->product_id;
                $item->delete();
                $changed = true;
            } elseif ($item->quantity > $available) {
                $item->update(['quantity' => $available]);
                $changed = true;
            }
        }
        if ($changed) {
            $this->bump();
        }

        return $changed ? ['تحدّثت السلة حسب المنتجات والكميات المتاحة حاليًا.'] : [];
    }

    public function bump(): void
    {
        $this->version++;
        $this->save();
    }

    public function snapshot(array $notices = [], ?int $extraProduct = null): array
    {
        $items = $this->items()->orderBy('id')->get();
        $favorites = $this->favorites()->orderBy('id')->pluck('product_id');
        $ids = $items->pluck('product_id')->merge($favorites)->merge($this->reconciledProducts)->push($extraProduct)->filter()->unique();
        $products = Product::published()->with(['store.mall.preference', 'store.floor', 'colors', 'variants'])->whereIn('id', $ids)->get()->keyBy('id');
        $rows = [];
        $total = 0;
        foreach ($items as $item) {
            $product = $products->get($item->product_id);
            if (! $product) {
                continue;
            }
            $variant = $product->variants->firstWhere('id', $item->product_variant_id);
            if ($item->product_variant_id && ! $variant) {
                continue;
            }
            $color = $variant?->color_id ? $product->colors->firstWhere('id', $variant->color_id)?->public_key : null;
            $size = $variant?->size ?: null;
            $cents = $product->pricingAt()['cents'] * $item->quantity;
            $total += $cents;
            $rows[] = [
                'id' => (string) $item->id,
                'key' => json_encode([(string) $product->id, $color, $size], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'productId' => (string) $product->id, 'storeId' => (string) $product->store_id,
                'color' => $color, 'size' => $size, 'quantity' => $item->quantity,
                'lineTotal' => self::decimal($cents),
            ];
        }

        return [
            'context' => $this->context(), 'version' => $this->version, 'customer' => $this->user_id !== null,
            'items' => $rows, 'favorites' => $favorites->filter(fn ($id) => $products->has($id))->map(fn ($id) => (string) $id)->values()->all(),
            'total' => self::decimal($total), 'count' => array_sum(array_column($rows, 'quantity')),
            'products' => $products->map(fn ($product) => $product->publicData())->values()->all(),
            'stores' => $products->pluck('store')->unique('id')->map(fn ($store) => $store->publicData())->values()->all(),
            'unavailable' => $ids->diff($products->keys())->map(fn ($id) => (string) $id)->values()->all(),
            'notices' => array_values(array_unique($notices)), 'csrfToken' => csrf_token(),
        ];
    }

    public static function decimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    // Login calls this only after credentials and any enabled 2FA challenge succeed.
    public static function mergeGuest(Request $request, User $user, bool $twoFactorVerified): array
    {
        abort_unless($user->canEnterPortal('customer') && (! $user->hasEnabledTwoFactorAuthentication() || $twoFactorVerified), 403);
        $token = $request->session()->get('nexora.shopping.visitor');
        if (! is_string($token) || strlen($token) !== 64) {
            return [];
        }

        return DB::transaction(function () use ($user, $token) {
            $actor = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($actor->canEnterPortal('customer'), 403);
            $target = self::firstOrCreate(['user_id' => $actor->id]);
            $guest = self::where('visitor_key', hash('sha256', $token))->first();
            if (! $guest) {
                return [];
            }
            $locked = self::whereIn('id', [$target->id, $guest->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $target = $locked->get($target->id);
            $guest = $locked->get($guest->id);
            $target->reconcile();
            $guest->reconcile();
            $items = $guest->items()->with('product.colors', 'product.variants')->get();
            foreach ($items as $item) {
                if (! $item->product) {
                    continue;
                }
                $variant = $item->product->variants->firstWhere('id', $item->product_variant_id);
                $target->addProduct($item->product, $variant, $item->quantity, true);
            }
            foreach ($guest->favorites()->pluck('product_id') as $id) {
                if ($target->favorites()->count() < self::LIMIT) {
                    $target->favorites()->firstOrCreate(['product_id' => $id]);
                }
            }
            ShoppingImport::where('shopping_cart_id', $guest->id)->update(['shopping_cart_id' => $target->id]);
            $hadChoices = $items->isNotEmpty() || $guest->favorites()->exists();
            if ($hadChoices) {
                $target->bump();
            }
            $guest->delete();

            return $hadChoices ? ['اندمجت اختيارات زيارتك مع سلة حسابك ومفضلتك ضمن الكميات المتاحة.'] : [];
        }, 3);
    }
}
