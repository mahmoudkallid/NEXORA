@extends('layouts.website.customer-auth')
@push('scripts')
<script defer src="auth-template.js"></script>
<script defer src="auth-bridge.js"></script>
@endpush
@section('content')
  <div class="auth-card" id="authCard">
   <!-- Login panel: supplied template layout -->
   <section class="form-panel login-panel" aria-label="تسجيل الدخول" aria-hidden="false">
    <div class="logo" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M18 9h-1V7a5 5 0 0 0-10 0v2H6a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2ZM9 7a3 3 0 1 1 6 0v2H9Z"/></svg></div>
    <h1>أهلاً بك في NEXORA</h1>
    <p class="subtitle">سجّل دخولك لمتابعة رحلة التسوق</p>
    <form id="loginForm" method="post" action="{{ route('auth.login', ['portal' => 'customer']) }}">
     @csrf
     <div class="input-group"><div class="electric-glow"></div><div class="electric-border"></div><input type="email" id="loginEmail" name="email" placeholder=" " autocomplete="email" required maxlength="140"><label for="loginEmail">البريد الإلكتروني</label></div>
     <div class="input-group"><div class="electric-glow"></div><div class="electric-border"></div><input type="password" id="loginPassword" name="password" placeholder=" " autocomplete="current-password" required maxlength="128"><label for="loginPassword">كلمة المرور</label><button type="button" class="password-toggle" onclick="togglePassword('loginPassword',this)" aria-label="إظهار كلمة المرور" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button></div>
     <div class="options"><label class="checkbox"><input type="checkbox" id="rememberMe" name="remember"> تذكّرني على هذا الجهاز</label><a href="#" id="forgotPassword">نسيت كلمة المرور؟</a></div>
     <button type="submit" class="main-btn">تسجيل الدخول</button>
    </form>
    <div class="switch-area"><span>ليس لديك حساب؟</span><button type="button" class="switch-circle" onclick="flipCard()" aria-label="إنشاء حساب" title="إنشاء حساب"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></button></div>
   </section>
   <!-- Sign up panel: supplied template layout -->
   <section class="form-panel signup-panel" aria-label="إنشاء حساب" aria-hidden="true" inert>
    <div class="logo" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20a8 8 0 0 1 16 0v1H4Z"/></svg></div>
    <h1>إنشاء حساب جديد</h1>
    <p class="subtitle">ابدأ رحلتك معنا في NEXORA</p>
    <form id="signupForm" method="post" action="{{ route('auth.register') }}">
     @csrf
     <div class="input-group"><div class="electric-glow"></div><div class="electric-border"></div><input type="text" id="signupName" name="name" placeholder=" " autocomplete="name" required minlength="2" maxlength="100"><label for="signupName">الاسم الكامل</label></div>
     <div class="input-group"><div class="electric-glow"></div><div class="electric-border"></div><input type="email" id="signupEmail" name="email" placeholder=" " autocomplete="email" required maxlength="140"><label for="signupEmail">البريد الإلكتروني</label></div>
     <div class="input-group"><div class="electric-glow"></div><div class="electric-border"></div><input type="password" id="signupPassword" name="password" placeholder=" " autocomplete="new-password" required minlength="8" maxlength="128"><label for="signupPassword">كلمة المرور</label><button type="button" class="password-toggle" onclick="togglePassword('signupPassword',this)" aria-label="إظهار كلمة المرور" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button></div>
     <div class="input-group"><div class="electric-glow"></div><div class="electric-border"></div><input type="password" id="confirmPassword" name="password_confirmation" placeholder=" " autocomplete="new-password" required minlength="8" maxlength="128"><label for="confirmPassword">تأكيد كلمة المرور</label></div>
     <button type="submit" class="main-btn">إنشاء حساب</button>
    </form>
    <div class="switch-area"><span>لديك حساب بالفعل؟</span><button type="button" class="switch-circle" onclick="flipCard()" aria-label="العودة لتسجيل الدخول" title="العودة لتسجيل الدخول"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 12H6m6-6-6 6 6 6"/></svg></button></div>
   </section>
  </div>
@endsection
