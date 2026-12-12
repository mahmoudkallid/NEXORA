/* Short transform/opacity motion, no library, no permanent rendering loop. */
(() => {
  'use strict';
  const reduced=matchMedia('(prefers-reduced-motion: reduce)'),fine=matchMedia('(hover: hover) and (pointer: fine)');
  const seen=new WeakSet();let observer;
  function refresh(){
    if(reduced.matches)return;
    observer ||= new IntersectionObserver(entries=>entries.forEach(e=>{if(e.isIntersecting){e.target.classList.add('nxp-in-view');observer.unobserve(e.target);}}),{threshold:.08});
    document.querySelectorAll('.nxp-card,.nxp-reveal').forEach(e=>{if(seen.has(e))return;seen.add(e);e.classList.add('nxp-motion-ready');observer.observe(e);});
  }
  document.addEventListener('pointermove',e=>{
    if(reduced.matches||!fine.matches)return;
    const media=e.target.closest('.nxp-card-media'),button=e.target.closest('.nxp-magnetic');
    if(media){const r=media.getBoundingClientRect(),x=(e.clientX-r.left)/r.width-.5,y=(e.clientY-r.top)/r.height-.5;media.style.setProperty('--rx',`${-y*5}deg`);media.style.setProperty('--ry',`${x*6}deg`);}
    if(button){const r=button.getBoundingClientRect();button.style.transform=`translate(${(e.clientX-r.left-r.width/2)*.07}px,${(e.clientY-r.top-r.height/2)*.1}px)`;}
  });
  document.addEventListener('pointerout',e=>{const media=e.target.closest('.nxp-card-media');if(media&&!media.contains(e.relatedTarget)){media.style.setProperty('--rx','0deg');media.style.setProperty('--ry','0deg');}const b=e.target.closest('.nxp-magnetic');if(b&&!b.contains(e.relatedTarget))b.style.transform='';});
  const hero=document.querySelector('.nxp-hero-image');let scheduled=false;
  if(hero)window.addEventListener('scroll',()=>{if(scheduled||reduced.matches||!fine.matches)return;scheduled=true;requestAnimationFrame(()=>{const y=window.scrollY;if(y<1000)hero.style.setProperty("--nxp-hero-shift",`${Math.min(y*.11,52)}px`);scheduled=false;});},{passive:true});
  function fly(source){
    const target=document.querySelector('[data-open-cart]');if(!source||!target)return;
    target.classList.remove('nxp-cart-pop');void target.offsetWidth;target.classList.add('nxp-cart-pop');
    if(reduced.matches)return;
    const a=source.getBoundingClientRect(),b=target.getBoundingClientRect();
    const node=document.createElement('img');node.src=source.currentSrc||source.src;node.alt='';node.className='nxp-flying-product';node.style.left=`${a.left+a.width/2-36}px`;node.style.top=`${a.top+a.height/2-36}px`;
    // A native dialog is in the top layer; append there so confirmation stays visible.
    (source.closest('dialog')||document.body).appendChild(node);
    const anim=node.animate([{transform:'translate(0,0) scale(1) rotate(-8deg)',opacity:.95},{transform:`translate(${b.left+b.width/2-a.left-a.width/2}px,${b.top+b.height/2-a.top-a.height/2}px) scale(.18) rotate(10deg)`,opacity:0}],{duration:720,easing:'cubic-bezier(.4,0,.2,1)'});anim.finished.then(()=>node.remove()).catch(()=>node.remove());
  }
  reduced.addEventListener('change',()=>{if(reduced.matches){observer?.disconnect();document.querySelectorAll('.nxp-motion-ready').forEach(e=>e.classList.add('nxp-in-view'));document.querySelectorAll('.nxp-card-media,.nxp-magnetic,.nxp-hero-image').forEach(e=>e.removeAttribute('style'));document.getAnimations().forEach(a=>a.finish());}else refresh();});
  window.NexoraMotion={refresh,fly};refresh();
  window.addEventListener('pageshow',()=>document.body.classList.remove('nxp-leaving'));
  document.addEventListener('click',e=>{const a=e.target.closest('a');if(!a||e.defaultPrevented||e.button||e.ctrlKey||e.metaKey||e.shiftKey||e.altKey||a.target||a.hasAttribute('download')||reduced.matches)return;const url=new URL(a.href,location.href);if(url.origin!==location.origin||url.pathname===location.pathname)return;if(!/\/(store|product)\.html$/.test(url.pathname))return;e.preventDefault();document.body.classList.add('nxp-leaving');setTimeout(()=>{location.href=url.href;},180);});
})();
