/* Exact original VanillaTilt settings from user-provided Animated Parallax Card.
   CDN is identical to source. Local pointer-tilt fallback is used only if offline. */
(() => {
  'use strict';
  const cards = document.querySelectorAll('#nx-mall-offer-grid .box');
  if (!cards.length) return;
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  const stop = () => reduced.matches || document.documentElement.classList.contains('nx-mall-motion-paused');
  if (!stop() && window.VanillaTilt && typeof VanillaTilt.init === 'function') {
    VanillaTilt.init(cards, {
      max: 15,
      speed: 300,
      easing: 'cubic-bezier(.03,.98,.52,.99)',
      scale: 1.05,
    });
  } else if (!stop()) {
    cards.forEach(card => {
      // Offline-only fallback for sites without the original VanillaTilt CDN.
      let active = false;
      card.addEventListener('pointermove', event => {
        if (stop() || event.pointerType === 'touch') return;
        const rect = card.getBoundingClientRect();
        const x = (event.clientX - rect.left) / rect.width;
        const y = (event.clientY - rect.top) / rect.height;
        card.style.transform = `perspective(1000px) rotateX(${(0.5-y)*30}deg) rotateY(${(x-0.5)*30}deg) scale3d(1.05,1.05,1.05)`;
        card.style.transition = 'transform 300ms cubic-bezier(.03,.98,.52,.99)';
        active = true;
      });
      card.addEventListener('pointerleave', () => {
        if (active) card.style.transform = '';
        active = false;
      });
      card.addEventListener('blur', () => { card.style.transform = ''; });
    });
  }
  const button = document.getElementById('nx-mall-parallax-mode-switch');
  button?.addEventListener('click', () => {
    const grid = document.getElementById('nx-mall-offer-grid');
    const enabled = grid.classList.toggle('nx-parallax-light');
    button.classList.toggle('active', enabled);
    button.setAttribute('aria-pressed', String(enabled));
  });
})();
