<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ \Melbedran\Multira\Facades\Multira::getCurrentLocaleDirection() }}" class="nx-mall-document">
<head>
<x-localization />
@include('front.catalog._state')
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#a71920">
  <meta name="description" content="استكشف {{ $mall->getTranslation('name') }} في {{ $mall->getTranslation('city') }} ضمن NEXORA: المتاجر والمنتجات والعروض وخريطة المول.">
  <title>{{ $mall->getTranslation('name') }} — {{ $mall->getTranslation('city') }} | NEXORA</title>
  <link href="/fonts/cairo/cairo.css" rel="stylesheet">
  <link rel="stylesheet" href="mall.css">
  <link rel="stylesheet" href="mall-effects.css">
  <link rel="stylesheet" href="mall-polish.css">
  <link rel="stylesheet" href="glowing-store-cards.css">
  <link rel="stylesheet" href="offers-original-parallax.css">
  <script src="mall-data.js" defer></script>
<script src="../admin/registry.js" defer></script>
  <script src="/vendor/animations/vanilla-tilt-1.8.1.min.js" defer></script>
  <script src="mall.js" defer></script>
  <script src="mall-effects.js" defer></script>
  <script src="mall-polish.js" defer></script>
  <script src="offers-original-parallax.js" defer></script>
  <!-- Phase 3: additive store navigation; original maps and effects stay intact. -->
  <script src="../store-experience/js/mall-bridge.js" defer></script>
