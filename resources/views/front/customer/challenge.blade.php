@extends('layouts.website.customer-auth')
@section('title', 'التحقق بخطوتين')
@push('scripts')
<script defer src="two-factor-challenge.js"></script>
@endpush
@section('content')
<div class="auth-card">
 <section class="form-panel login-panel" aria-label="التحقق بخطوتين">
  <div class="logo" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M18 9h-1V7a5 5 0 0 0-10 0v2H6a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2ZM9 7a3 3 0 1 1 6 0v2H9Z"/></svg></div>
  <h1>التحقق بخطوتين</h1>
  <p class="subtitle" id="challengeHint">أدخل الرمز الظاهر في تطبيق المصادقة لإكمال الدخول.</p>
  <form id="challengeForm" method="post" action="{{ route('auth.two-factor.challenge', ['portal' => 'customer']) }}">
   @csrf
   <div class="input-group"><div class="electric-glow"></div><div class="electric-border"></div><input id="challengeCode" name="code" type="text" placeholder=" " inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus><label for="challengeCode" id="challengeLabel">رمز التحقق</label></div>
   <button type="submit" class="main-btn">تأكيد الدخول</button>
  </form>
  <div class="switch-area"><button type="button" id="recoveryToggle" class="legacy-access">استخدام كود استرداد</button></div>
  <div class="switch-area"><a href="{{ route('customer.auth') }}">العودة لتسجيل الدخول</a></div>
 </section>
</div>
@endsection
