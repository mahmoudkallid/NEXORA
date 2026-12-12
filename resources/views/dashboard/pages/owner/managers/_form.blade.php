<form id="managerForm" class="form" method="post">
 @csrf
 <label>اسم المدير<input name="name" maxlength="100" required autocomplete="name"></label>
 <label>البريد الإلكتروني<input name="email" type="email" dir="ltr" maxlength="140" required autocomplete="off"></label>
 <div id="managerNewPassword" class="form">
  <label>كلمة المرور<input name="password" type="password" minlength="12" maxlength="128" required autocomplete="new-password"></label>
  <label>تأكيد كلمة المرور<input name="password_confirmation" type="password" minlength="12" maxlength="128" required autocomplete="new-password"></label>
 </div>
 <label>حالة الحساب<select name="status"><option value="active">نشط</option><option value="inactive">موقوف</option></select></label>
 <p class="hint">الدور: مدير المول. التحقق بخطوتين اختياري من إعدادات المدير. المول الموقوف يمنع الدخول حتى تفعيله.</p>
 <div class="actions"><button class="primary">حفظ</button><button type="button" data-act="backManagers">العودة للمدراء</button><button type="button" data-act="close">إغلاق</button></div>
</form>
