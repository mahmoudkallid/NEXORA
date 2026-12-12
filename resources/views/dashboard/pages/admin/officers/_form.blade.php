@csrf
<input type="hidden" name="version" value="">
<label class="field">اسم الموظف<input name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name"></label>
<label class="field">البريد الإلكتروني<input name="email" type="email" value="{{ old('email') }}" required maxlength="140" autocomplete="username" dir="ltr"></label>
<div id="officerAccountPassword"><div class="fields"><label class="field">كلمة المرور<input name="password" type="password" required minlength="12" maxlength="128" autocomplete="new-password"></label><label class="field">تأكيد كلمة المرور<input name="password_confirmation" type="password" required minlength="12" maxlength="128" autocomplete="new-password"></label></div></div>
<label class="field">حالة الحساب<select name="status"><option value="active">نشط</option><option value="inactive">موقوف</option></select></label>
<p>موظف مرتبط بمولك حصراً. التحقق بخطوتين إلزامي قبل دخول مركز التجميع. تعديل الحساب يلغي صلاحية جلساته السابقة.</p>
