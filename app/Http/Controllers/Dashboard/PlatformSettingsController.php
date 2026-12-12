<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\PlatformPreference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PlatformSettingsController extends Controller
{
    public function update(Request $request)
    {
        Gate::authorize('platform.configure');
        $data = $request->validate(['version' => ['required', 'integer', 'min:1'], 'name' => ['required', 'string', 'max:80'], 'contact' => ['nullable', 'string', 'max:180'],
            'order' => ['required', 'in:name,activity'], 'showPaused' => ['required', 'boolean'], 'alerts' => ['required', 'boolean'], 'removeLogo' => ['required', 'boolean'],
            'logo_file' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', function ($name, $file, $fail) {
                if ($file->getSize() > 550000 || @getimagesize($file->getRealPath()) === false) {
                    $fail('اختر صورة صالحة بحجم أقصى 550000 بايت.');
                }
            }], 'logo_path' => ['prohibited'], 'id' => ['prohibited']]);
        $newFile = null;
        $oldFile = null;
        try {
            DB::transaction(function () use ($request, $data, &$newFile, &$oldFile) {
                $actor = Admin::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                abort_unless($actor->canEnterPortal('owner'), 403);
                Gate::forUser($actor)->authorize('platform.configure');
                PlatformPreference::firstOrCreate(['id' => 1]);
                $preferences = PlatformPreference::whereKey(1)->lockForUpdate()->firstOrFail();
                abort_unless($preferences->version === (int) $data['version'], 409, 'تغيّرت إعدادات المنصة. حدّث الصفحة.');
                $preferences->fill(['name' => $data['name'], 'contact' => $data['contact'] ?? '', 'order' => $data['order'], 'show_paused' => $data['showPaused'], 'alerts' => $data['alerts']]);
                if ($request->hasFile('logo_file') || $data['removeLogo']) {
                    $oldFile = $preferences->logo_path;
                    $newFile = $request->hasFile('logo_file') ? $request->file('logo_file')->store('platform-branding', 'local') : null;
                    if ($newFile === false) {
                        throw new \RuntimeException('تعذّر حفظ شعار المنصة. أعد المحاولة.');
                    }
                    $preferences->logo_path = $newFile;
                }
                $preferences->version++;
                $preferences->save();
            });
        } catch (Throwable $error) {
            if ($newFile) {
                Storage::disk('local')->delete($newFile);
            }throw $error;
        }
        if ($oldFile) {
            Storage::disk('local')->delete($oldFile);
        }

        return response()->json(['snapshot' => app(OwnerDataController::class)->snapshot(), 'message' => 'حُفظت إعدادات لوحة المالك.'])->header('Cache-Control', 'no-store');
    }

    public function logo()
    {
        Gate::authorize('platform.view');
        $preferences = PlatformPreference::current();
        abort_unless($preferences->logo_path && Storage::disk('local')->exists($preferences->logo_path), 404);

        return response()->file(Storage::disk('local')->path($preferences->logo_path), ['Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
