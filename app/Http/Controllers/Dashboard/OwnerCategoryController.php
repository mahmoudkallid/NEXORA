<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class OwnerCategoryController extends Controller
{
    public function store(Request $request)
    {
        return $this->save($request);
    }

    public function update(Request $request, Category $category)
    {
        return $this->save($request, $category);
    }

    private function save(Request $request, ?Category $category = null)
    {
        Gate::authorize('platform.configure');

        $creating = $category === null;

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
            'is_visible' => ['required', 'boolean'],
            'image_file' => [
                $creating ? 'required' : 'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                function ($attribute, $value, $fail) {
                    if ($value->getSize() > 1000000 ||
                        @getimagesize($value->getRealPath()) === false) {
                        $fail('اختر صورة صالحة بحجم لا يتجاوز 1 ميغابايت.');
                    }
                },
            ],
            'code' => ['prohibited'],
            'image_path' => ['prohibited'],
            'id' => ['prohibited'],
        ]);

        $newFile = null;
        $oldFile = null;

        try {
            $category = DB::transaction(function () use (
                $request, $data, $category, &$newFile, &$oldFile
            ) {
                if ($category) {
                    $category = Category::whereKey($category->id)
                        ->lockForUpdate()
                        ->firstOrFail();
                } else {
                    $category = new Category;
                    $category->code = 'cat-'.Str::lower(Str::random(16));
                }

                $category->name = $data['name'];
                $category->sort_order = (int) $data['sort_order'];
                $category->is_visible = (bool) $data['is_visible'];

                if ($request->hasFile('image_file')) {
                    $newFile = $request->file('image_file')
                        ->store('category-images', 'local');

                    if ($newFile === false) {
                        throw new \RuntimeException('تعذّر حفظ صورة القسم.');
                    }

                    $oldFile = $category->image_path;
                    $category->image_path = $newFile;
                }

                $category->save();

                return $category;
            });
        } catch (Throwable $exception) {
            if ($newFile) {
                Storage::disk('local')->delete($newFile);
            }

            throw $exception;
        }

        if ($oldFile) {
            Storage::disk('local')->delete($oldFile);
        }

        return response()->json([
            'category' => [
                'id' => $category->id,
                'code' => $category->code,
                'name' => $category->name,
                'sortOrder' => $category->sort_order,
                'isVisible' => $category->is_visible,
                'hasImage' => (bool) $category->image_path,
            ],
        ], $creating ? 201 : 200);
    }

    public function destroy(Category $category)
    {
        Gate::authorize('platform.configure');

        DB::transaction(function () use ($category) {
            $category = Category::whereKey($category->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (Store::withTrashed()
                ->where('category', $category->code)
                ->exists()) {
                throw ValidationException::withMessages([
                    'category' => 'لا يمكن حذف قسم مرتبط بمتاجر. يمكنك إخفاؤه بدلاً من ذلك.',
                ]);
            }

            $category->delete();
        });

        return response()->json([
            'message' => 'تم حذف القسم منطقياً بنجاح.',
        ]);
    }

    public function photo(Category $category)
    {
        abort_unless(
            $category->is_visible &&
            $category->image_path &&
            Storage::disk('local')->exists($category->image_path),
            404
        );

        $file = Storage::disk('local')->path($category->image_path);
        $response = response()->file($file, [
            'Cache-Control' => 'private, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ])->setPrivate();
        $response->setEtag(hash('sha256', $category->image_path.'|'.filemtime($file).'|'.filesize($file)));
        $response->isNotModified(request());

        return $response;
    }
}
