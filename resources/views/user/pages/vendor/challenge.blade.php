@extends('layouts.user.vendor-security')
@section('title', 'تأكيد دخول التاجر')
@section('content')
 <p>أدخل رمز تطبيق المصادقة الخاص بحساب التاجر أو أحد أكواد استرداده.</p>
 <form id="vendorChallenge" method="post">
  @csrf
  <div class="field" id="vendorTotpGroup"><label for="vendorCode">رمز تطبيق المصادقة</label><input id="vendorCode" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></div>
  <div class="field" id="vendorRecoveryGroup" hidden><label for="vendorRecoveryCode">كود الاسترداد</label><input id="vendorRecoveryCode" name="recovery_code" dir="ltr" autocomplete="one-time-code" maxlength="128" required disabled></div>
  <div class="actions"><button class="btn primary" id="vendorSubmit">تأكيد الدخول</button><button class="btn" type="button" id="vendorUseRecovery">استخدام كود استرداد</button></div>
 </form>
@endsection