</head>
<body class="nx-mall-page nx-mall-edition">
  <div class="nx-mall-scroll-progress" aria-hidden="true"><span id="nx-mall-scroll-progress"></span></div>
  <a class="nx-mall-skip" href="#nx-mall-main">تخطّ إلى المحتوى</a>
  <svg class="nx-mall-symbols" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <symbol id="nx-icon-arrow" viewBox="0 0 24 24"><path d="M19 12H5m6-6-6 6 6 6"/></symbol>
    <symbol id="nx-icon-pin" viewBox="0 0 24 24"><path d="M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></symbol>
    <symbol id="nx-icon-search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></symbol>
    <symbol id="nx-icon-map" viewBox="0 0 24 24"><path d="m3 5 6-2 6 2 6-2v16l-6 2-6-2-6 2Zm6-2v16m6-14v16"/></symbol>
    <symbol id="nx-icon-bag" viewBox="0 0 24 24"><path d="M5 8h14l1 13H4L5 8Z"/><path d="M8 9V6a4 4 0 0 1 8 0v3"/></symbol>
    <symbol id="nx-icon-device" viewBox="0 0 24 24"><rect x="6" y="2" width="12" height="20" rx="3"/><path d="M10 5h4m-3 14h2"/></symbol>
    <symbol id="nx-icon-spark" viewBox="0 0 24 24"><path d="m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5L12 3Zm7-1v4m-2-2h4"/></symbol>
    <symbol id="nx-icon-cup" viewBox="0 0 24 24"><path d="M4 8h12v7a6 6 0 0 1-12 0V8Zm12 0h2a3 3 0 0 1 0 6h-2M3 22h15M7 2v2m6-2v2"/></symbol>
    <symbol id="nx-icon-home" viewBox="0 0 24 24"><path d="m3 10 9-7 9 7M5 9v12h14V9m-10 12v-7h6v7"/></symbol>
    <symbol id="nx-icon-smile" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 14s1 3 4 3 4-3 4-3M8 8v2m8-2v2"/></symbol>
    <symbol id="nx-icon-layers" viewBox="0 0 24 24"><path d="m12 3 10 5-10 5L2 8l10-5ZM2 12l10 5 10-5M2 16l10 5 10-5"/></symbol>
    <symbol id="nx-icon-tag" viewBox="0 0 24 24"><path d="M3 3h9l9 9-9 9-9-9V3Z"/><circle cx="8" cy="8" r="1"/></symbol>
    <symbol id="nx-icon-external" viewBox="0 0 24 24"><path d="M14 3h7v7m0-7L10 14M10 3H3v18h18v-7"/></symbol>
    <symbol id="nx-icon-close" viewBox="0 0 24 24"><path d="m6 6 12 12M6 18 18 6"/></symbol>
  </svg>
  <div class="nx-mall-announcement">أكثر من مجرد مول <span aria-hidden="true">✦</span> وجهات وتجارب تجمعنا</div>
  <header class="nx-mall-header">
    <div class="nx-mall-header-inner nx-mall-container">
      <a class="nx-mall-brand" href="../index.html" aria-label="العودة إلى NEXORA الرئيسية">
        <span class="nx-mall-brand-mark" aria-hidden="true">N<i></i></span>
        <span class="nx-mall-brand-copy" dir="ltr"><strong>NEXORA</strong><small>MORE THAN A MALL</small></span>
      </a>
      <button class="nx-mall-menu" type="button" id="nx-mall-menu" aria-expanded="false" aria-controls="nx-mall-nav" aria-label="فتح قائمة التنقل"><span></span><span></span><span></span></button>
      <nav class="nx-mall-nav" id="nx-mall-nav" aria-label="التنقل في صفحة المول">
        <a class="nx-mall-nav-link is-active" href="#overview" aria-current="location">عن المول</a>
        <a class="nx-mall-nav-link" href="#stores">المتاجر</a>
        
        <a class="nx-mall-nav-link" href="#offers">العروض</a>
        <a class="nx-mall-nav-link" href="#visit">خطّط لزيارتك</a>
      </nav>
      <button class="nx-mall-motion-toggle" id="nx-mall-motion-toggle" type="button" aria-pressed="false" aria-label="إيقاف المؤثرات الحركية" title="تهدئة حركة الصفحة" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 13h3l3-8 4 14 3-8h3"/></svg><span>الحركة <b id="nx-mall-motion-label">مفعّلة</b></span></button>
      <a class="nx-mall-back" href="../index.html">الرئيسية <svg class="nx-mall-icon" aria-hidden="true"><use href="#nx-icon-home"/></svg></a>
    </div>
  </header>
  <main id="nx-mall-main">
    <section class="nx-mall-overview" id="overview" aria-labelledby="nx-mall-title">
      <div class="nx-mall-aurora" aria-hidden="true"><i></i><i></i><i></i></div>
      <div class="nx-mall-hero-gridlines" aria-hidden="true"></div>
      <div class="nx-mall-container">
        <nav class="nx-mall-breadcrumb" aria-label="مسار الصفحة"><a href="../index.html">الرئيسية</a><span aria-hidden="true">/</span><a href="../index.html#malls">المولات</a><span aria-hidden="true">/</span><span aria-current="page">{{ $mall->getTranslation('name') }}</span></nav>
        <div class="nx-mall-hero">
          <div class="nx-mall-hero-copy">
            <span class="nx-mall-eyebrow"><span class="nx-mall-dot"></span> وجهتك، أقرب إليك</span>
            <p class="nx-mall-location"><svg class="nx-mall-icon" aria-hidden="true"><use href="#nx-icon-pin"/></svg> {{ $mall->getTranslation('city') }}</p>
            <h1 id="nx-mall-title"><span class="nx-mall-title-line">كل وجهاتك،</span><span class="nx-mall-title-line">في <em>{{ $mall->getTranslation('name') }}.</em></span></h1>
            <p class="nx-mall-intro">تفاصيل تحبّها، ومتاجر تكتشفها، ولحظات تشاركها.<br class="nx-mall-desktop-break"> ابدأ جولتك من هنا، ودع التجربة تأخذك أبعد.</p>
            <div class="nx-mall-hero-actions">
              <a class="nx-mall-button nx-mall-button-primary" href="#stores">استكشف المتاجر <svg class="nx-mall-icon" aria-hidden="true"><use href="#nx-icon-arrow"/></svg></a>
              
            </div>
            <p class="nx-mall-hero-note"><svg class="nx-mall-icon" aria-hidden="true"><use href="#nx-icon-spark"/></svg> اكتشف متاجر المول ومنتجاته عبر NEXORA</p>
          </div>
          <div class="nx-mall-hero-visual">
            <div class="nx-mall-orbit-field" aria-hidden="true"><span class="nx-mall-orbit nx-mall-orbit-one"></span><span class="nx-mall-orbit nx-mall-orbit-two"></span><span class="nx-mall-orbit nx-mall-orbit-three"></span><i class="nx-mall-orbit-star">✦</i></div>
            <span class="nx-mall-scene-index" aria-hidden="true" dir="ltr">N° 01 — THE MALL EXPERIENCE</span>
            <div class="nx-mall-hero-frame"><img src="{{ $publicCatalog['mall']['image'] }}" alt="صورة توضيحية لمجمع تجاري عند الغروب" width="1536" height="1024" fetchpriority="high"><div class="nx-mall-hero-shade"></div>
              <canvas class="nx-mall-atmosphere" id="nx-mall-atmosphere" aria-hidden="true"></canvas>
              <span class="nx-mall-scene-sweep" aria-hidden="true"></span>
              <svg class="nx-mall-portal-lines" viewBox="0 0 600 600" preserveAspectRatio="none" aria-hidden="true"><path class="nx-mall-portal-outer" d="M25 580V220C25 108 118 20 300 20s275 88 275 200v360"/><path class="nx-mall-portal-inner" d="M40 565V225C40 120 130 37 300 37s260 83 260 188v340"/></svg>
              <span class="nx-mall-photo-note">صورة توضيحية</span>
              <div class="nx-mall-hero-caption"><span dir="ltr">NEXORA MALL</span><strong>هنا، تبدأ حكايتك.</strong><small>تسوّق. اكتشف. استمتع.</small></div>
            </div>
            <div class="nx-mall-hero-seal" aria-hidden="true"><svg class="nx-mall-seal-ring" viewBox="0 0 120 120"><defs><path id="nx-mall-seal-path" d="M60 14a46 46 0 1 1-.1 0"/></defs><text><textPath href="#nx-mall-seal-path" textLength="282" lengthAdjust="spacing">NEXORA · MORE THAN A MALL · </textPath></text></svg><span>N</span></div>
            <div class="nx-mall-scene-ticket" aria-hidden="true"><span dir="ltr">YOUR NEXT DESTINATION</span><strong>عالم ينتظرك.</strong><div><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div><small>{{ $mall->getTranslation('city') }}</small></div>
            
          </div>
        </div>
        <div class="nx-mall-statistics" aria-label="معلومات المول">
          <div class="nx-mall-stats-intro"><span class="nx-mall-eyebrow">مكان واحد. خيارات أكثر.</span><p>جولتك في {{ $mall->getTranslation('name') }}</p></div>
          <div class="nx-mall-stat"><strong id="nx-mall-stat-stores">09</strong><span>متاجر نشطة</span></div>
          <div class="nx-mall-stat"><strong id="nx-mall-stat-categories">06</strong><span>فئات للتصفّح</span></div>
          <div class="nx-mall-stat"><strong id="nx-mall-stat-floors">02</strong><span>طوابق المول</span></div>
          
        </div>
      </div>
    </section>
    <div class="nx-mall-marquee" aria-hidden="true">
      <div class="nx-mall-marquee-track"><span>اكتشف <i>✦</i> تسوّق <i>✦</i> استمتع <i>✦</i> <b dir="ltr">MORE THAN A MALL</b> <i>✦</i></span><span>اكتشف <i>✦</i> تسوّق <i>✦</i> استمتع <i>✦</i> <b dir="ltr">MORE THAN A MALL</b> <i>✦</i></span></div>
    </div>
    <section class="nx-mall-section nx-mall-categories-section" aria-labelledby="nx-mall-categories-title">
      <div class="nx-mall-container">
        <div class="nx-mall-section-heading nx-mall-reveal"><div><span class="nx-mall-eyebrow">لكل ذوق، وجهة</span><h2 id="nx-mall-categories-title">على مزاجك، <em>ابدأ الاكتشاف.</em></h2></div><p>اختر ما تحب، ودعنا نقرّب لك الخيارات.</p></div>
        <div class="nx-mall-categories" id="nx-mall-categories" role="group" aria-label="اختيار تصنيف المتاجر"></div>
        <noscript><p class="nx-mall-notice">فعّل JavaScript لعرض التصنيفات ودليل المتاجر والبحث التفاعلي.</p></noscript>
      </div>
    </section>
    <section class="nx-mall-section nx-mall-directory" id="stores" aria-labelledby="nx-mall-stores-title">
      <div class="nx-mall-container">
        <div class="nx-mall-section-heading nx-mall-reveal"><div><span class="nx-mall-eyebrow">تجربة تستحق وقتك</span><h2 id="nx-mall-stores-title" tabindex="-1">متاجر المول، <em>بين يديك.</em></h2></div><span class="nx-mall-section-number" aria-hidden="true">01 / DISCOVER</span></div>
        <div class="nx-mall-demo-note"><svg class="nx-mall-icon" aria-hidden="true"><use href="#nx-icon-spark"/></svg><p><strong>دليل المتاجر.</strong> المتاجر والمنتجات من بيانات المول. صور الفئات توضيحية؛ السلة والطلبات محفوظة في حسابك عند تسجيل الدخول.</p></div>
        <form class="nx-mall-filters" id="nx-mall-filters" role="search" aria-label="بحث وفلترة المتاجر">
          <div class="nx-mall-filters-heading"><span class="nx-mall-filters-emblem"><svg class="nx-mall-icon" aria-hidden="true"><use href="#nx-icon-search"/></svg></span><span><strong>اكتشف متجرك المفضّل</strong><small>ابحث بالاسم أو اختر التصنيف والطابق المناسب لك</small></span><span class="nx-mall-filters-live"><i aria-hidden="true"></i> نتائج فورية</span></div>
          <div class="nx-mall-search-row">
            <label class="nx-mall-search-label" for="nx-mall-search"><svg class="nx-mall-icon" aria-hidden="true"><use href="#nx-icon-search"/></svg><span class="nx-mall-sr-only">ابحث باسم المتجر</span><input type="search" id="nx-mall-search" name="q" placeholder="اكتب اسم المتجر الذي تبحث عنه..." autocomplete="off" maxlength="120"><span class="nx-mall-search-hint" aria-hidden="true">ابحث الآن <span>←</span></span></label>
            <label class="nx-mall-sort-label" for="nx-mall-sort"><span>ترتيب النتائج</span><select id="nx-mall-sort" name="sort"><option value="featured">المقترح لك</option><option value="name">الاسم: أ–ي</option><option value="floor">الطابق</option><option value="discount">أعلى خصم</option></select></label>
          </div>
          <div class="nx-mall-filter-row">
            <label class="nx-mall-field" for="nx-mall-category"><span>التصنيف</span><select id="nx-mall-category" name="category"><option value="all">جميع التصنيفات</option></select></label>
            <label class="nx-mall-field" for="nx-mall-floor"><span>الطابق</span><select id="nx-mall-floor" name="floor"><option value="all">جميع الطوابق</option></select></label>
            <label class="nx-mall-field" for="nx-mall-status"><span>حالة المتجر</span><select id="nx-mall-status" name="status"><option value="all">جميع الحالات</option><option value="open">مفتوح</option><option value="closed">مغلق</option></select></label>
            <label class="nx-mall-offer-check"><input id="nx-mall-offers-only" name="offers" type="checkbox"><svg class="nx-mall-icon" aria-hidden="true"><use href="#nx-icon-tag"/></svg><span>متاجر لديها عروض</span></label>
            <button class="nx-mall-reset" type="reset">إعادة الضبط <span aria-hidden="true">↺</span></button>
          </div>
        </form>
        <div class="nx-mall-results-row"><p id="nx-mall-results" role="status" aria-live="polite" aria-atomic="true">جارٍ تجهيز الدليل…</p><span>اختر متجراً لتكتشف تفاصيله <span aria-hidden="true">↙</span></span></div>
        <div class="nx-mall-store-grid" id="nx-mall-store-grid"></div>
        <div class="nx-mall-empty" id="nx-mall-empty" hidden><span class="nx-mall-empty-symbol"><svg class="nx-mall-icon" aria-hidden="true"><use href="#nx-icon-search"/></svg></span><h3>لم نجد متجراً بهذه الخيارات</h3><p>جرّب اسماً آخر، أو وسّع نطاق البحث بإعادة ضبط الفلاتر.</p><button class="nx-mall-button nx-mall-button-primary" type="button" id="nx-mall-empty-reset">عرض جميع المتاجر <svg class="nx-mall-icon" aria-hidden="true"><use href="#nx-icon-arrow"/></svg></button></div>
        <p class="nx-mall-data-error nx-mall-notice" id="nx-mall-data-error" role="alert" hidden>تعذّر تحميل بيانات الدليل. أعد تحميل الصفحة وتأكد من وجود ملف mall-data.js بجانبها.</p>
      </div>
    </section>
    <section class="nx-mall-section nx-mall-offers-section" id="offers" aria-labelledby="nx-mall-offers-title">
      <div class="nx-mall-container">
        <div class="nx-mall-offer-spark" aria-hidden="true">✦</div>
        <div class="nx-mall-section-heading nx-mall-reveal"><div><span class="nx-mall-eyebrow">فرصتك لاكتشاف المزيد</span><h2 id="nx-mall-offers-title">اختيارات جميلة، <em>وعروض أجمل.</em></h2><p>عروض المنتجات السارية من متاجر المول، بالسعر الحالي عند الشراء.</p></div><button class="nx-mall-text-button" type="button" id="nx-mall-all-offers">جميع متاجر العروض <svg class="nx-mall-icon" aria-hidden="true"><use href="#nx-icon-arrow"/></svg></button></div>
        <div class="nx-mall-parallax-toolbar"><button class="mode-switch" id="nx-mall-parallax-mode-switch" type="button" title="تبديل ألوان بطاقات العروض" aria-label="تبديل ألوان بطاقات العروض" aria-pressed="false"><svg class="moon" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" width="36" height="36" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"></path></svg></button></div>
        <div class="nx-mall-offer-grid" id="nx-mall-offer-grid"></div>
      </div>
    </section>
    <section class="nx-mall-section nx-mall-visit" id="visit" aria-labelledby="nx-mall-visit-title">
      <div class="nx-mall-container"><div class="nx-mall-visit-card nx-mall-reveal"><div class="nx-mall-visit-image"><img src="/assets/optimized/mall-discovery-feature-960.webp" srcset="/assets/optimized/mall-discovery-feature-480.webp 480w, /assets/optimized/mall-discovery-feature-960.webp 960w, /assets/mall-discovery-feature.jpg 2048w" sizes="(max-width: 980px) 100vw, 50vw" decoding="async" alt="صورة توضيحية لبهو مول" loading="lazy" width="768" height="768"><span>كل زيارة، حكاية.</span></div><div class="nx-mall-visit-copy"><span class="nx-mall-eyebrow">نلتقي في المول</span><h2 id="nx-mall-visit-title">رتّب جولتك،<br><em>واستمتع بالتفاصيل.</em></h2><p>{{ $mall->getTranslation('city') }}. استكشف الدليل والخريطة لاختيار وجهاتك قبل الزيارة.</p><div class="nx-mall-visit-facts"><div><svg class="nx-mall-icon" aria-hidden="true"><use href="#nx-icon-pin"/></svg><span><b>الموقع</b><small>{{ $mall->getTranslation('name') }} — {{ $mall->getTranslation('city') }}</small></span></div><div><svg class="nx-mall-icon" aria-hidden="true"><use href="#nx-icon-layers"/></svg><span><b>معلومات الزيارة</b><small>ساعات العمل والعنوان التفصيلي لم تُعتمد بعد.</small></span></div></div><a class="nx-mall-button nx-mall-button-primary" href="#stores">ابدأ جولتك الآن <svg class="nx-mall-icon" aria-hidden="true"><use href="#nx-icon-arrow"/></svg></a></div></div></div>
    </section>
  </main>
  <footer class="nx-mall-footer"><div class="nx-mall-container"><div class="nx-mall-footer-top"><a class="nx-mall-brand" href="../index.html"><span class="nx-mall-brand-mark" aria-hidden="true">N<i></i></span><span class="nx-mall-brand-copy" dir="ltr"><strong>NEXORA</strong><small>MORE THAN A MALL</small></span></a><p>وجهات أقرب. تجارب أجمل.</p><nav aria-label="روابط التذييل"><a href="../index.html">الرئيسية</a><a href="#stores">المتاجر</a><a href="../contact-experience/index.html " target="_blank">تواصل معنا</a></nav><a class="nx-mall-to-top" href="#overview" aria-label="العودة إلى بداية الصفحة">↑</a></div><div class="nx-mall-footer-bottom"><span>© <span id="nx-mall-year">2026</span> NEXORA</span><span>{{ $mall->getTranslation('name') }} — دليل المتاجر والمنتجات</span><span dir="ltr">DESIGNED TO DISCOVER.</span></div></div></footer>
  <dialog class="nx-mall-dialog" id="nx-mall-store-dialog" aria-labelledby="nx-mall-dialog-title" aria-describedby="nx-mall-dialog-demo"><button class="nx-mall-dialog-close" id="nx-mall-dialog-close" type="button" aria-label="إغلاق تفاصيل المتجر" autofocus><svg class="nx-mall-icon" aria-hidden="true"><use href="#nx-icon-close"/></svg></button><div id="nx-mall-dialog-body"></div></dialog>
  <div class="nx-mall-sr-only" id="nx-mall-feedback" role="status" aria-live="polite"></div>
</body>
</html>
