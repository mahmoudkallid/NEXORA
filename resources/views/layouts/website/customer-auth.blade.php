<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ \Melbedran\Multira\Facades\Multira::getCurrentLocaleDirection() }}">
<head>
<x-localization />
 <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0">
 <meta name="theme-color" content="#a71920">
 <title>@yield('title', 'تسجيل الدخول وإنشاء حساب') | NEXORA</title>
 <link rel="icon" href="../store-experience/assets/favicon.svg">
 <link rel="stylesheet" href="auth-template.css">
 @include('front.customer._session')
 @stack('scripts')
</head>
<body>
 <a class="brand-link" href="../index.html" dir="ltr" aria-label="الرئيسية NEXORA">NEXORA<span>✦</span></a>
 <a class="home-link" href="{{ $returnMall ? route('catalog.mall', ['mall' => $returnMall->id], false) : route('home', [], false) }}">↗ @if($returnMall){{ __('العودة إلى') }} <span data-no-localization>{{ $returnMall->getTranslation('name') }}</span>@else{{ __('العودة إلى الرئيسية') }}@endif</a>
 <div class="bg-circle bg1"></div>
 <div class="bg-circle bg2"></div>
 <div class="bg-circle bg3"></div>
 <main class="auth-wrapper" id="main">
  @yield('content')
 </main>
 <p id="authNotice" class="auth-notice" role="alert" hidden></p>
 <p class="demo-note">حساب NEXORA · تسجيل دخول آمن إلى حسابك</p>
 <noscript>فعّل JavaScript لاستخدام نماذج الحساب.</noscript>
</body>
</html>
