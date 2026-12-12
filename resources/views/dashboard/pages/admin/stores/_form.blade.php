@csrf
<input type="hidden" name="version" value="">
<label class="field">اسم المتجر<input name="name" value="{{ old('name') }}" required maxlength="100"></label>
<div class="fields"><label class="field">الفئة<select name="category">
@foreach (\App\Models\Category::visible()->get() as $category)
    <option value="{{ $category->code }}"
        @selected(old('category') === $category->code)>
        {{ $category->getTranslation('name') }}
    </option>
@endforeach
</select></label><label class="field">الطابق<select name="floor" required>@foreach ($floors as $floor)<option value="{{ $floor['id'] }}" @selected((string) old('floor') === $floor['id'])>{{ $floor['name'] }}</option>@endforeach</select></label></div>
<label class="field">الوحدة أو الموقع الإداري<input name="unit" value="{{ old('unit') }}" required maxlength="100"></label>
<label class="field">وصف المتجر<textarea name="description" maxlength="1500">{{ old('description') }}</textarea></label>

<label class="field">صورة العرض الكبيرة للمتجر<input type="file" name="hero_file" accept="image/jpeg,image/png,image/webp"></label>
<label class="field">شعار المتجر داخل الدائرة<input type="file" name="logo_file" accept="image/jpeg,image/png,image/webp"></label>
<p class="hint">اختر صورتين مناسبتين لهذا المتجر. لنتيجة أفضل استخدم صورة PNG بخلفية شفافة. عند التعديل، اترك الحقل فارغاً للاحتفاظ بالصورة الحالية.</p>

<label class="field">حالة المتجر<select name="state">@foreach (['pending' => 'طلب انضمام', 'active' => 'نشط', 'paused' => 'موقوف'] as $key => $name)<option value="{{ $key }}" @selected(old('state', 'pending') === $key)>{{ $name }}</option>@endforeach</select></label>
