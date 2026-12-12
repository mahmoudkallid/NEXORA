/* NEXORA — optional motion layer. No framework, network calls or legacy hooks. */
(() => {
  'use strict';
  const page = document.querySelector('.nx-mall-edition');
  if (!page) return;
  const root = document.documentElement;
  const $ = (selector) => page.querySelector(selector);
  const all = (selector) => Array.from(page.querySelectorAll(selector));
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
  const fine = window.matchMedia('(hover: hover) and (pointer: fine)');
  const toggle = $('#nx-mall-motion-toggle');
  const label = $('#nx-mall-motion-label');
  const grid = $('#nx-mall-store-grid');
  const overview = $('#overview');
  const running = new Set();
  const revealed = new WeakSet();
  const ease = 'cubic-bezier(.18,.75,.24,1)';
  let pausedByUser = false;
  let active = false;
  let introPlayed = false;
  let heroVisible = false;
  let pointerFrame = 0;
  let pointer = null;
  let pointerTarget = null;
  let magnetTarget = null;
  let scrollFrame = 0;
  let gridFrame = 0;
  let previousCards = new Map();
  try { pausedByUser = localStorage.getItem('nxMallMotionV1') === 'paused'; } catch (_) { /* Private/file browsing can deny storage. */ }

  // Elements are readable before enhancement, after cancellation and without JS.
  function animate(element, keyframes, options = {}) {
    if (!element || !active || document.hidden || typeof element.animate !== 'function') return null;
    const animation = element.animate(keyframes, { duration: 760, easing: ease, fill: 'backwards', ...options });
    running.add(animation);
    const cleanup = () => running.delete(animation);
    animation.addEventListener('finish', cleanup, { once: true });
    animation.addEventListener('cancel', cleanup, { once: true });
    return animation;
  }
  function appear(element, delay = 0, distance = 28) {
    if (!element || revealed.has(element)) return;
    revealed.add(element);
    element.classList.remove('nx-mall-reveal-pending');
    animate(element, [
      { opacity: 0, transform: `translateY(${distance}px) scale(.985)` },
      { opacity: 1, transform: 'translateY(0) scale(1)' }
    ], { delay, duration: 850 });
  }
  function playIntro() {
    if (introPlayed || !active || !heroVisible) return;
    introPlayed = true;
    all('.nx-mall-hero-copy > .nx-mall-eyebrow, .nx-mall-location, .nx-mall-title-line, .nx-mall-intro, .nx-mall-hero-actions, .nx-mall-hero-note')
      .forEach((element, index) => appear(element, index * 75 + 40, index < 4 ? 32 : 20));
    animate($('.nx-mall-hero-frame'), [
      { opacity: .15, transform: 'translateY(36px) scale(.92)', clipPath: 'inset(9% 9% 5% 9% round 190px 190px 19px 19px)' },
      { opacity: 1, transform: 'translateY(0) scale(1)', clipPath: 'inset(0% 0% 0% 0% round 190px 190px 19px 19px)' }
    ], { duration: 1350, delay: 90 });
    all('.nx-mall-portal-lines path').forEach((path, index) => animate(path,
      [{ strokeDashoffset: 1800, opacity: 0 }, { strokeDashoffset: 0, opacity: 1 }],
      { duration: 1800, delay: 400 + index * 120 }));
    animate($('.nx-mall-scene-sweep'), [{ transform: 'translateX(140%)' }, { transform: 'translateX(-140%)' }], { duration: 2100, delay: 650, easing: 'ease-in-out' });
    animate($('.nx-mall-hero-seal'), [
      { opacity: 0, transform: 'translateZ(50px) translateY(-24px) rotate(-40deg) scale(.7)' },
      { opacity: 1, transform: 'translateZ(50px) translateY(0) rotate(-12deg) scale(1)' }
    ], { delay: 520, duration: 1100 });
    animate($('.nx-mall-scene-ticket'), [
      { opacity: 0, transform: 'translateZ(58px) translateX(-35px) rotate(-22deg)' },
      { opacity: 1, transform: 'translateZ(58px) translateX(0) rotate(-9deg)' }
    ], { duration: 1000, delay: 780 });
  }

  // Visibility drives CSS loops and the one canvas RAF, never an idle page loop.
  const regions = all('#overview, .nx-mall-marquee, #offers');
  const revealSelector = '.nx-mall-category, .nx-mall-store-card, .nx-mall-offer-card, .nx-mall-reveal, .nx-mall-stat strong';
  let revealObserver = null;
  if ('IntersectionObserver' in window) {
    const regionObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        entry.target.classList.toggle('nx-mall-in-view', entry.isIntersecting);
        if (entry.target === overview) {
          heroVisible = entry.isIntersecting;
          playIntro();
          syncAtmosphere();
        }
      });
    }, { threshold: 0 });
    regions.forEach((element) => regionObserver.observe(element));
    revealObserver = new IntersectionObserver((entries, observer) => {
      let index = 0;
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        appear(entry.target, Math.min(index++ * 65, 195));
        observer.unobserve(entry.target);
      });
    }, { threshold: .09, rootMargin: '0px 0px -18px' });
    all(revealSelector).forEach((element) => revealObserver.observe(element));
  } else {
    heroVisible = true;
    regions.forEach((element) => element.classList.add('nx-mall-in-view'));
  }

  function captureCards(event) {
    if (!active || !grid) return;
    const target = event.target instanceof Element ? event.target : null;
    if (event.type !== 'popstate' && !target?.closest('#nx-mall-filters, #nx-mall-categories, #nx-mall-all-offers, #nx-mall-empty-reset')) return;
    previousCards = new Map(Array.from(grid.children, (card) => [card.dataset.nxStoreCard, card.getBoundingClientRect()]));
  }
  ['input', 'change', 'reset', 'click'].forEach((type) => document.addEventListener(type, captureCards, true));
  window.addEventListener('popstate', captureCards, true);
  if (grid && 'MutationObserver' in window) {
    new MutationObserver(() => {
      cancelAnimationFrame(gridFrame);
      running.forEach((animation) => { if (animation.effect?.target?.isConnected === false) animation.cancel(); });
      gridFrame = requestAnimationFrame(() => {
        gridFrame = 0;
        Array.from(grid.children).forEach((card, index) => {
          const rect = card.getBoundingClientRect();
          if (rect.top > innerHeight || rect.bottom < 0) {
            revealObserver?.observe(card);
            return;
          }
          revealed.add(card);
          const old = previousCards.get(card.dataset.nxStoreCard);
          const dx = old ? Math.max(-120, Math.min(120, old.left - rect.left)) : 0;
          const dy = old ? Math.max(-70, Math.min(70, old.top - rect.top)) : 26;
          animate(card, [
            { opacity: old ? .72 : 0, transform: `translate(${dx}px,${dy}px) scale(${old ? .985 : .96})` },
            { opacity: 1, transform: 'translate(0,0) scale(1)' }
          ], { duration: 600, delay: Math.min(index * 38, 152) });
        });
        animate($('#nx-mall-results'), [{ opacity: .45, transform: 'translateY(5px)' }, { opacity: 1, transform: 'translateY(0)' }], { duration: 300 });
        previousCards.clear();
      });
    }).observe(grid, { childList: true });
  }

  // A small, bounded perspective response follows mouse/pen only, never touch.
  const tiltSelector = '.nx-mall-hero-visual, .nx-mall-store-card, .nx-mall-category, .nx-mall-offer-card';
  function clearPointer() {
    cancelAnimationFrame(pointerFrame);
    pointerFrame = 0;
    if (pointerTarget) {
      ['--nx-tilt-x', '--nx-tilt-y', '--nx-image-x', '--nx-image-y', '--nx-glow-x', '--nx-glow-y'].forEach((key) => pointerTarget.style.removeProperty(key));
      pointerTarget = null;
    }
    if (magnetTarget) {
      magnetTarget.style.removeProperty('--nx-magnet-x');
      magnetTarget.style.removeProperty('--nx-magnet-y');
      magnetTarget = null;
    }
    pointer = null;
  }
  page.addEventListener('pointermove', (event) => {
    if (!active || !fine.matches || event.pointerType === 'touch') return;
    const target = event.target.closest(tiltSelector);
    const button = event.target.closest('.nx-mall-button');
    if (target !== pointerTarget || button !== magnetTarget) clearPointer();
    pointerTarget = target;
    magnetTarget = button;
    if (!target && !button) return;
    pointer = { x: event.clientX, y: event.clientY };
    if (pointerFrame) return;
    pointerFrame = requestAnimationFrame(() => {
      pointerFrame = 0;
      if (!active || !pointer) return;
      if (pointerTarget?.isConnected) {
        const rect = pointerTarget.getBoundingClientRect();
        const x = Math.max(0, Math.min(1, (pointer.x - rect.left) / rect.width));
        const y = Math.max(0, Math.min(1, (pointer.y - rect.top) / rect.height));
        const strength = pointerTarget.classList.contains('nx-mall-hero-visual') ? 6 : 4;
        pointerTarget.style.setProperty('--nx-tilt-x', `${((.5 - y) * strength).toFixed(2)}deg`);
        pointerTarget.style.setProperty('--nx-tilt-y', `${((x - .5) * strength).toFixed(2)}deg`);
        pointerTarget.style.setProperty('--nx-glow-x', `${(x * 100).toFixed(1)}%`);
        pointerTarget.style.setProperty('--nx-glow-y', `${(y * 100).toFixed(1)}%`);
        pointerTarget.style.setProperty('--nx-image-x', `${((x - .5) * 9).toFixed(2)}px`);
        pointerTarget.style.setProperty('--nx-image-y', `${((y - .5) * 9).toFixed(2)}px`);
      }
      if (magnetTarget?.isConnected) {
        const rect = magnetTarget.getBoundingClientRect();
        magnetTarget.style.setProperty('--nx-magnet-x', `${Math.max(-4, Math.min(4, (pointer.x - rect.left - rect.width / 2) * .045)).toFixed(2)}px`);
        magnetTarget.style.setProperty('--nx-magnet-y', `${Math.max(-3, Math.min(3, (pointer.y - rect.top - rect.height / 2) * .08)).toFixed(2)}px`);
      }
    });
  }, { passive: true });
  page.addEventListener('pointerleave', clearPointer, { passive: true });
  window.addEventListener('blur', clearPointer);
  fine.addEventListener('change', clearPointer);

  // Brief gold ripples stay inside a clicked control and never obscure text.
  document.addEventListener('click', (event) => {
    if (!active) return;
    const button = event.target.closest('.nx-mall-button, .nx-mall-category');
    if (button && !button.disabled) {
      const rect = button.getBoundingClientRect();
      const x = event.detail ? event.clientX - rect.left : rect.width / 2;
      const y = event.detail ? event.clientY - rect.top : rect.height / 2;
      const wave = document.createElement('span');
      wave.className = 'nx-mall-click-wave';
      wave.setAttribute('aria-hidden', 'true');
      const size = Math.max(rect.width, rect.height) * 1.8;
      Object.assign(wave.style, { width: `${size}px`, height: `${size}px`, left: `${x}px`, top: `${y}px` });
      button.append(wave);
      const motion = animate(wave, [
        { opacity: .5, transform: 'translate(-50%,-50%) scale(0)' },
        { opacity: 0, transform: 'translate(-50%,-50%) scale(1)' }
      ], { duration: 650, easing: 'ease-out' });
      if (motion) {
        motion.addEventListener('finish', () => wave.remove(), { once: true });
        motion.addEventListener('cancel', () => wave.remove(), { once: true });
      } else wave.remove();
    }
    if (event.target.closest('[data-nx-gallery]')) animate($('#nx-mall-dialog-photo'), [{ opacity: .35, transform: 'scale(1.025)' }, { opacity: 1, transform: 'scale(1)' }], { duration: 450 });
  });

  // Light atmospheric dust is drawn with Canvas 2D; the original map stays intact.
  const canvas = $('#nx-mall-atmosphere');
  const context = canvas?.getContext('2d', { alpha: true });
  let canvasWidth = 0;
  let canvasHeight = 0;
  let particles = [];
  let canvasFrame = 0;
  let lastCanvasTime = 0;
  let sceneTime = 0;
  function sizeAtmosphere() {
    if (!canvas || !context) return;
    const rect = canvas.getBoundingClientRect();
    if (!rect.width || !rect.height) return;
    canvasWidth = rect.width;
    canvasHeight = rect.height;
    const ratio = Math.min(window.devicePixelRatio || 1, 1.5);
    canvas.width = Math.round(canvasWidth * ratio);
    canvas.height = Math.round(canvasHeight * ratio);
    context.setTransform(ratio, 0, 0, ratio, 0, 0);
    const count = innerWidth < 701 ? 20 : 38;
    particles = Array.from({ length: count }, (_, index) => ({
      x: ((index * .61803398875) % 1) * canvasWidth,
      y: ((index * .38196601125 + .13) % 1) * canvasHeight,
      size: .65 + (index % 5) * .24,
      speed: 6 + (index % 7) * 1.5,
      phase: index * 1.7
    }));
  }
  function drawAtmosphere(time) {
    canvasFrame = 0;
    if (!active || !heroVisible || document.hidden || !context) return;
    const elapsed = time - lastCanvasTime;
    if (elapsed >= 1000 / 30) {
      sceneTime += Math.min(elapsed, 65) / 1000;
      lastCanvasTime = time;
      context.clearRect(0, 0, canvasWidth, canvasHeight);
      const light = context.createRadialGradient(canvasWidth * .73, canvasHeight * .2, 0, canvasWidth * .73, canvasHeight * .2, canvasWidth * .65);
      light.addColorStop(0, 'rgba(255,220,152,.085)');
      light.addColorStop(1, 'rgba(255,220,152,0)');
      context.fillStyle = light;
      context.fillRect(0, 0, canvasWidth, canvasHeight);
      particles.forEach((particle, index) => {
        const x = particle.x + Math.sin(sceneTime * .25 + particle.phase) * 12;
        const y = ((particle.y - sceneTime * particle.speed) % (canvasHeight + 20) + canvasHeight + 20) % (canvasHeight + 20) - 10;
        const alpha = .24 + (Math.sin(sceneTime * .6 + particle.phase) + 1) * .22;
        context.fillStyle = `rgba(255,231,179,${alpha.toFixed(2)})`;
        context.beginPath();
        context.arc(x, y, particle.size, 0, Math.PI * 2);
        context.fill();
        if (index % 9 === 0) {
          context.strokeStyle = `rgba(255,239,203,${(alpha * .55).toFixed(2)})`;
          context.lineWidth = .65;
          context.beginPath();
          context.moveTo(x - 4, y); context.lineTo(x + 4, y);
          context.moveTo(x, y - 4); context.lineTo(x, y + 4);
          context.stroke();
        }
      });
    }
    canvasFrame = requestAnimationFrame(drawAtmosphere);
  }
  function syncAtmosphere() {
    if (!context) return;
    if (!active || !heroVisible || document.hidden) {
      cancelAnimationFrame(canvasFrame);
      canvasFrame = 0;
      return;
    }
    if (!canvasWidth || !canvasHeight) sizeAtmosphere();
    if (!canvasFrame && canvasWidth && canvasHeight) {
      lastCanvasTime = performance.now();
      canvasFrame = requestAnimationFrame(drawAtmosphere);
    }
  }
  if (canvas && context) {
    if ('ResizeObserver' in window) new ResizeObserver(() => { sizeAtmosphere(); syncAtmosphere(); }).observe(canvas.parentElement);
    else window.addEventListener('resize', sizeAtmosphere, { passive: true });
  }

  function updateScroll() {
    scrollFrame = 0;
    const height = root.scrollHeight - root.clientHeight;
    const progress = height > 0 ? Math.max(0, Math.min(1, window.scrollY / height)) : 0;
    $('#nx-mall-scroll-progress')?.style.setProperty('--nx-scroll', progress.toFixed(4));
    page.classList.toggle('nx-mall-is-scrolled', window.scrollY > 24);
  }
  function queueScroll() { if (!scrollFrame) scrollFrame = requestAnimationFrame(updateScroll); }
  window.addEventListener('scroll', queueScroll, { passive: true });
  window.addEventListener('resize', queueScroll, { passive: true });
  if ('ResizeObserver' in window) new ResizeObserver(queueScroll).observe(page);

  function setMotion() {
    active = !pausedByUser && !reduce.matches;
    page.classList.toggle('nx-mall-motion-active', active);
    root.classList.toggle('nx-mall-motion-paused', !active);
    if (toggle) {
      toggle.hidden = false;
      toggle.disabled = reduce.matches;
      toggle.setAttribute('aria-pressed', String(!active));
      toggle.setAttribute('aria-label', active ? 'إيقاف مؤثرات الصفحة' : (reduce.matches ? 'مؤثرات الصفحة موقوفة وفق إعداد تقليل الحركة' : 'تشغيل مؤثرات الصفحة'));
      toggle.title = reduce.matches ? 'الحركة مهدأة وفق إعداد الجهاز' : (active ? 'تهدئة حركة الصفحة' : 'تشغيل مؤثرات الصفحة');
    }
    if (label) label.textContent = active ? 'مفعّلة' : 'هادئة';
    if (!active) {
      Array.from(running).forEach((animation) => animation.cancel());
      all('.nx-mall-click-wave, .nx-mall-click-spark').forEach((element) => element.remove());
      all('.nx-mall-reveal-pending').forEach((element) => element.classList.remove('nx-mall-reveal-pending'));
      clearPointer();
    }
    syncAtmosphere();
    playIntro();
  }
  toggle?.addEventListener('click', () => {
    pausedByUser = !pausedByUser;
    try { localStorage.setItem('nxMallMotionV1', pausedByUser ? 'paused' : 'active'); } catch (_) { /* Preference works for this visit without storage. */ }
    setMotion();
  });
  reduce.addEventListener('change', setMotion);
  document.addEventListener('visibilitychange', () => {
    page.classList.toggle('nx-mall-motion-hidden', document.hidden);
    running.forEach((animation) => { if (document.hidden) animation.pause(); else if (active) animation.play(); });
    if (document.hidden) clearPointer();
    syncAtmosphere();
  });
  window.addEventListener('pagehide', () => {
    cancelAnimationFrame(canvasFrame);
    cancelAnimationFrame(scrollFrame);
    cancelAnimationFrame(gridFrame);
    canvasFrame = scrollFrame = gridFrame = 0;
    clearPointer();
    Array.from(running).forEach((animation) => animation.cancel());
  });
  window.addEventListener('pageshow', () => { syncAtmosphere(); queueScroll(); });
  updateScroll();
  setMotion();
})();
