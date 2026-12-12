<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ \Melbedran\Multira\Facades\Multira::getCurrentLocaleDirection() }}">
<head>
<x-localization />
@include('front.catalog._state')
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#a71920">
  <meta name="description" content="اكتشف متاجر ومنتجات NEXORA: منتجات وأسعار المتاجر المنشورة، والدفع عند الاستلام.">
  <title>{{ $offersOnly ? 'العروض الحالية' : 'البحث' }} — NEXORA</title>
  <link rel="icon" href="../store-experience/assets/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="../store-experience/css/experience.css">
  <link rel="stylesheet" href="../store-experience/css/experience-v2.css">

<style>
/* NEXORA Search Page — Scoped Styling */

.nxp-store-page #catalog-search.nxp-collection-top {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 100px;
  align-items: stretch;
  gap: 12px;
  width: 100%;
  margin-bottom: 18px;
}

/* Remove duplicate borders around search */
.nxp-store-page #catalog-search .nxp-search-field,
.nxp-store-page #catalog-search .nxp-search-field:focus-within {
  display: block;
  min-width: 0;
  padding: 0 !important;
  border: 0 !important;
  outline: 0 !important;
  box-shadow: none !important;
  background: transparent !important;
}

.nxp-store-page #catalog-search .nxp-search-field::before,
.nxp-store-page #catalog-search .nxp-search-field::after {
  display: none !important;
}

.nxp-store-page #catalog-search .nxp-caption {
  display: none;
}

.nxp-store-page #catalog-search input[type="search"] {
  display: block;
  box-sizing: border-box;
  width: 100%;
  height: 52px;
  min-height: 0;
  padding: 0 18px !important;
  border: 1px solid #e4d6ce !important;
  border-radius: 12px !important;
  outline: none !important;
  box-shadow: none !important;
  background: #fff !important;
}

.nxp-store-page #catalog-search input[type="search"]:focus {
  border-color: #a71920 !important;
  box-shadow: 0 0 0 3px rgba(167, 25, 32, .12) !important;
}

.nxp-store-page #catalog-search button {
  min-height: 52px;
  height: 52px;
  margin: 0;
  border-radius: 12px;
}

/* Category filters */
.nxp-store-page .nxp-category-tabs {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: flex-start;
  gap: 10px;
  width: 100%;
  overflow: visible;
}

.nxp-store-page .nxp-category-tabs button {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  min-height: 42px;
  padding: 8px 18px;
  margin: 0;
  border: 1px solid #e8d9cf;
  border-radius: 999px;
  background: #fff;
  color: #604b44;
  box-shadow: none;
  white-space: nowrap;
  transition: background .2s, color .2s, border-color .2s;
}

.nxp-store-page .nxp-category-tabs button[aria-pressed="true"] {
  background: #a71920;
  color: #fff;
  border-color: #a71920;
}

@media (max-width: 640px) {
  .nxp-store-page #catalog-search.nxp-collection-top {
    grid-template-columns: minmax(0, 1fr) 78px;
    gap: 8px;
  }

  .nxp-store-page .nxp-category-tabs {
    gap: 8px;
  }

  .nxp-store-page .nxp-category-tabs button {
    min-height: 38px;
    padding: 7px 12px;
    font-size: 13px;
  }
}
</style>

  <script src="mall-data.js" defer></script>
<script src="../admin/registry.js" defer></script>
  <script src="../store-experience/data/catalog.js" defer></script>
<script src="../vendor/adapter.js" defer></script>
  <script src="../store-experience/js/state.js" defer></script>
  <script src="../store-experience/js/ui.js" defer></script>
  <script src="../store-experience/js/search.js" defer></script>
  <script src="../store-experience/js/motion.js" defer></script>
  <script src="../store-experience/js/experience-v2.js" defer></script>
</head>
<body class="nxp-page nxp-store-page" data-offers-only="{{ $offersOnly ? 'true' : 'false' }}">
  <a class="nxp-skip" href="#nxp-main">انتقل إلى المحتوى</a>
  <header id="nxp-header" class="nxp-header"></header>
  <main id="nxp-main" tabindex="-1">
