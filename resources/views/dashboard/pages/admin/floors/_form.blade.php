@csrf
<input type="hidden" name="version" value="">
<label class="field">اسم الطابق<input name="name" value="{{ old('name') }}" required maxlength="80"></label>
<label class="field">إجمالي الوحدات (0 لغير محدد)<input name="capacity" value="{{ old('capacity', 0) }}" type="number" min="0" max="10000" required></label>
