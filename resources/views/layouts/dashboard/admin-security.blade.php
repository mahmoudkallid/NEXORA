<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ \Melbedran\Multira\Facades\Multira::getCurrentLocaleDirection() }}"><head>
<x-localization />
 <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
 <title>@yield('title') | NEXORA</title>
 <link rel="icon" href="../store-experience/assets/favicon.svg">
 <link rel="stylesheet" href="../vendor/vendor.css"><link rel="stylesheet" href="admin.css">
 <link rel="stylesheet" href="verification.css">
 @include('dashboard.pages.admin._session')
 <script defer src="auth.js"></script>
</head><body class="admin-verification">
 <main class="card admin-security" id="main">
  <a class="brand" dir="ltr" href="/">NEXORA<span>✦</span></a>
  <h1>@yield('title')</h1>
  @yield('content')
  <p id="adminError" role="alert" aria-live="polite"></p>
  <div class="actions"><a class="btn" href="{{ $adminMode === 'security' ? route('dashboard.index') : route('home') }}">{{ $adminMode === 'security' ? 'العودة للوحة' : 'العودة للرئيسية' }}</a></div>
 </main>
</body></html>
