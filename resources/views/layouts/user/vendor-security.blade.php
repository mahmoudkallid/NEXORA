<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ \Melbedran\Multira\Facades\Multira::getCurrentLocaleDirection() }}"><head>
<x-localization />
 <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
 <title>@yield('title') | NEXORA</title>
 <link rel="icon" href="../store-experience/assets/favicon.svg">
 <link rel="stylesheet" href="vendor.css"><link rel="stylesheet" href="verification.css">
 @include('user.pages.vendor._session')
 <script defer src="auth.js"></script>
</head><body class="vendor-verification">
 <main class="card vendor-security" id="main">
  <a class="brand" dir="ltr" href="/">NEXORA<span>✦</span></a>
  <h1>@yield('title')</h1>
  @yield('content')
  <p id="vendorError" role="alert" aria-live="polite"></p>
  <div class="actions"><a class="btn" href="{{ $vendorMode === 'challenge' ? route('home') : route('vendor.dashboard') }}">{{ $vendorMode === 'challenge' ? 'العودة للرئيسية' : 'العودة للوحة' }}</a></div>
 </main>
</body></html>
