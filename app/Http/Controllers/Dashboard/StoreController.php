<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StoreController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('store.view');

        return response()->json(Store::accessibleTo($request->user())->with(['mall', 'floor'])->paginate(10))
            ->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, int $store)
    {
        Gate::authorize('store.view');

        return response()->json(Store::accessibleTo($request->user())->with(['mall', 'floor'])->findOrFail($store))
            ->header('Cache-Control', 'no-store');
    }

    public function store(Request $request)
    {
        Gate::authorize('store.create');

        return $this->save($request, new Store);
    }

    public function update(Request $request, int $store)
    {
        Gate::authorize('store.update');

        return $this->save($request, $this->scopedStore($request, $store));
    }

    public function updateStatus(Request $request, int $store)
    {
        Gate::authorize('store.update');

        return $this->save($request, $this->scopedStore($request, $store), true);
    }

    protected function scopedStore(Request $request, int $id): Store
    {
        $mall = $request->user()->mall;
        abort_unless($mall, 403, 'الحساب غير مرتبط بمول.');

        return $mall->stores()->findOrFail($id);
    }

    protected function validated(Request $request, ?Store $store = null, bool $stateOnly = false): array
    {
        return $request->validate([
            'name' => [$stateOnly ? 'prohibited' : 'required', 'string', 'max:100'],

'category' => [
    $stateOnly ? 'prohibited' : 'required',
    Rule::exists('categories', 'code')->where(function ($query) use ($store) {
        $query->whereNull('deleted_at')
            ->where(function ($q) use ($store) {
                $q->where('is_visible', true);

                if ($store?->exists && $store->category) {
                    $q->orWhere('code', $store->category);
                }
            });
    }),
],
            'floor' => [$stateOnly ? 'prohibited' : 'required', 'integer', Rule::exists('floors', 'id')->where('mall_id', $request->user()->mall_id)],
            'unit' => [$stateOnly ? 'prohibited' : 'required', 'string', 'max:100'],
            'description' => [$stateOnly ? 'prohibited' : 'nullable', 'string', 'max:1500'],

            'hero_file' => $stateOnly ? ['prohibited'] : [
                'bail', $store?->exists ? 'nullable' : 'required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:977',
                function ($attribute, $file, $fail) {
                    if ($file->getSize() > 1000000 || @getimagesize($file->getRealPath()) === false) {
                        $fail('اختر صورة عرض JPEG أو PNG أو WebP بحجم لا يتجاوز 1 ميغابايت.');
                    }
                },
            ],
            'logo_file' => $stateOnly ? ['prohibited'] : [
                'bail', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:977',
                function ($attribute, $file, $fail) {
                    if ($file->getSize() > 1000000 || @getimagesize($file->getRealPath()) === false) {
                        $fail('اختر شعار JPEG أو PNG أو WebP بحجم لا يتجاوز 1 ميغابايت.');
                    }
                },
            ],
            'hero_path' => ['prohibited'], 'logo_path' => ['prohibited'],

            'state' => ['required', Rule::in($stateOnly ? ['active', 'paused'] : ['active', 'paused', 'pending'])],
            'version' => [$store?->exists ? 'required' : 'prohibited', 'integer', 'min:0'],
            'mall_id' => ['prohibited'], 'floor_id' => ['prohibited'], 'slug' => ['prohibited'],
            'status' => ['prohibited'], 'pending_approval' => ['prohibited'], 'id' => ['prohibited'],
        ], [
            'floor.required' => 'أضف طابقًا من قسم الطوابق والإشغال قبل إنشاء المتجر.',
            'floor.exists' => 'اختر طابقًا من المول نفسه.',
            'unit.required' => 'أدخل رقم الوحدة أو موقع المتجر داخل الطابق.',
            'category.exists' => 'اختر فئة من الفئات المتاحة.',
        ]);
    }

    protected function save(Request $request, Store $store, bool $stateOnly = false)
    {
        $creating = ! $store->exists;
        $mall = $request->user()->mall;
        abort_unless($mall, 403, 'الحساب غير مرتبط بمول.');
        $newFiles = [];
        $oldFiles = [];
        try {
            $store = DB::transaction(function () use ($request, $store, $stateOnly, $creating, $mall, &$newFiles, &$oldFiles) {
                $mall = $mall->newQuery()->lockForUpdate()->findOrFail($mall->id);
                abort_unless($mall->status === 'active', 403, 'المول موقوف.');
                if (! $creating) {
                    $store = $mall->stores()->lockForUpdate()->findOrFail($store->id);
                }
                $data = $this->validated($request, $creating ? null : $store, $stateOnly);
                abort_if(! $creating && $store->version !== (int) $data['version'], 409, 'تغيرت بيانات المتجر. حدّث الصفحة قبل إعادة المحاولة.');
                if (! $stateOnly) {
                    $floor = $mall->floors()->lockForUpdate()->findOrFail($data['floor']);
                    if (Store::withTrashed()->where('floor_id', $floor->id)->where('unit', $data['unit'])
                        ->when(! $creating, fn ($query) => $query->where('id', '<>', $store->id))->exists()) {
                        throw ValidationException::withMessages(['unit' => 'هذه الوحدة محجوزة لمتجر آخر في الطابق نفسه، حتى إن كان موقوفًا أو بانتظار الموافقة.']);
                    }
                    $store->fill(collect($data)->only(['name', 'category', 'unit', 'description'])->all());
                    $store->floor_id = $floor->id;
                } elseif ($data['state'] === 'active') {
                    $floor = $mall->floors()->lockForUpdate()->find($store->floor_id);
                    if (! $floor || $store->unit === null || $store->unit === '' || ! \App\Models\Category::query()
    ->where('code', $store->category)
    ->exists()) {
                        throw ValidationException::withMessages(['state' => 'أكمل بيانات الطابق والوحدة والفئة من تعديل المتجر قبل تفعيله.']);
                    }
                }
                if ($data['state'] === 'active') {
                    $floor->assertCapacity($creating ? null : $store);
                }
                if ($creating) {
                    $store->mall_id = $mall->id;
                    $store->slug = 'store-'.Str::uuid();
                }
                $store->status = $data['state'] === 'active' ? 'active' : 'inactive';
                $store->pending_approval = $data['state'] === 'pending';
                $store->version = ($store->version ?? 0) + 1;
                
                $store->save();
                if (! $stateOnly) {
                    $preferences = $store->preference()->firstOrNew();
                    foreach (['hero', 'logo'] as $kind) {
                        if (! $request->hasFile($kind.'_file')) {
                            continue;
                        }
                        $field = $kind.'_path';
                        $path = $request->file($kind.'_file')->store('store-branding', 'local');
                        if ($path === false) {
                            throw new \RuntimeException('تعذّر حفظ صورة المتجر. أعد المحاولة.');
                        }
                        $newFiles[] = $path;
                        if ($preferences->$field) {
                            $oldFiles[] = $preferences->$field;
                        }
                        $preferences->$field = $path;
                    }
                    if ($newFiles) {
                        $preferences->save();
                    }
                }

                return $store;
            });
        } catch (\Throwable $exception) {
            foreach ($newFiles as $path) {
                Storage::disk('local')->delete($path);
            }
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['unit' => 'الوحدة مستخدمة مسبقاً. اختر وحدة أخرى ضمن الطابق.']);
            }
            throw $exception;
        }
        // A failed transaction must never remove either previously saved image.
        foreach ($oldFiles as $path) {
            Storage::disk('local')->delete($path);
        }

        return response()->json(['store' => $store->managerData()], $creating ? 201 : 200);
    }
}
