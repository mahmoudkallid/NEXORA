<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Mall;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class StoreSettingsController extends Controller
{
    public function update(Request $request)
    {
        Gate::authorize('store.configure');
        $data = $this->validated($request);
        $newFiles = [];
        $oldFiles = [];
        try {
            DB::transaction(function () use ($request, $data, &$newFiles, &$oldFiles) {
                $mall = Mall::whereKey($request->user()->store->mall_id)->lockForUpdate()->firstOrFail();
                $actor = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                $store = Store::where('mall_id', $mall->id)->whereKey($actor->store_id)->lockForUpdate()->firstOrFail();
                abort_unless($actor->canEnterPortal('vendor') && $actor->version === (int) $request->session()->get('nexora.vendor.version', 0) && $mall->status === 'active', 403);
                Gate::forUser($actor)->authorize('store.configure');
                abort_unless($store->version === (int) $data['version'], 409, 'تغيّرت بيانات المتجر. حدّث الصفحة قبل الحفظ.');
                $store->fill(collect($data)->only(['name', 'category', 'description'])->all());
                $preferences = $store->preference()->firstOrNew();
                $preferences->fill(['contact' => $data['contact'] ?? '', 'hours' => $data['hours'] ?? '', 'compact' => $data['compact']]);
                foreach (['logo', 'hero'] as $kind) {
                    if ($request->hasFile($kind.'_file')) {
                        $field = $kind.'_path';
                        if ($preferences->$field) {
                            $oldFiles[] = $preferences->$field;
                        }
                        $path = $request->file($kind.'_file')->store('store-branding', 'local');
                        if ($path === false) {
                            throw new \RuntimeException('تعذّر حفظ صورة المتجر. أعد المحاولة.');
                        }
                        $newFiles[] = $path;
                        $preferences->$field = $path;
                    }
                }
                $store->version++;
                $store->save();
                $preferences->save();
            });
        } catch (Throwable $error) {
            foreach ($newFiles as $path) {
                Storage::disk('local')->delete($path);
            }throw $error;
        }
        foreach ($oldFiles as $path) {
            Storage::disk('local')->delete($path);
        }

        return response()->json(['message' => 'حُفظت هوية المتجر وإعداداته.'])->header('Cache-Control', 'no-store');
    }

    protected function validated(Request $request): array
    {
        $image = ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', function ($name, $file, $fail) {
            if ($file->getSize() > 550000 || @getimagesize($file->getRealPath()) === false) {
                $fail('اختر صورة صالحة بحجم أقصى 550000 بايت.');
            }
        }];

        return $request->validate(['version' => ['required', 'integer', 'min:0'], 'name' => ['required', 'string', 'min:2', 'max:100'],
            'category' => ['required', Rule::in(array_keys(Store::CATEGORIES))], 'description' => ['nullable', 'string', 'max:1500'],
            'contact' => ['nullable', 'string', 'max:160'], 'hours' => ['nullable', 'string', 'max:160'], 'compact' => ['required', 'in:yes,no'],
            'logo_file' => $image, 'hero_file' => $image, 'store_id' => ['prohibited'], 'mall_id' => ['prohibited'],
            'floor_id' => ['prohibited'], 'status' => ['prohibited'], 'hero_path' => ['prohibited'], 'logo_path' => ['prohibited']]);
    }

    public function photo(Request $request, int $store, string $kind)
    {
        Gate::authorize('store.view');
        $record = Store::accessibleTo($request->user())->whereKey($store)->with('preference')->firstOrFail();

        return $this->image($record, $kind);
    }

    public function publicPhoto(int $store, string $kind)
    {
        return $this->image(Store::published()->without('contentTranslations')->whereKey($store)->with('preference')->firstOrFail(), $kind, true);
    }

    protected function image(Store $store, string $kind, bool $revalidate = false)
    {
        abort_unless(in_array($kind, ['logo', 'hero'], true), 404);
        $path = $store->preference?->{$kind.'_path'};
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $file = Storage::disk('local')->path($path);
        $response = response()->file($file, ['Cache-Control' => $revalidate ? 'private, no-cache' : 'no-store', 'X-Content-Type-Options' => 'nosniff']);
        $response->setPrivate();
        if ($revalidate) {
            $response->setEtag(hash('sha256', $path.'|'.filemtime($file).'|'.filesize($file)));
            $response->isNotModified(request());
        }

        return $response;
    }
}
