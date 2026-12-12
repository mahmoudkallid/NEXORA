@extends('layouts.dashboard.owner-neon')
@section('owner-form')
      <div class="login-card" id="loginCard" dir="rtl">
        <div class="card-header">
          <p class="owner-identity">NEXORA <span>✦</span> إدارة منصة</p>
          <h1 class="card-title">دخول مالك المنصة</h1>
          <p class="card-subtitle">ادخل لمراجعة المولات وحسابات الزبائن وأداء الشبكة.</p>
        </div>
        <form class="auth-form" id="login" method="post" action="{{ route('auth.login', ['portal' => 'owner']) }}" autocomplete="off">
          @csrf
          <div class="form-group">
            <label for="ownerUser">اسم المستخدم أو البريد الإداري</label>
            <div class="input-wrapper">
              <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
              <input id="ownerUser" name="user" type="text" dir="ltr" placeholder="owner@example.com" required autocomplete="username" maxlength="140">
            </div>
          </div>
          <div class="form-group">
            <label for="ownerPin">كلمة المرور</label>
            <div class="input-wrapper">
              <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
              <input id="ownerPin" name="pin" type="password" dir="ltr" required autocomplete="current-password" maxlength="128">
              <button type="button" class="eye-toggle owner-reveal" id="eyeToggle" aria-pressed="false" aria-controls="ownerPin">إظهار</button>
            </div>
          </div>
          <p class="owner-hint">أدخل بريد المالك وكلمة المرور لإكمال التحقق.</p>
          <p role="alert" id="loginError" aria-live="polite"></p>
          <button class="submit-btn" id="submitBtn" type="submit">
            <span class="btn-glow-layer" aria-hidden="true"></span><span class="btn-content"><span class="btn-text">دخول اللوحة</span><svg class="btn-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg></span>
          </button>
          
            <a class="owner-home" href="{{ route('home') }}" target="_top">العودة للرئيسية</a>

        </form>
      </div>
@endsection
