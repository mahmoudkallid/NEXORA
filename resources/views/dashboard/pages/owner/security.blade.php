@extends('layouts.dashboard.owner-neon')
@section('title', 'حماية حساب المالك')
@section('owner-form')
<div class="login-card" id="loginCard" dir="rtl">
 <div class="card-header">
  <p class="owner-identity">NEXORA <span>✦</span> إدارة منصة</p>
  <h1 class="card-title">{{ $ownerMode === 'setup' ? 'تفعيل التحقق بخطوتين' : 'أكواد استرداد المالك' }}</h1>
  <p class="card-subtitle">{{ $ownerMode === 'setup' ? 'فعّل تطبيق المصادقة قبل الدخول إلى لوحة العمل.' : 'جدّد أكواد الاسترداد عند الحاجة، واحتفظ بها في مكان خاص.' }}</p>
 </div>
 <form class="auth-form" id="login" autocomplete="off">
  @csrf
  <div class="form-group" id="ownerPasswordGroup">
   <label for="ownerPin">كلمة المرور الحالية</label>
   <div class="input-wrapper">
    <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
    <input id="ownerPin" name="password" type="password" dir="ltr" required maxlength="128" autocomplete="current-password">
    <button type="button" class="eye-toggle owner-reveal" id="eyeToggle" aria-pressed="false" aria-controls="ownerPin">إظهار</button>
   </div>
  </div>
  <div id="ownerQr" hidden aria-label="رمز تفعيل تطبيق المصادقة"></div>
  <div class="form-group" id="ownerCodeGroup" hidden>
   <label for="ownerCode">رمز تطبيق المصادقة</label>
   <div class="input-wrapper">
    <input id="ownerCode" name="code" type="text" dir="ltr" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required disabled>
   </div>
  </div>
  <p class="owner-hint">التحقق بخطوتين إلزامي لحساب المالك. امسح QR ثم أكّد رمز التطبيق.</p>
  <section id="ownerRecovery" hidden aria-labelledby="ownerRecoveryTitle">
   <h2 id="ownerRecoveryTitle">أكواد الاسترداد</h2>
   <p>احفظ الأكواد قبل مغادرة الصفحة. يمكن استعمال كل كود مرة واحدة عند تعذر الوصول إلى التطبيق.</p>
   <ul id="ownerRecoveryList" dir="ltr"></ul>
   <button type="button" id="downloadOwnerRecovery">تنزيل الأكواد</button>
  </section>
  <p role="alert" id="loginError" aria-live="polite"></p>
  @include('dashboard.pages.owner._submit', ['label' => $ownerMode === 'setup' ? 'تجهيز التفعيل' : 'تجديد أكواد الاسترداد'])
  <a class="owner-home" href="{{ $ownerMode === 'setup' ? route('home') : route('owner.dashboard') }}">{{ $ownerMode === 'setup' ? 'العودة للرئيسية' : 'العودة للوحة' }}</a>
 </form>
</div>
@endsection
