<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Mall;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class OwnerMallController extends Controller
{
    public function index()
    {
        Gate::authorize('mall.view');

        return response()->json(['malls' => Mall::withTrashed()->orderBy('name')->orderBy('id')->get()->map->ownerData()])
            ->header('Cache-Control', 'no-store');
    }

    public function store(Request $request)
    {
        Gate::authorize('mall.create');

        return $this->save($request, new Mall, $this->validated($request));
    }

    public function update(Request $request, Mall $mall)
    {
        Gate::authorize('mall.update');

        return $this->save($request, $mall, $this->validated($request, $mall));
    }

    public function updateStatus(Request $request, Mall $mall)
    {
        Gate::authorize('mall.update');
        $data = $request->validate([
            'state' => ['required', Rule::in(['active', 'paused'])],
            'version' => ['required', 'integer', 'min:0'],
        ]);
        $mall = DB::transaction(function () use ($mall, $data) {
            $mall = $this->locked($mall, $data['version']);
            $mall->status = $data['state'] === 'active' ? 'active' : 'inactive';
            $mall->version++;
            if ($mall->trashed()) {
                $mall->restore();
            } else {
                $mall->save();
            }

            return $mall;
        });

        return response()->json(['mall' => $mall->ownerData()]);
    }

    public function destroy(Request $request, Mall $mall)
    {
        Gate::authorize('mall.update');
        $data = $request->validate(['version' => ['required', 'integer', 'min:0']]);
        $mall = DB::transaction(function () use ($mall, $data) {
            $mall = $this->locked($mall, $data['version']);
            abort_if($mall->trashed(), 409, 'المول محذوف بالفعل. أغلق النافذة وأعد تحميل القائمة.');
            $mall->version++;
            $mall->save();
            $mall->delete();

            return $mall;
        });

        return response()->json(['mall' => $mall->ownerData()]);
    }

    public function cover(Mall $mall)
    {
        Gate::authorize('mall.view');
        abort_unless($mall->cover_path && Storage::disk('local')->exists($mall->cover_path), 404);

        return response()->file(Storage::disk('local')->path($mall->cover_path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    protected function validated(Request $request, ?Mall $mall = null): array
    {
        return $request->validate([
            'name' => ['bail', 'required', 'string', 'max:100', Rule::unique('malls')->where('city', is_string($request->input('city')) ? $request->input('city') : null)->ignore($mall)],
            'city' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:600'],
            'state' => ['required', Rule::in(['active', 'paused'])],
            // 'cover' => ['required', Rule::in($mall?->cover_path ? [...Mall::COVERS, 'stored'] : Mall::COVERS)],

            'cover_file' => ['bail', $mall ? 'nullable' : 'required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', function ($attribute, $file, $fail) {
                if ($file->getSize() > 1000000) {
                    $fail('اختر صورة JPEG أو PNG أو WebP بحجم أقصى 1000 كيلوبايت.');
                }
                if (@getimagesize($file->getRealPath()) === false) {
                    $fail('تعذّر قراءة الصورة المرفوعة. اختر صورة صالحة.');
                }
            }],
            'version' => [$mall ? 'required' : 'prohibited', 'integer', 'min:0'],
        ], [
            'name.unique' => 'مول بنفس الاسم والمدينة مسجل مسبقًا، بما فيه المحذوفات.',
            // 'cover.in' => 'اختر غلافًا من المشروع أو ارفع صورة صالحة.',
            'cover_file.image' => 'الملف المرفوع ليس صورة صالحة.',
            'cover_file.mimes' => 'اختر صورة JPEG أو PNG أو WebP فقط.',
        ]);
    }

    protected function save(Request $request, Mall $mall, array $data)
    {
        $creating = ! $mall->exists;
        $newCover = null;
        $oldCover = null;
        try {
            $mall = DB::transaction(function () use ($request, $mall, $data, $creating, &$newCover, &$oldCover) {
                if (! $creating) {
                    $mall = $this->locked($mall, $data['version']);
                    abort_if($mall->trashed(), 409, 'استعد المول من المحذوفات قبل تعديل بياناته.');
                } else {
                    $mall->slug = 'mall-'.Str::uuid();
                }
                $oldCover = $mall->cover_path;
                $mall->fill(collect($data)->only(['name', 'city', 'description'])->all());
                $mall->status = $data['state'] === 'active' ? 'active' : 'inactive';
                // if ($data['cover'] !== 'stored') {
                //     $mall->cover = $data['cover'];
                //     $mall->cover_path = null;
                // }
                if ($request->hasFile('cover_file')) {
                    $newCover = $request->file('cover_file')->store('mall-covers', 'local');
                    abort_unless($newCover, 500, 'تعذّر حفظ صورة الغلاف. أعد المحاولة.');
                    $mall->cover_path = $newCover;
                }
                $mall->version = ($mall->version ?? 0) + 1;
                $mall->save();

                return $mall;
            });
        } catch (Throwable $exception) {
            if ($newCover) {
                Storage::disk('local')->delete($newCover);
            }
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['name' => 'مول بنفس الاسم والمدينة مسجل مسبقًا، بما فيه المحذوفات.']);
            }
            throw $exception;
        }
        if ($oldCover && $oldCover !== $mall->cover_path) {
            Storage::disk('local')->delete($oldCover);
        }

        return response()->json(['mall' => $mall->ownerData()], $creating ? 201 : 200);
    }

    protected function locked(Mall $mall, int $version): Mall
    {
        $mall = Mall::withTrashed()->lockForUpdate()->findOrFail($mall->id);
        abort_unless($mall->version === $version, 409, 'تغيّرت بيانات المول في جلسة أخرى. أغلق النافذة وافتحها مجددًا قبل الحفظ.');

        return $mall;
    }
}
