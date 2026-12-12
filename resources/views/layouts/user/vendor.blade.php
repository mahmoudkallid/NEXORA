<!doctype html><html lang="{{ app()->getLocale() }}" dir="{{ \Melbedran\Multira\Facades\Multira::getCurrentLocaleDirection() }}"><head>
<x-localization /><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#481829"><title>مساحة التاجر | NEXORA</title><link rel="icon" href="../store-experience/assets/favicon.svg"><link rel="stylesheet" href="vendor.css"><link rel="stylesheet" href="animated-login.css">
@include('user.pages.vendor._session')
<script defer src="../mall/mall-data.js"></script>
<script defer src="../admin/registry.js"></script><script defer src="../store-experience/data/catalog.js"></script><script defer src="adapter.js"></script><script defer src="ledger.js"></script><script defer src="qr.js"></script><script defer src="app.js"></script><script defer src="manage.js"></script><script defer src="analytics.js"></script></head><body>
<a class="skip" href="#main">تخطّ إلى المحتوى</a><div id="shell"></div><dialog id="drawer" aria-labelledby="dialog-title"><div id="dialog-body"></div></dialog><div id="toast" role="status" hidden></div><template id="vendorLoginTemplate">@include('user.pages.vendor._login')</template>
@if (($vendorMode ?? '') === 'dashboard')
@if (Gate::allows('product.create') || Gate::allows('product.update'))
<template id="vendorProductFields">@include('user.pages.products._form')</template>
@endif
@canAbility('product.update')
<template id="vendorStockFields">@include('user.pages.products._stock-form')</template>
@endcanAbility
@endif
<noscript>فعّل JavaScript لاستخدام لوحة التاجر.</noscript>@if (($vendorMode ?? '') === 'dashboard')<x-notice-state portal="vendor" />@endif</body></html>
