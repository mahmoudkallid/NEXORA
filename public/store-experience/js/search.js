(() => {
 'use strict';
 const U=window.NexoraUI,C=window.NexoraCatalog;U.shell(null);
 const grid=document.getElementById('nxp-search-products');
 grid.innerHTML=grid.dataset.ids.split(',').map(id=>C.getProduct(id)).filter(Boolean).map(U.card).join('');
 document.title=document.body.dataset.offersOnly==='true'?'العروض الحالية في NEXORA':'البحث في NEXORA';
 window.NexoraMotion?.refresh();
})();
