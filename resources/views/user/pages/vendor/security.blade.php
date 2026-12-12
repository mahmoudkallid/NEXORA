@extends('layouts.user.vendor-security')
@section('title', $vendorMode === 'setup' ? 'تفعيل التحقق بخطوتين للتاجر' : 'أكواد استرداد التاجر')
@section('content')
 @php($twoFactorRequired = $vendor->requiresTwoFactor())
 <p>{{ $vendor->store->name }} · {{ $vendorMode === 'setup' ? ($twoFactorRequired ? 'فعّل تطبيق المصادقة قبل دخول لوحة المتجر.' : 'التحقق بخطوتين اختياري. يمكنك تفعيله لحماية حسابك.') : ($twoFactorRequired ? 'جدّد أكواد الاسترداد واحتفظ بها في مكان خاص.' : 'التحقق بخطوتين مفعّل. يمكنك تجديد أكواد الاسترداد أو تعطيله بكلمة المرور الحالية.') }}</p>
 <form id="vendorSecurity" method="post">
  @csrf
  <div class="field" id="vendorPasswordGroup"><label for="vendorPassword">كلمة المرور الحالية</label><input id="vendorPassword" name="password" type="password" required maxlength="128" autocomplete="current-password"></div>
  <div id="vendorQr" hidden aria-label="رمز تفعيل تطبيق المصادقة"></div>
  <div class="field" id="vendorCodeGroup" hidden><label for="vendorCode">رمز تطبيق المصادقة</label><input id="vendorCode" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required disabled></div>
  <p id="vendorScanHint" hidden>امسح الرمز بتطبيق المصادقة كحساب جديد للتاجر، ثم أدخل رمزًا من ست خانات لتأكيد التفعيل.</p>
  <div class="actions"><button class="btn primary" id="vendorSubmit">{{ $vendorMode === 'setup' ? 'تجهيز التفعيل' : 'تجديد أكواد الاسترداد' }}</button>
   @if($vendorMode === 'security' && ! $twoFactorRequired)
    <button class="btn" type="button" id="vendorDisable">تعطيل التحقق بخطوتين</button>
   @endif
  </div>
 </form>
 <section id="vendorRecovery" hidden aria-labelledby="vendorRecoveryTitle">
  <h2 id="vendorRecoveryTitle">أكواد الاسترداد</h2><p>احفظ الأكواد قبل المتابعة. كل كود يعمل مرة واحدة عند تعذر الوصول إلى تطبيق المصادقة.</p>
  <ul id="vendorRecoveryList" dir="ltr"></ul>
  <div class="actions"><button class="btn" id="vendorDownload" type="button">تنزيل الأكواد</button><a class="btn primary" href="{{ route('vendor.dashboard') }}">متابعة إلى لوحة المتجر</a></div>
 </section>
@endsection
