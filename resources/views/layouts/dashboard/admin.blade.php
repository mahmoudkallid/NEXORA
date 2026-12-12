<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ \Melbedran\Multira\Facades\Multira::getCurrentLocaleDirection() }}" data-mall-admin="true"><head>
<x-localization />
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#46192a"><title>بوابة إدارة المول | NEXORA</title>
<link rel="icon" href="../store-experience/assets/favicon.svg"><link rel="stylesheet" href="../vendor/vendor.css"><link rel="stylesheet" href="admin.css"><link rel="stylesheet" href="panda-login.css">
@include('dashboard.pages.admin._session')
<script defer src="../mall/mall-data.js"></script><script defer src="registry.js"></script><script defer src="../store-experience/data/catalog.js"></script><script defer src="../vendor/adapter.js"></script><script defer src="../vendor/ledger.js"></script><script defer src="metrics.js"></script><script defer src="panda-login.js"></script><script defer src="shell.js"></script><script defer src="operations.js"></script><script defer src="reports.js"></script>
</head><body><a class="skip" href="#main">تخطّ إلى المحتوى</a><div id="app"></div><dialog id="panel" aria-labelledby="panel-title"><div id="panel-body"></div></dialog><div id="toast" role="status" hidden></div><template id="adminLoginTemplate">@include('dashboard.pages.admin._login')</template>
@if (($adminMode ?? '') === 'dashboard')
@canAbility('staff.manage')
<template id="adminOfficerAccountFields">@include('dashboard.pages.admin.officers._form')</template>
<template id="adminVendorAccountFields">@include('dashboard.pages.admin.vendors._form')</template>
@endcanAbility
@if (Gate::allows('store.create') || Gate::allows('store.update'))
<template id="adminFloorFields">@include('dashboard.pages.admin.floors._form')</template>
<template id="adminStoreFields">@include('dashboard.pages.admin.stores._form')</template>

@endif
@endif
<noscript>فعّل JavaScript لاستخدام لوحة الإدارة.</noscript>@if (($adminMode ?? '') === 'dashboard')<x-notice-state portal="admin" />@endif</body></html>
