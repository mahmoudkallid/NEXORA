/* NEXORA / Phase 3 — signature moments and polish.
   Additive only: no changes to catalog, filters, cart schema or legacy site.
*/
(() => {
  'use strict';
  const page = document.body;
  if (!page?.classList.contains('nxp-page')) return;
  const C = window.NexoraCatalog;
  const U = window.NexoraUI;
  const S = window.NexoraState;
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const fine = matchMedia('(hover: hover) and (pointer: fine)');
  const esc = U.esc;
  const viewport = () => Math.max(1, document.documentElement.scrollHeight - innerHeight);
  let frame = 0;
  function progress() {
    if (frame) return;
    frame = requestAnimationFrame(() => {
      page.style.setProperty('--nxp-scroll-progress', String(Math.max(0, Math.min(1, scrollY / viewport()))));
      frame = 0;
    });
  }
  window.addEventListener('scroll', progress, { passive:true });
  window.addEventListener('resize', progress, { passive:true });
  progress();

  if (page.classList.contains('nxp-store-page')) {
    const params = new URLSearchParams(location.search);
    const store = C?.getStore(params.get('id') || 'royal-fashion');
    const products = store ? C.forStore(store.id) : [];
    const first = products.find(p => p.stock > 0) || products[0];
    const service = document.querySelector('.nxp-service-strip');
    if (store && first && service) {
      // Use a complete photographic frame for JPEG assets rather than a damaged
      // transparent cutout: the content must remain visible at every viewport.
      const fullPhoto = first.isDemo === false || /\.jpe?g(?:[?#]|$)/i.test(first.image);
      const signature = document.createElement('section');
      signature.className = 'nxp-signature nxp-wrap nxp-reveal';
      signature.id = 'nxp-signature';
      signature.setAttribute('aria-labelledby','nxp-signature-title');
      signature.innerHTML = `
        <div class="nxp-signature-copy">
          <small>✦ NEXORA / SIGNATURE SELECTION</small>
          <h2 id="nxp-signature-title">قطعة لافتة،<br><em>وتفاصيل تحكي.</em></h2>
          <p>من اختيارات ${esc(store.name)}: ${esc(first.name)}. اكتشف الصورة والوصف والتفاصيل، واختر ما يناسبك من تشكيلة المتجر.</p>
          <a href="${U.productUrl(first.id)}" class="nxp-button nxp-signature-cta nxp-magnetic">اكتشف هذه القطعة ${U.icon('arrow')}</a>
        </div>
        <div class="nxp-signature-art" aria-hidden="true">
          <div class="nxp-signature-halo"></div>
          <img class="${fullPhoto ? 'nxp-signature-photo' : ''}" src="${esc(first.image)}" alt="" loading="lazy" decoding="async" width="500" height="500">
          <span class="nxp-signature-number">N° 0${store.featured || 1}</span>
        </div>
        <div class="nxp-mouse-glow" aria-hidden="true"></div>`;
      service.insertAdjacentElement('afterend', signature);
      window.NexoraMotion?.refresh();
      let pointerFrame = 0;
      signature.addEventListener('pointermove',e=>{
        if (reduced.matches || !fine.matches || pointerFrame) return;
        pointerFrame=requestAnimationFrame(()=>{
          const r=signature.getBoundingClientRect();
          signature.style.setProperty('--nxp-mx',`${((e.clientX-r.left)/r.width)*100}%`);
          signature.style.setProperty('--nxp-my',`${((e.clientY-r.top)/r.height)*100}%`);
          const img=signature.querySelector('.nxp-signature-art img');
          if(img){img.style.transform=`translate(${((e.clientX-r.left)/r.width-.5)*18}px,${((e.clientY-r.top)/r.height-.5)*14}px) rotate(${((e.clientX-r.left)/r.width-.5)*8-7}deg) scale(1.045)`;img.style.animationPlayState='paused';}
          pointerFrame=0;
        });
      },{passive:true});
      signature.addEventListener('pointerleave',()=>{
        const img=signature.querySelector('.nxp-signature-art img');
        if(img){img.style.transform='';img.style.animationPlayState='running';}
      });
    }
  }
  if (page.classList.contains('nxp-product-page')) {
    const params=new URLSearchParams(location.search);
    const product=C?.getProduct(params.get('id'));
    const container=document.querySelector('.nxp-product-container');
    if(product && container){
      const strip=document.createElement('div');
      strip.className='nxp-product-intro';
      strip.innerHTML=`<div><span class="nxp-eyebrow">NEXORA / PRODUCT EXPERIENCE</span><b>كل تفصيلة بتفرق.</b></div><span>شاهد الصور، اختَر المواصفات، وأضف القطعة إلى سلة تجريبية.</span>`;
      container.insertBefore(strip,container.firstChild);
    }
  }
  // Make interactive visual updates explicit, including product gallery changes.
  const galleryImage = document.querySelector('.nxp-product-page .nxp-main-image');
  if (galleryImage && 'MutationObserver' in window) {
    const stage=galleryImage.closest('.nxp-gallery-stage');
    const observer=new MutationObserver(records=>{
      if(!records.some(r=>r.attributeName==='src') || reduced.matches)return;
      stage?.classList.remove('nxp-image-changing');
      void stage?.offsetWidth;
      stage?.classList.add('nxp-image-changing');
    });
    observer.observe(galleryImage,{attributes:true,attributeFilter:['src']});
  }
  // A small burst at the cart icon on an actual successful add; never fakes state.
  let oldCount=S?.count?.() || 0;
  window.addEventListener('nx:state',()=>{
    const next=S?.count?.() || 0;
    if(next>oldCount && !reduced.matches){
      const btn=document.querySelector('[data-open-cart]');
      if(btn){
        btn.animate([{transform:'scale(1)'},{transform:'scale(1.18)'},{transform:'scale(1)'}],{duration:470,easing:'cubic-bezier(.22,1,.36,1)'});
        const r=btn.getBoundingClientRect();
        for(let i=0;i<8;i++){
          const dot=document.createElement('span');
          dot.setAttribute('aria-hidden','true');
          Object.assign(dot.style,{
            position:'fixed',top:`${r.top+r.height/2}px`,left:`${r.left+r.width/2}px`,
            width:'5px',height:'5px',borderRadius:'50%',background:i%2?'#d1a45b':'#b21c2b',
            zIndex:'1100',pointerEvents:'none'
          });
          document.body.appendChild(dot);
          const a=i*Math.PI/4;
          dot.animate([{transform:'translate(0,0) scale(1)',opacity:1},{transform:`translate(${Math.cos(a)*43}px,${Math.sin(a)*43}px) scale(.25)`,opacity:0}],{duration:630,easing:'cubic-bezier(.2,.7,.2,1)'}).finished.finally(()=>dot.remove());
        }
      }
    }
    oldCount=next;
  });
  // Direct-entry accessibility: reduced motion never leaves an element invisible.
  if(reduced.matches){
    document.querySelectorAll('.nxp-motion-ready').forEach(el=>el.classList.add('nxp-in-view'));
  }
})();
