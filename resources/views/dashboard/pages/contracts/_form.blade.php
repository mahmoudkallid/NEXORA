@if ($contract)
<p>{{ $contract->store->name }} · {{ $contract->reference }}</p>
<input type="hidden" name="version" value="{{ $contract->version }}">
@else
<label class="field">المتجر<select name="store">@foreach ($stores as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></label>
@endif
@if (! $contract || $renew)<input type="hidden" name="token" value="{{ $token }}">@endif
<div class="fields"><label class="field">بداية العقد<input name="start" value="{{ $start }}" required type="date"></label><label class="field">نهاية العقد<input name="end" value="{{ $end }}" required type="date"></label></div>
<label class="field">عمولة المول ٪<input name="rate" value="{{ $rate }}" type="number" min="0" max="100" step=".01" required></label>
<label class="field">ملاحظات إدارية<textarea name="note" maxlength="1500">{{ $note }}</textarea></label>
<p>يسري أثر التعديل على الطلبات اللاحقة لتوقيت الحفظ وضمن مدة العقد.</p>
