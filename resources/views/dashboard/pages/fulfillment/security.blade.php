@extends('layouts.dashboard.fulfillment-security')
@section('title', $fulfillmentMode === 'setup' ? 'تفعيل التحقق بخطوتين' : 'أكواد استرداد موظف التجميع')
@section('content')
 @php($twoFactorRequired = $officer->requiresTwoFactor())
 <p>{{ $mall->name }} · {{ $fulfillmentMode === 'setup' ? ($twoFactorRequired ? 'فعّل تطبيق المصادقة قبل دخول لوحة العمل.' : 'التحقق بخطوتين اختياري لحساب الموظف. يمكنك تفعيله لحماية إضافية.') : ($twoFactorRequired ? 'جدّد أكواد الاسترداد واحتفظ بها في مكان خاص.' : 'التحقق بخطوتين مفعّل. جدّد أكواد الاسترداد أو عطّله بكلمة المرور الحالية.') }}</p>
 <form id="adminSecurity" method="post">
  @csrf
  <div class="field" id="adminPasswordGroup">
   <label for="adminPassword">كلمة المرور الحالية</label>
   <input id="adminPassword" name="password" type="password" required maxlength="128" autocomplete="current-password">
  </div>
  <div id="adminQr" hidden aria-label="رمز تفعيل تطبيق المصادقة"></div>
  <div class="field" id="adminCodeGroup" hidden>
   <label for="adminCode">رمز تطبيق المصادقة</label>
   <input id="adminCode" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required disabled>
  </div>
  <p id="adminScanHint" hidden>امسح الرمز بتطبيق المصادقة، ثم أدخل رمزًا من ست خانات لتأكيد التفعيل.</p>
  <div class="actions">
   <button class="btn primary" id="adminSubmit">{{ $fulfillmentMode === 'setup' ? 'تجهيز التفعيل' : 'تجديد أكواد الاسترداد' }}</button>
   @if($fulfillmentMode === 'security' && ! $twoFactorRequired)
    <button class="btn" type="button" id="adminDisable">تعطيل التحقق بخطوتين</button>
   @endif
  </div>
 </form>
 <section id="adminRecovery" hidden aria-labelledby="adminRecoveryTitle">
  <h2 id="adminRecoveryTitle">أكواد الاسترداد</h2>
  <p>احفظ الأكواد قبل المتابعة. كل كود يعمل مرة واحدة عند تعذر الوصول إلى تطبيق المصادقة.</p>
  <ul id="adminRecoveryList" dir="ltr"></ul>
  <div class="actions"><button class="btn" id="adminDownload" type="button">تنزيل الأكواد</button><a class="btn primary" href="{{ route('fulfillment.dashboard') }}">متابعة إلى مركز التجميع</a></div>
 </section>
@endsection
