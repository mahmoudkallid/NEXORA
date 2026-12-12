<div class="dialog-head heading">
    <h2>{{ __('ترجمة المحتوى') }}</h2>
    <button type="button" class="btn light" data-translation-close>{{ __('إغلاق') }}</button>
</div>
<form data-translation-form data-endpoint="{{ $endpoint }}">
    @csrf
    <input type="hidden" name="version" value="{{ (int) $record->translation_version }}">
    <input type="hidden" name="source_hash" value="{{ $record->sourceHash() }}">
    <input type="hidden" name="locale" value="en">
    <p>{{ __('النص العربي يبقى محفوظًا. راجع الترجمة الإنجليزية قبل حفظها.') }}</p>
    @foreach ($fields as $field => $max)
        <label class="field">{{ __(['name' => 'الاسم', 'description' => 'الوصف', 'city' => 'المدينة', 'category' => 'الفئة'][$field]) }} · {{ __('العربية') }}
            <textarea readonly dir="rtl" rows="{{ $field === 'description' ? 3 : 1 }}">{{ $record->getAttribute($field) }}</textarea>
        </label>
        <label class="field">{{ __(['name' => 'الاسم', 'description' => 'الوصف', 'city' => 'المدينة', 'category' => 'الفئة'][$field]) }} · English
            <textarea dir="ltr" name="translations[{{ $field }}]" maxlength="{{ $max * 2 }}" rows="{{ $field === 'description' ? 3 : 1 }}">{{ $record->hasTranslationFor($field, 'en') ? $record->getTranslation($field, 'en') : '' }}</textarea>
        </label>
    @endforeach
    <p role="alert" data-translation-message></p>
    <div class="actions form-actions">
        <button type="button" class="btn" data-translation-suggest>{{ __('اقتراح ترجمة AI') }}</button>
        <button type="submit" class="btn primary">{{ __('حفظ الترجمة') }}</button>
    </div>
</form>
