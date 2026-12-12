@extends('layouts.website.customer-auth')
@section('title', $reset ? 'تعيين كلمة مرور جديدة' : 'استعادة كلمة المرور')
@push('scripts')
<script defer src="auth-template.js"></script>
<script defer src="password.js"></script>
@endpush
@section('content')
<div class="auth-card">
 <section class="form-panel login-panel" aria-label="استعادة كلمة المرور">
  <div class="logo" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M18 9h-1V7a5 5 0 0 0-10 0v2H6a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2ZM9 7a3 3 0 1 1 6 0v2H9Z"/></svg></div>
  <h1>{{ $reset ? __('تعيين كلمة مرور جديدة') : __('استعادة كلمة المرور') }}</h1>
  <p class="subtitle">{{ $reset ? __('اختر كلمة مرور من 12 محرفًا على الأقل.') : __('أدخل بريد حساب الزبون لطلب تعليمات الاستعادة.') }}</p>
  <form id="passwordForm" method="post" action="{{ route($reset ? 'customer.password.update' : 'customer.password.email') }}">
   @csrf
   @if($reset)<input type="hidden" name="token" value="{{ $token }}">@endif
   <div class="input-group"><div class="electric-glow"></div><div class="electric-border"></div><input id="passwordEmail" type="email" name="email" placeholder=" " autocomplete="email" required maxlength="140" value="{{ $email ?? '' }}" @readonly($reset)><label for="passwordEmail">البريد الإلكتروني</label></div>
   @if($reset)
   <div class="input-group"><div class="electric-glow"></div><div class="electric-border"></div><input id="newPassword" type="password" name="password" placeholder=" " autocomplete="new-password" required minlength="12" maxlength="128"><label for="newPassword">كلمة المرور الجديدة</label><button type="button" class="password-toggle" onclick="togglePassword('newPassword',this)" aria-label="إظهار كلمة المرور" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button></div>
   <div class="input-group"><div class="electric-glow"></div><div class="electric-border"></div><input id="confirmNewPassword" type="password" name="password_confirmation" placeholder=" " autocomplete="new-password" required minlength="12" maxlength="128"><label for="confirmNewPassword">تأكيد كلمة المرور</label></div>
   @endif
   <button type="submit" class="main-btn">{{ $reset ? __('حفظ كلمة المرور') : __('طلب تعليمات الاستعادة') }}</button>
  </form>
  <div class="switch-area"><a href="{{ route('customer.auth') }}">العودة لتسجيل الدخول</a></div>
 </section>
</div>
@endsection
