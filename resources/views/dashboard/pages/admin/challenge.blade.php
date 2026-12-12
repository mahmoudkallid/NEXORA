@extends('layouts.dashboard.admin-security')
@section('title', 'تأكيد دخول مدير المول')
@section('content')
 <p>أدخل رمز تطبيق المصادقة الخاص بحساب مدير المول أو أحد أكواد استرداده. رموز حساب المالك تخص حساب المالك وحده.</p>
 <form id="adminChallenge" method="post">
  @csrf
  <div class="field" id="adminTotpGroup"><label for="adminCode">رمز تطبيق المصادقة</label><input id="adminCode" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></div>
  <div class="field" id="adminRecoveryGroup" hidden><label for="adminRecoveryCode">كود الاسترداد</label><input id="adminRecoveryCode" name="recovery_code" dir="ltr" autocomplete="one-time-code" maxlength="128" required disabled></div>
  <div class="actions"><button class="btn primary" id="adminSubmit">تأكيد الدخول</button><button class="btn" type="button" id="adminUseRecovery">استخدام كود استرداد</button></div>
 </form>
@endsection
