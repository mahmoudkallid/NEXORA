<?php

namespace App\Http\Controllers\Front;

use App\Actions\GenerateTranslation;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Mall;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TranslationController extends Controller
{
    public function edit(Request $request, string $group, int $record)
    {
        $model = $this->record($request, $group, $record);

        return response()->view('front.translations._form', ['record' => $model, 'group' => $group,
            'fields' => config('translation.groups.'.$group.'.fields'), 'endpoint' => $request->url()])->header('Cache-Control', 'no-store');
    }

    public function suggest(Request $request, string $group, int $record)
    {
        $data = $request->validate(['source_hash' => ['required', 'string', 'size:64'], 'locale' => ['required', 'in:en']]);
        $model = $this->record($request, $group, $record);
        abort_unless(hash_equals($model->sourceHash(), $data['source_hash']), 409, 'تغيّر النص الأصلي. افتح الترجمة مجددًا.');
        $texts = $model->only($model->getTranslatableAttributes());
        $texts = array_map(fn ($text) => (string) $text, $texts);
        $suggestion = app(GenerateTranslation::class)($texts);
        $fresh = $this->record($request, $group, $record);
        abort_unless(hash_equals($fresh->sourceHash(), $data['source_hash']), 409, 'تغيّر النص أثناء الترجمة. أعد فتحها.');

        return response()->json(['translations' => $suggestion, 'source_hash' => $data['source_hash'], 'message' => 'راجع الاقتراح ثم احفظ الترجمة.'])->header('Cache-Control', 'no-store');
    }

    public function update(Request $request, string $group, int $record)
    {
        $this->record($request, $group, $record);
        $data = $this->validated($request, $group);
        DB::transaction(function () use ($request, $group, $record, $data) {
            $model = $this->record($request, $group, $record, true);
            abort_unless(hash_equals($model->sourceHash(), $data['source_hash']) && (int) $model->translation_version === (int) $data['version'], 409, 'تغيّر النص أو ترجمته. افتح أحدث نسخة.');
            foreach ($model->getTranslatableAttributes() as $field) {
                $value = trim((string) ($data['translations'][$field] ?? ''));
                if ($value === '') {
                    $model->contentTranslations()->where('field', $field)->where('locale', 'en')->delete();

                    continue;
                }
                $model->contentTranslations()->updateOrCreate(['field' => $field, 'locale' => 'en'],
                    ['value' => $value, 'source_hash' => hash('sha256', (string) $model->getAttribute($field)), 'method' => 'reviewed']);
            }
            // Translation changes have their own version and must not alter stock, prices or source timestamps.
            $model->timestamps = false;
            $model->forceFill(['translation_version' => (int) $model->translation_version + 1])->save();
        }, 3);

        return response()->json(['message' => 'حُفظت الترجمة دون تغيير النص العربي.'])->header('Cache-Control', 'no-store');
    }

    protected function validated(Request $request, string $group): array
    {
        $fields = array_keys(config('translation.groups.'.$group.'.fields'));
        $rules = ['locale' => ['required', 'in:en'], 'version' => ['required', 'integer', 'min:0'], 'source_hash' => ['required', 'string', 'size:64'],
            'translations' => ['required', 'array:'.implode(',', $fields)], 'mall_id' => ['prohibited'], 'store_id' => ['prohibited'], 'source' => ['prohibited']];
        foreach ($fields as $field) {
            $rules['translations.'.$field] = ['present', 'nullable', 'string', 'max:'.(config('translation.groups.'.$group.'.fields.'.$field) * 2), 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F]|<[^>]+>/u'];
        }

        return $request->validate($rules);
    }

    protected function record(Request $request, string $group, int $id, bool $lock = false)
    {
        $definition = config('translation.groups.'.$group);
        $portal = $request->route('translationPortal');
        abort_unless($definition && isset($definition['portals'][$portal]), 404);
        $ability = $definition['portals'][$portal];
        Gate::authorize($ability);
        $actor = $request->user();

if ($portal === 'owner' && $group === 'categories') {
    $fresh = ($actor instanceof Admin
        ? Admin::query()
        : User::query()
    )
        ->whereKey($actor->id)
        ->when($lock, fn ($query) => $query->lockForUpdate())
        ->firstOrFail();

    abort_unless($fresh->canEnterPortal('owner'), 403);

    Gate::forUser($fresh)->authorize($ability);

    return $definition['model']::query()
        ->whereKey($id)
        ->when($lock, fn ($query) => $query->lockForUpdate())
        ->firstOrFail();
}

        $mallId = $portal === 'owner' ? $id : ($actor instanceof Admin ? $actor->mall_id : $actor->store?->mall_id);
        $mall = Mall::whereKey($mallId)->when($lock, fn ($q) => $q->lockForUpdate())->firstOrFail();
        $fresh = ($actor instanceof Admin ? Admin::query() : User::query())->whereKey($actor->id)->when($lock, fn ($q) => $q->lockForUpdate())->firstOrFail();
        abort_unless($fresh->canEnterPortal($portal), 403);
        Gate::forUser($fresh)->authorize($ability);
        if ($portal !== 'owner') {
            abort_unless($mall->status === 'active' && (int) $fresh->version === (int) $request->session()->get('nexora.'.$portal.'.version', 0), 403);
            abort_unless(($fresh instanceof Admin ? $fresh->mall_id : $fresh->store?->mall_id) === $mall->id, 403);
        }
        $query = $definition['model']::query();
        if ($portal === 'owner') {
            $query->whereKey($mall->id);
        } elseif ($portal === 'admin') {
            $query->where('mall_id', $mall->id);
        } else {
            $store = Store::where('mall_id', $mall->id)->whereKey($fresh->store_id)->when($lock, fn ($q) => $q->lockForUpdate())->firstOrFail();
            $group === 'stores' ? $query->whereKey($store->id) : $query->where('store_id', $store->id);
        }

        return $query->whereKey($id)->when($lock, fn ($q) => $q->lockForUpdate())->firstOrFail();
    }
}