<section class="nxp-wrap nxp-collection">
<div class="nxp-section-heading"><h1>{{ $offersOnly ? 'العروض الحالية' : 'ابحث في NEXORA' }}</h1></div>
<form id="catalog-search" action="{{ route('catalog.search') }}" method="get" class="nxp-collection-top" role="search">
@if($offersOnly)<input type="hidden" name="offers" value="1">@endif
<label class="nxp-search-field" style="flex:1;margin-bottom:0"><span class="nxp-caption">ابحث</span><input name="q" type="search" value="{{ $q }}" maxlength="120" aria-label="ابحث عن منتج أو متجر أو مول" placeholder="منتج، متجر أو مول..."></label>
<button class="nxp-button nxp-button-primary" type="submit" name="category" value="{{ $category }}">بحث</button>
</form>
<div class="nxp-collection-top"><div class="nxp-category-tabs" role="group" aria-label="فئة المتاجر">
<button form="catalog-search" type="submit" name="category" value="" aria-pressed="{{ $category ? 'false' : 'true' }}">كل الفئات</button>

@foreach($publicCatalog['categories'] as $item)
    <button
        form="catalog-search"
        type="submit"
        name="category"
        value="{{ $item['id'] }}"
        aria-pressed="{{ $category === $item['id'] ? 'true' : 'false' }}">
        {{ $item['name'] }}
    </button>
@endforeach

</div></div>
@unless($offersOnly)
<h2>المولات</h2><div class="nxp-product-grid">
@forelse($malls as $mall)
<article class="nxp-card"><div class="nxp-card-media" style="aspect-ratio: 2.4 / 1;"><a class="nxp-card-image" href="{{ route('catalog.mall', ['mall' => $mall->id]) }}"><img style="object-fit:cover;padding:0" src="{{ $mall->publicData()['image'] }}" alt="{{ $mall->getTranslation('name') }}" loading="lazy" width="600" height="600"></a></div><div class="nxp-card-info"><h3><a href="{{ route('catalog.mall', ['mall' => $mall->id]) }}">{{ $mall->getTranslation('name') }}</a></h3><p>{{ $mall->getTranslation('city') }}</p></div></article>
@empty<p>لا توجد مولات مطابقة.</p>@endforelse
</div>
<h2>المتاجر</h2><div class="nxp-product-grid">
@forelse($stores as $store)
<article class="nxp-card"><div class="nxp-card-media"><a class="nxp-card-image" href="{{ route('catalog.store', ['id' => $store->id]) }}"><img src="{{ $store->publicData()['image'] }}" alt="صورة توضيحية لفئة {{ $store->getTranslation('name') }}" loading="lazy" width="600" height="600"></a></div><div class="nxp-card-info"><h3><a href="{{ route('catalog.store', ['id' => $store->id]) }}">{{ $store->getTranslation('name') }}</a></h3><p>{{ $store->mall->getTranslation('name') }}</p></div></article>
@empty<p>لا توجد متاجر مطابقة.</p>@endforelse
</div>
@endunless
<h2>{{ $offersOnly ? 'منتجات عليها عروض' : 'المنتجات' }} ({{ $products->total() }})</h2><div id="nxp-search-products" class="nxp-product-grid" data-ids="{{ $products->pluck('id')->implode(',') }}"></div>
@if($products->isEmpty())<p>{{ $offersOnly ? 'لا توجد عروض متاحة حالياً.' : 'لا توجد منتجات مطابقة.' }}</p>@endif
<nav aria-label="صفحات المنتجات">@if($products->previousPageUrl())<a class="nxp-button" href="{{ $products->previousPageUrl() }}">السابق</a>@endif @if($products->nextPageUrl())<a class="nxp-button" href="{{ $products->nextPageUrl() }}">التالي</a>@endif</nav>
</section>
</main>
  <noscript><div class="nxp-wrap nxp-empty"><h1>لنكتشف NEXORA معاً.</h1><p>فعّل JavaScript لتصفح المنتجات والخيارات والسلة.</p><a href="index.html">العودة إلى مول الحمرا</a></div></noscript>
  <footer id="nxp-footer" class="nxp-footer"></footer>
</body>
</html>
