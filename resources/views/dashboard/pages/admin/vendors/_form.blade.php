@csrf
<input type="hidden" name="version" value="">
<label class="field">اسم التاجر<input name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name"></label>
<label class="field">البريد الإلكتروني<input name="email" type="email" value="{{ old('email') }}" required maxlength="140" autocomplete="username" dir="ltr"></label>
<label class="field" id="vendorAccountStore">المتجر<select name="store" required>@foreach ($accountStores as $accountStore)<option value="{{ $accountStore->id }}" @selected((string) old('store') === (string) $accountStore->id)>{{ $accountStore->name }}</option>@endforeach</select></label>
<div id="vendorAccountPassword"><div class="fields"><label class="field">كلمة المرور<input name="password" type="password" required minlength="12" maxlength="128" autocomplete="new-password"></label><label class="field">تأكيد كلمة المرور<input name="password_confirmation" type="password" required minlength="12" maxlength="128" autocomplete="new-password"></label></div></div>
<label class="field">حالة الحساب<select name="status"><option value="active">نشط</option><option value="inactive">موقوف</option></select></label>
<p>حساب تاجر مرتبط بالمتجر. التحقق بخطوتين اختياري من إعدادات التاجر. تغيير بيانات الحساب يلزم التاجر بتسجيل الدخول مجددًا.</p>
