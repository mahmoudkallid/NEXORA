<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ \Melbedran\Multira\Facades\Multira::getCurrentLocaleDirection() }}"><head>
<x-localization />
 <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
 <title>@yield('title') | NEXORA</title>
 <link rel="icon" href="../store-experience/assets/favicon.svg">
 <link rel="stylesheet" href="/vendor/vendor.css"><link rel="stylesheet" href="/admin/admin.css">
 <link rel="stylesheet" href="/admin/verification.css">
 @include('dashboard.pages.fulfillment._session')
 <script defer src="/fulfillment/auth.js"></script>
</head><body class="admin-verification">
 <main class="card admin-security" id="main">
  <a class="brand" dir="ltr" href="/">NEXORA<span>✦</span></a>
  <h1>@yield('title')</h1>
  @yield('content')
  <p id="adminError" role="alert" aria-live="polite"></p>
  @php($canReturnToDashboard = $fulfillmentMode === 'security' || ($fulfillmentMode === 'setup' && ! $officer->requiresTwoFactor()))
  <div class="actions"><a class="btn" href="{{ $canReturnToDashboard ? route('fulfillment.dashboard') : route('home') }}">{{ $canReturnToDashboard ? __('العودة للوحة') : __('العودة للرئيسية') }}</a></div>
 </main>
</body></html>
