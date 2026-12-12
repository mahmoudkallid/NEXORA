@extends('layouts.website.customer', ['title' => 'حماية الحساب', 'page' => 'security', 'heading' => 'حماية الحساب', 'description' => 'التحقق بخطوتين وأكواد استرداد حسابك.'])
@push('scripts')
<script defer src="security.js"></script>
@endpush
@push('styles')
<link rel="stylesheet" href="security.css">
@endpush
@section('content')
<section class="panel security-panel">
 <h2>التحقق بخطوتين</h2>
 <p id="securityStatus">{{ $customer->hasEnabledTwoFactorAuthentication() ? 'التحقق بخطوتين مفعّل لحسابك.' : 'أضف رمزًا من تطبيق المصادقة عند تسجيل الدخول.' }}</p>
 <form id="securityPassword">
  @csrf
  <label class="field">كلمة المرور الحالية<input type="password" name="password" required maxlength="128" autocomplete="current-password"></label>
  <div class="actions">
   @if($customer->hasEnabledTwoFactorAuthentication())
    <button class="btn primary" type="submit" name="action" value="regenerate">تجديد أكواد الاسترداد</button>
    <button class="btn" type="submit" name="action" value="disable">تعطيل التحقق بخطوتين</button>
   @else
    <button class="btn primary" type="submit" name="action" value="enable">تفعيل التحقق بخطوتين</button>
   @endif
  </div>
 </form>
 <section id="twoFactorEnrollment" hidden>
  <p>امسح الرمز بتطبيق المصادقة، ثم أدخل رمزًا من ست خانات لتأكيد التفعيل.</p>
  <div id="twoFactorQr" aria-label="رمز تفعيل تطبيق المصادقة"></div>
  <form id="twoFactorConfirm">
   @csrf
   <label class="field">رمز التحقق<input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></label>
   <div class="actions"><button class="btn primary">تأكيد التفعيل</button></div>
  </form>
 </section>
 <section id="recoveryCodes" hidden aria-labelledby="recoveryTitle">
  <h3 id="recoveryTitle">أكواد الاسترداد</h3>
  <p>احفظ هذه الأكواد في مكان خاص. يُستخدم كل كود مرة واحدة عند تعذر الوصول لتطبيق المصادقة.</p>
  <ul id="recoveryList" dir="ltr"></ul>
  <button class="btn" id="downloadRecovery" type="button">تنزيل الأكواد</button>
 </section>
 <div class="actions"><a class="btn" href="account.html">العودة لحسابي</a></div>
</section>
@endsection
