(() => {
  'use strict';
  const $ = (id) => document.getElementById(id);
  const page = document.body;
  const data = window.NexoraMallData;
  const dialog = $('nx-mall-store-dialog');
  const menu = $('nx-mall-menu');
  const nav = $('nx-mall-nav');
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const motionIsReduced = () => reducedMotion.matches || document.documentElement.classList.contains('nx-mall-motion-paused');
  const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch]);
  // Warm the hover image when its card approaches the viewport, not after hover.
  const cardMediaObserver = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
    for (const entry of entries) if (entry.isIntersecting) {
      entry.target.querySelectorAll('img').forEach(img => { img.decoding = 'async'; img.loading = 'eager'; });
      cardMediaObserver.unobserve(entry.target);
    }
  }, {rootMargin:'300px'}) : null;
  const icon = (name) => `<svg class="nx-mall-icon" aria-hidden="true"><use href="#nx-icon-${escapeHtml(name)}"/></svg>`;
  const normalize = (value) => String(value).normalize('NFKD').replace(/[\u064b-\u065f\u0670\u0640]/g, '').replace(/[أإآٱ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').toLocaleLowerCase('ar').trim();
  const digits = (value) => String(value).padStart(2, '0');
  const feedback = (message) => { $('nx-mall-feedback').textContent = message; };
  const scrollTo = (id) => $(id)?.scrollIntoView({ behavior: motionIsReduced() ? 'auto' : 'smooth', block: 'start' });
  let lastTrigger = null;

  // Navigation is local to this page; no legacy script is loaded or changed.
  function closeMenu(restoreFocus = false) {
    nav.classList.remove('is-open');
    menu.setAttribute('aria-expanded', 'false');
    menu.setAttribute('aria-label', 'فتح قائمة التنقل');
    if (restoreFocus) menu.focus();
  }
  menu.addEventListener('click', () => {
    const open = menu.getAttribute('aria-expanded') !== 'true';
    menu.setAttribute('aria-expanded', String(open));
    menu.setAttribute('aria-label', open ? 'إغلاق قائمة التنقل' : 'فتح قائمة التنقل');
    nav.classList.toggle('is-open', open);
  });
  nav.addEventListener('click', (event) => {
    const link = event.target.closest('a');
    if (!link) return;
    closeMenu();
    const heading = document.querySelector(`${link.getAttribute('href')} h2, ${link.getAttribute('href')} h1`);
    if (heading) {
      heading.setAttribute('tabindex', '-1');
      heading.focus({ preventScroll: true });
    }
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menu.getAttribute('aria-expanded') === 'true') closeMenu(true);
  });
  document.addEventListener('click', (event) => {
    if (menu.getAttribute('aria-expanded') === 'true' && !event.target.closest('.nx-mall-header')) closeMenu();
  });
  const desktopQuery = window.matchMedia('(min-width: 701px)');
  desktopQuery.addEventListener('change', () => closeMenu());
  $('nx-mall-year').textContent = String(new Date().getFullYear());

  // Browser-native dialog supplies focus containment, inert background and Escape.
  function closeDialog() { if (dialog.open) dialog.close(); }
  $('nx-mall-dialog-close').addEventListener('click', closeDialog);
  dialog.addEventListener('click', (event) => {
    if (event.target !== dialog) return;
    const rect = dialog.getBoundingClientRect();
    if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) closeDialog();
  });
  dialog.addEventListener('close', () => {
    page.classList.remove('nx-mall-modal-open');
    if (lastTrigger?.isConnected) lastTrigger.focus({ preventScroll: true });
    lastTrigger = null;
  });
  // Image failures stay visible and understandable instead of broken thumbnails.
  document.addEventListener('error', (event) => {
    if (event.target instanceof HTMLImageElement && event.target.closest('.nx-mall-page')) {
      event.target.parentElement.classList.add('nx-mall-image-failed');
    }
  }, true);

  // Missing fixtures do not disable navigation or footer.
  if (!data || !Array.isArray(data.stores) || !Array.isArray(data.categories) || !Array.isArray(data.offers) || !Array.isArray(data.floors)) {
    $('nx-mall-data-error').hidden = false;
    $('nx-mall-results').textContent = 'الدليل غير متاح حالياً';
    Array.from($('nx-mall-filters').elements).forEach((control) => { control.disabled = true; });
    $('nx-mall-all-offers').disabled = true;
    return;
  }
  const categoryMap = new Map(data.categories.map((item) => [item.id, item]));
  const floorMap = new Map(data.floors.map((item) => [item.id, item]));
  const storeMap = new Map(data.stores.map((item) => [item.id, item]));
  const offersFor = (storeId) => data.offers.filter((offer) => offer.storeId === storeId);
  const discountFor = (storeId) => Math.max(0, ...offersFor(storeId).map((offer) => offer.percent));
  const form = $('nx-mall-filters');
  const fields = { q: $('nx-mall-search'), category: $('nx-mall-category'), floor: $('nx-mall-floor'), status: $('nx-mall-status'), offers: $('nx-mall-offers-only'), sort: $('nx-mall-sort') };
  const defaults = { q: '', category: 'all', floor: 'all', status: 'all', offers: false, sort: 'featured' };
  $('nx-mall-stat-stores').textContent = digits(data.stores.length);
  $('nx-mall-stat-categories').textContent = digits(data.categories.length);
  $('nx-mall-stat-floors').textContent = digits(data.floors.length);
  fields.category.insertAdjacentHTML('beforeend', data.categories.map((item) => `<option value="${escapeHtml(item.id)}">${escapeHtml(item.name)}</option>`).join(''));
  fields.floor.insertAdjacentHTML('beforeend', data.floors.map((item) => `<option value="${escapeHtml(item.id)}">${escapeHtml(item.name)}</option>`).join(''));
  const categoryCount = (id) => {
    const count = data.stores.filter((store) => store.category === id).length;
    return count === 1 ? 'متجر' : count === 2 ? 'متجران' : `${count} متاجر`;
  };
  $('nx-mall-categories').innerHTML = data.categories.map((item) => `<button class="nx-mall-category" type="button" data-nx-category="${escapeHtml(item.id)}" aria-pressed="false" aria-controls="nx-mall-store-grid"><span class="nx-mall-category-image"><img src="${escapeHtml(item.image)}" alt="" width="200" height="140" loading="lazy"></span><span class="nx-mall-category-icon">${icon(item.icon)}</span><span class="nx-mall-category-info"><strong>${escapeHtml(item.name)}</strong><small>${categoryCount(item.id)}</small></span></button>`).join('');

  function getState() { return { q: fields.q.value.trim(), category: fields.category.value, floor: fields.floor.value, status: fields.status.value, offers: fields.offers.checked, sort: fields.sort.value }; }
  function syncUrl(state) {
    // Keep the URL bookmarkable without a server; file:// browsers may disallow it.
    try {
      const url = new URL(window.location.href);
      Object.entries(state).forEach(([key, value]) => {
        if (value === defaults[key]) url.searchParams.delete(key);
        else url.searchParams.set(key, key === 'offers' ? '1' : String(value));
      });
      history.replaceState(null, '', url);
    } catch (_) { /* All in-page interactions still work on file://. */ }
  }
  function loadUrl() {
    const query = new URLSearchParams(window.location.search);
    fields.q.value = (query.get('q') || '').slice(0, 120);
    for (const key of ['category', 'floor', 'status', 'sort']) {
      const value = query.get(key) || defaults[key];
      fields[key].value = Array.from(fields[key].options).some((option) => option.value === value) ? value : defaults[key];
    }
    fields.offers.checked = query.get('offers') === '1';
  }
  function renderStores(updateUrl = true) {
    const state = getState();
    const query = normalize(state.q);
    const stores = data.stores.filter((store) =>
      (!query || normalize(`${store.name} ${store.english}`).includes(query)) &&
      (state.category === 'all' || store.category === state.category) &&
      (state.floor === 'all' || store.floor === state.floor) &&
      (state.status === 'all' || store.status === state.status) &&
      (!state.offers || offersFor(store.id).length > 0)
    );
    stores.sort((a, b) => {
      if (state.sort === 'name') return a.name.localeCompare(b.name, 'ar');
      if (state.sort === 'floor') return data.floors.findIndex((item) => item.id === a.floor) - data.floors.findIndex((item) => item.id === b.floor) || a.featured - b.featured;
      if (state.sort === 'discount') return discountFor(b.id) - discountFor(a.id) || a.featured - b.featured;
      return a.featured - b.featured;
    });
    $('nx-mall-store-grid').innerHTML = stores.map((store) => {
      const category = categoryMap.get(store.category);
      const discount = discountFor(store.id);
      // Keep the original Glowing Product Card structure and motion; each store supplies its own images.
      // CSS preserves original card, circle, logo, product_img and content
      // transitions. NEXORA supplies only colors, Arabic copy, and the working
      // store-details button. No status/offer chips are inserted in the card.
      return `<article class="nx-mall-store-card card nx-template-store-card" data-nx-store-card="${escapeHtml(store.id)}" tabindex="0" aria-label="${escapeHtml(store.name)} — اضغط للدخول إلى تفاصيل المتجر">
        <div class="circle" aria-hidden="true">
          <img class="logo" src="${escapeHtml(store.logo || store.image || category.image)}" alt="" loading="lazy" width="275" height="275">
        </div>
        <img class="product_img" src="${escapeHtml(store.hero || store.image || category.image)}" alt="" loading="lazy" width="220" height="430">
        <div class="content" dir="rtl">
          <h2 data-no-localization>${escapeHtml(store.name)}</h2>
          <p data-no-localization>${escapeHtml(store.description)}</p>
          <button type="button" class="nx-mall-card-open" data-nx-open-store="${escapeHtml(store.id)}" aria-label="عرض تفاصيل ${escapeHtml(store.name)}" aria-haspopup="dialog">عرض تفاصيل المتجر</button>
        </div>
      </article>`;
    }).join('');
    $('nx-mall-store-grid').querySelectorAll('[data-nx-store-card]').forEach(card => {
      if (cardMediaObserver) cardMediaObserver.observe(card);
      else card.querySelectorAll('img').forEach(img => { img.decoding = 'async'; img.loading = 'eager'; });
    });
    $('nx-mall-empty').hidden = stores.length > 0;
    $('nx-mall-results').innerHTML = `عرض <strong>${stores.length}</strong> من <strong>${data.stores.length}</strong> متاجر${state.q ? ` · البحث: ${escapeHtml(state.q)}` : ''}`;
    document.querySelectorAll('[data-nx-category]').forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.nxCategory === state.category)));
    if (updateUrl) syncUrl(state);
  }
  function resetFilters() {
    Object.entries(defaults).forEach(([key, value]) => { if (key === 'offers') fields[key].checked = value; else fields[key].value = value; });
    renderStores();
  }
  form.addEventListener('submit', (event) => event.preventDefault());
  fields.q.addEventListener('input', () => renderStores());
  form.addEventListener('change', () => renderStores());
  form.addEventListener('reset', (event) => { event.preventDefault(); resetFilters(); });
  $('nx-mall-empty-reset').addEventListener('click', () => { resetFilters(); fields.q.focus({ preventScroll: true }); });
  $('nx-mall-categories').addEventListener('click', (event) => {
    const button = event.target.closest('[data-nx-category]');
    if (!button) return;
    fields.category.value = fields.category.value === button.dataset.nxCategory ? 'all' : button.dataset.nxCategory;
    renderStores();
    scrollTo('stores');
    $('nx-mall-stores-title').focus({ preventScroll: true });
  });
  $('nx-mall-all-offers').addEventListener('click', () => {
    resetFilters();
    fields.offers.checked = true;
    renderStores();
    scrollTo('stores');
    $('nx-mall-stores-title').focus({ preventScroll: true });
  });
  window.addEventListener('popstate', () => { loadUrl(); renderStores(false); });

  function openStore(storeId, trigger) {
    const store = storeMap.get(storeId);
    if (!store) return;
    lastTrigger = trigger || document.activeElement;
    const category = categoryMap.get(store.category);
    const offers = offersFor(store.id);
    const gallery = store.gallery?.length ? store.gallery : [store.image];
    $('nx-mall-dialog-body').dataset.storeId=store.id;
    $('nx-mall-dialog-body').innerHTML = `<div class="nx-mall-dialog-image"><img id="nx-mall-dialog-photo" src="${escapeHtml(gallery[0])}" alt="صورة توضيحية لنشاط ${escapeHtml(store.name)}"><span dir="ltr">${escapeHtml(store.english)}</span></div><div class="nx-mall-dialog-content"><span class="nx-mall-eyebrow">${escapeHtml(category.name)}</span><div class="nx-mall-dialog-title-row"><h2 id="nx-mall-dialog-title" data-no-localization>${escapeHtml(store.name)}</h2><span class="nx-mall-store-status${store.status === 'closed' ? ' is-closed' : ''}">${store.status === 'open' ? 'مفتوح' : 'مغلق'}</span></div><p class="nx-mall-dialog-demo" id="nx-mall-dialog-demo">بيانات المتجر ومنتجاته المسجلة. اختر منتجاتك وأكمل الطلب من السلة.</p><p class="nx-mall-dialog-description" data-no-localization>${escapeHtml(store.description)}</p>${gallery.length > 1 ? `<div class="nx-mall-dialog-gallery" role="group" aria-label="صور توضيحية للمتجر">${gallery.map((src, index) => `<button class="nx-mall-gallery-button" type="button" data-nx-gallery="${escapeHtml(src)}" aria-pressed="${index === 0}" aria-label="عرض الصورة التوضيحية ${index + 1}"><img src="${escapeHtml(src)}" alt="" width="55" height="43"></button>`).join('')}</div>` : ''}<div class="nx-mall-dialog-meta"><span>${escapeHtml(category.name)}</span><span>${escapeHtml(floorMap.get(store.floor)?.name||store.floorName||'الطابق غير محدد')}</span><span>الوحدة: <bdi>${escapeHtml(store.unit)}</bdi></span></div><p class="nx-mall-dialog-location">${escapeHtml(store.location)}</p><h3 class="nx-mall-dialog-subtitle">من اختيارات المتجر · المنتجات</h3><div class="nx-mall-dialog-products">${(store.products || []).map((product) => `<div class="nx-mall-product"><img src="${escapeHtml(product.image)}" alt="صورة توضيحية: ${escapeHtml(product.name)}" width="65" height="65"><div><b>${product.id?`<a style="color:inherit;text-decoration:none" href="/mall/product.html?id=${encodeURIComponent(product.id)}" data-no-localization>${escapeHtml(product.name)}</a>`:escapeHtml(product.name)}</b><small>${escapeHtml(product.note)}</small></div></div>`).join('')}</div><h3 class="nx-mall-dialog-subtitle">عروض المتجر</h3>${offers.length ? offers.map((offer) => `<div class="nx-mall-dialog-offer"><b>${offer.percent}% · ${escapeHtml(offer.title)}</b><p>${escapeHtml(offer.description)} ${escapeHtml(offer.label)}.</p></div>`).join('') : '<p class="nx-mall-dialog-no-offer">لا توجد عروض منشورة لهذا المتجر.</p>'}</div>`;
    if (!dialog.open) dialog.showModal();
    page.classList.add('nx-mall-modal-open');
    dialog.scrollTop = 0;
    $('nx-mall-dialog-close').focus({ preventScroll: true });
  }
  document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-nx-open-store]');
    if (opener) { openStore(opener.dataset.nxOpenStore, opener); return; }
    const thumb = event.target.closest('[data-nx-gallery]');
    if (thumb) {
      $('nx-mall-dialog-photo').src = thumb.dataset.nxGallery;
      $('nx-mall-dialog-photo').parentElement.classList.remove('nx-mall-image-failed');
      dialog.querySelectorAll('[data-nx-gallery]').forEach((button) => button.setAttribute('aria-pressed', String(button === thumb)));
      return;
    }

  });
  // Preserve the parallax card; live offers use the product's saved primary photo.
  const templateShoes = [
    { className: 'green', image: 'parallax-shoes/green.png' },
    { className: 'blue', image: 'parallax-shoes/blue.png' },
    { className: 'red', image: 'parallax-shoes/red.png' }
  ];
  const offerHeading = ['عرض الأزياء', 'عرض الإلكترونيات', 'عرض العائلة'];
  const offerCards = data.offers.filter((offer) => offer.featured);
  $('nx-mall-offer-grid').innerHTML = offerCards.map((offer, index) => {
    const shoe = templateShoes[index % templateShoes.length];
    return `<div class="box ${shoe.className}" tabindex="0" aria-label="${escapeHtml(offer.title)} — خصم ${offer.percent}%">
      <h3 class="name" data-no-localization>${escapeHtml(data.isDemo ? (offerHeading[index] || offer.title) : offer.title)} · ${offer.percent}%</h3>
      <button class="buy" type="button" data-nx-open-store="${escapeHtml(offer.storeId)}" aria-haspopup="dialog" aria-label="عرض تفاصيل ${escapeHtml(offer.title)}">عرض التفاصيل</button>
      <div class="circle" aria-hidden="true"></div>
      <img class="product${data.isDemo ? '' : ' nx-offer-product-photo'}" src="${escapeHtml(data.isDemo ? shoe.image : offer.image)}" alt="${escapeHtml(offer.title)}" loading="lazy" decoding="async" />
    </div>`;
  }).join('');
  loadUrl();
  renderStores(false);

  // Short, one-off entrance transitions; no animation library or perpetual loop.
  if ('IntersectionObserver' in window && !reducedMotion.matches) {
    const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
      if (entry.isIntersecting) { entry.target.classList.remove('nx-mall-reveal-pending'); observer.unobserve(entry.target); }
    }), { threshold: .12 });
    document.querySelectorAll('.nx-mall-reveal').forEach((element) => { element.classList.add('nx-mall-reveal-pending'); observer.observe(element); });
  }
  // Keep navbar location in sync without mutating history during ordinary scroll.
  if ('IntersectionObserver' in window) {
    const sectionObserver = new IntersectionObserver((entries) => {
      const entry = entries.filter((item) => item.isIntersecting).sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
      if (!entry) return;
      nav.querySelectorAll('a').forEach((link) => {
        const active = link.getAttribute('href') === `#${entry.target.id}`;
        link.classList.toggle('is-active', active);
        if (active) link.setAttribute('aria-current', 'location'); else link.removeAttribute('aria-current');
      });
    }, { rootMargin: '-15% 0px -60% 0px', threshold: 0 });
    document.querySelectorAll('#overview, #stores, #offers, #visit').forEach((section) => sectionObserver.observe(section));
  }
})();
