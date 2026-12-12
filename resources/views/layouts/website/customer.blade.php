<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ \Melbedran\Multira\Facades\Multira::getCurrentLocaleDirection() }}"><head>
<x-localization /><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#761c35"><title>{{ $title }} | NEXORA</title><link rel="icon" href="../store-experience/assets/favicon.svg"><link rel="stylesheet" href="customer.css">
@include('front.customer._session')
@include('front.catalog._state')
<script id="nexora-orders-data" type="application/json">@json($orderState ?? ['orders' => [], 'pagination' => null])</script>
<script>window.NexoraOrders=JSON.parse(document.getElementById('nexora-orders-data').textContent);</script>
<script defer src="../mall/mall-data.js"></script>
<script defer src="../admin/registry.js"></script><script defer src="../store-experience/data/catalog.js"></script>
<script defer src="../vendor/adapter.js"></script><script defer src="../store-experience/js/state.js"></script><script defer src="order-client.js"></script><script defer src="model.js"></script><script defer src="view.js"></script>
@stack('scripts')
@stack('styles')
</head><body data-page="{{ $page }}"><a class="skip" href="#main">تخطّ إلى المحتوى</a>
<header><div class="bar"><a class="brand" href="../index.html" dir="ltr">NEXORA<span>✦</span></a><nav aria-label="تنقل الزبون"><a href="cart.html" @if($page === 'cart') aria-current="page" @endif>سلة التسوق <b id="count">0</b></a><a href="orders.html" @if($page === 'orders') aria-current="page" @endif>طلباتي</a><a href="account.html" @if(in_array($page, ['account', 'security'])) aria-current="page" @endif>حسابي</a></nav></div></header>
<main id="main"><section class="hero"><div><a href="../mall/search.html">دليل المولات</a><span> / </span> مساحة الزبون<h1>{{ $heading }}</h1><p>{{ $description }}</p></div></section><p id="message" role="alert" hidden></p><div id="app">@yield('content')</div><noscript>فعّل JavaScript لاستخدام نماذج الحساب والتسوق.</noscript></main><footer><a class="brand" dir="ltr" href="../index.html">NEXORA<span>✦</span></a><span>NEXORA · متاجر المولات</span><a href="../mall/search.html">دليل المتاجر ←</a></footer>@if (isset($customer))<x-notice-state portal="customer" />@endif</body></html>
