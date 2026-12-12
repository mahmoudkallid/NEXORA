@extends('layouts.dashboard.owner-neon')
@section('title', 'التحقق بخطوتين للمالك')
@section('owner-form')
<div class="login-card" id="loginCard" dir="rtl">
 <div class="card-header">
  <p class="owner-identity">NEXORA <span>✦</span> إدارة منصة</p>
  <h1 class="card-title">التحقق بخطوتين</h1>
  <p class="card-subtitle">أكمل التحقق للوصول إلى لوحة مالك المنصة.</p>
 </div>
 <form class="auth-form" id="login" method="post" action="{{ route('auth.two-factor.challenge', ['portal' => 'owner']) }}" autocomplete="off">
  @csrf
  <div class="form-group">
   <label for="ownerUser">رمز تطبيق المصادقة</label>
   <div class="input-wrapper">
    <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 12 2 2 4-4M12 3l8 4v6c0 4-8 8-8 8s-8-4-8-8V7Z"/></svg>
    <input id="ownerUser" name="code" type="text" dir="ltr" placeholder="000000" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}">
   </div>
  </div>
  <div class="form-group">
   <label for="ownerPin">أو كود استرداد</label>
   <div class="input-wrapper">
    <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
    <input id="ownerPin" name="recovery_code" type="password" dir="ltr" maxlength="128" autocomplete="off">
    <button type="button" class="eye-toggle owner-reveal" id="eyeToggle" aria-pressed="false" aria-controls="ownerPin">إظهار</button>
   </div>
  </div>
  <p class="owner-hint">أدخل رمز التطبيق أو أحد أكواد الاسترداد، أحدهما فقط.</p>
  <p role="alert" id="loginError" aria-live="polite"></p>
  @include('dashboard.pages.owner._submit', ['label' => 'تأكيد الدخول'])
  <a class="owner-home" href="{{ route('owner.auth') }}">العودة لتسجيل الدخول</a>
 </form>
</div>
@endsection
