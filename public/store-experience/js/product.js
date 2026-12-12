(() => {
  'use strict';
  const C=window.NexoraCatalog,U=window.NexoraUI;
  const id=new URLSearchParams(location.search).get('id'),p=C.getProduct(id),store=p?C.getStore(p.storeId):null;
  U.shell(store);if(!p||!store){U.missing('product');return;}
  document.documentElement.dataset.contentTitle='true';
  document.title=`${p.name} — ${store.name} | NEXORA`;
  const related=C.forStore(store.id).filter(item=>item.id!==p.id).sort((a,b)=>Number(b.category===p.category)-Number(a.category===p.category)).slice(0,4);
  document.getElementById('nxp-main').innerHTML=`<div class="nxp-wrap nxp-breadcrumb" aria-label="مسار التصفح"><a href="../index.html">الرئيسية</a><span>/</span><a href="${U.esc(store.mallUrl||'index.html')}">${U.esc(store.mallName||'مول الحمرا')}</a><span>/</span><a href="${U.storeUrl(store.id)}" data-no-localization>${U.esc(store.name)}</a><span>/</span><span aria-current="page" data-no-localization>${U.esc(p.name)}</span></div><div class="nxp-wrap nxp-product-container">${U.view(p)}</div><section class="nxp-wrap nxp-related"><div class="nxp-section-heading"><div><span class="nxp-eyebrow" dir="ltr">COMPLETE YOUR EDIT</span><h2>تليق <em>باختيارك.</em></h2></div><a class="nxp-text-link" href="${U.storeUrl(store.id)}#collection">كل تشكيلة المتجر ${U.icon('arrow')}</a></div><div class="nxp-product-grid nxp-related-grid">${related.map(U.card).join('')}</div></section>`;
  U.bindView(document.querySelector('.nxp-product-container'),p);
})();
