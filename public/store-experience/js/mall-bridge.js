/* Additive navigation adapter. No mall/card/offer/map source is rewritten.
   This file is loaded only by mall/index.html. */
(() => {
  'use strict';
  const data=window.NexoraMallData;if(!data)return;
  const body=document.getElementById('nx-mall-dialog-body');
  function attachStoreLink(){
    const title=document.getElementById('nx-mall-dialog-title');
    const store=data.stores.find(s=>body.dataset.storeId?s.id===body.dataset.storeId:s.name===title?.textContent.trim());
    if(!store||body.querySelector('[data-nxp-store-link]'))return;
    const link=document.createElement('a');link.href=`store.html?id=${encodeURIComponent(store.id)}`;
    link.className='nx-mall-button nx-mall-button-primary';link.dataset.nxpStoreLink=store.id;
    link.textContent='ادخل المتجر واستكشف المنتجات ←';
    link.style.marginBlock='18px';link.style.display='inline-flex';
    const heading=body.querySelector('.nx-mall-dialog-subtitle');
    if(heading)heading.before(link);else body.append(link);
  }
  if(body)new MutationObserver(attachStoreLink).observe(body,{childList:true,subtree:true});
  attachStoreLink();
})();
