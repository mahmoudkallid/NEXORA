/* Small independent enhancements for the user-marked mall elements only. */
(() => {
  'use strict';
  const page = document.querySelector('.nx-mall-edition');
  if (!page) return;
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
  const motionEnabled = () => !reduce.matches && !document.documentElement.classList.contains('nx-mall-motion-paused');

  // Reuse the existing category card and real image; the product cutout is purely decorative.
  const categories = page.querySelector('#nx-mall-categories');
  categories?.querySelectorAll('.nx-mall-category').forEach((button) => {
    const cover = button.querySelector('.nx-mall-category-image img');
    if (!cover) return;
    const pop = document.createElement('img');
    pop.className = 'nx-mall-category-pop';
    pop.src = cover.getAttribute('src').replace(/\.jpe?g(?=$|[?#])/i, '-foreground.png');
    pop.alt = '';
    pop.setAttribute('aria-hidden', 'true');
    pop.loading = 'lazy';
    pop.decoding = 'async';
    pop.addEventListener('error', () => pop.remove(), { once: true });
    cover.parentElement.insertAdjacentElement('afterend', pop);
  });

  // Like the homepage, the selected navigation indicator travels from section to section.
  const nav = page.querySelector('#nx-mall-nav');
  const links = nav ? [...nav.querySelectorAll('.nx-mall-nav-link')] : [];
  if (nav && links.length) {
    const marker = document.createElement('span');
    marker.className = 'nx-mall-nav-indicator';
    marker.setAttribute('aria-hidden', 'true');
    nav.appendChild(marker);
    let active = null;
    let frame = 0;
    const updateIndicator = () => {
      frame = 0;
      if (getComputedStyle(nav).display === 'none') return;
      const selected = nav.querySelector('.nx-mall-nav-link.is-active') || links[0];
      if (!selected) return;
      const box = selected.getBoundingClientRect();
      const navBox = nav.getBoundingClientRect();
      marker.style.width = `${Math.max(18, box.width * .77)}px`;
      marker.style.setProperty('--nx-nav-x', `${box.left - navBox.left + (box.width * .115)}px`);
      active = selected;
    };
    const schedule = () => { if (!frame) frame = requestAnimationFrame(updateIndicator); };
    const updateObserver = new MutationObserver(schedule);
    links.forEach(link => updateObserver.observe(link, { attributes: true, attributeFilter: ['class'] }));
    links.forEach(link => link.addEventListener('click', () => {
      // Immediate indicator movement; the existing section observer retains scroll authority.
      if (active !== link) {
        links.forEach(a => a.classList.toggle('is-active', a === link));
        schedule();
      }
      if (!motionEnabled()) return;
      const section = document.querySelector(link.getAttribute('href'));
      const heading = section?.querySelector('h1, h2');
      if (!heading || !heading.animate) return;
      // Animate when the destination enters the viewport, not while scrolling past it.
      const playHeading = () => {
        if (!motionEnabled() || document.hidden) return;
        heading.animate([
          { opacity: .72, transform: 'translateY(16px)', filter: 'blur(2px)' },
          { opacity: 1, transform: 'translateY(0)', filter: 'blur(0)' }
        ], { duration: 690, easing: 'cubic-bezier(.2,.85,.25,1)' });
      };
      if ('IntersectionObserver' in window) {
        const arrival = new IntersectionObserver((entries) => {
          if (!entries.some(entry => entry.isIntersecting)) return;
          arrival.disconnect();
          playHeading();
        }, { threshold: 0, rootMargin: '-17% 0px -17% 0px' });
        arrival.observe(heading);
      } else setTimeout(playHeading, 420);
    }));
    window.addEventListener('resize', schedule, { passive: true });
    document.fonts?.ready?.then(schedule);
    requestAnimationFrame(schedule);
  }

  // Count once from zero to the real directory totals, on first visibility.
  const stats = [...page.querySelectorAll('.nx-mall-stat strong')].map(el => ({
    el, target: Math.max(0, Number.parseInt(el.textContent.trim(), 10) || 0)
  }));
  if (stats.length) {
    const pad = number => String(number).padStart(2, '0');
    let played = false;
    let raf = 0;
    function finish() {
      cancelAnimationFrame(raf);
      stats.forEach(({el,target}) => { el.textContent = pad(target); });
    }
    const start = () => {
      if (played) return;
      played = true;
      if (!motionEnabled()) { finish(); return; }
      const startTime = performance.now();
      function tick(time) {
        if (!motionEnabled() || document.hidden) { finish(); return; }
        const progress = Math.min(1, (time - startTime) / 1450);
        const eased = 1 - Math.pow(1 - progress, 3);
        stats.forEach(({el,target}) => { el.textContent = pad(Math.min(target,Math.floor(target * eased))); });
        if (progress < 1) raf = requestAnimationFrame(tick);
        else finish();
      }
      raf = requestAnimationFrame(tick);
    };
    if (motionEnabled() && 'IntersectionObserver' in window) {
      // Avoid a flash of the final value before the counters enter the viewport.
      stats.forEach(({el}) => { el.textContent = '00'; });
      const observer = new IntersectionObserver((entries) => {
        if (entries.some(entry => entry.isIntersecting)) { observer.disconnect(); start(); }
      }, { threshold: .35 });
      observer.observe(page.querySelector('.nx-mall-statistics'));
      page.querySelector('#nx-mall-motion-toggle')?.addEventListener('click', () => {
        if (!played && !motionEnabled()) { played = true; observer.disconnect(); finish(); }
      });
    } else start();
    window.addEventListener('pagehide', finish, { once: true });
  }
})();
