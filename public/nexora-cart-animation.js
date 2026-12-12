/* NEXORA compact cart animation: shirt rises, drops into the cart, then shows a gold tick. */
(() => {
  const buttons = document.querySelectorAll('.nexora-add-to-cart.cart-button');
  if (!buttons.length) return;
  if (!window.gsap) {
    console.error('NEXORA cart: GSAP did not load.');
    return;
  }
  if (window.MorphSVGPlugin) gsap.registerPlugin(MorphSVGPlugin);

  buttons.forEach((button) => {
    const shirt = button.querySelector('.shirt');
    const shirtPaths = button.querySelectorAll('.shirt svg > path');
    const cart = button.querySelector('.cart');
    const tick = button.querySelector('.cart .tick');
    const morph = button.querySelector('.morph path');
    if (!shirt || !cart || !tick) return;

    button.addEventListener('pointerdown', () => {
      if (button.classList.contains('active')) return;
      gsap.to(button, { '--background-scale': .94, duration: .12 });
    });

    button.addEventListener('click', (event) => {
      // Keep the existing NEXORA cart click handler (toast / cart panel) working.
      if (button.classList.contains('active')) return;
      button.classList.add('active');

      gsap.killTweensOf([button, shirt, cart, tick, morph, ...shirtPaths]);
      gsap.set(button, { '--background-scale': .94 });
      gsap.set(shirt, { y: 0, scale: 0, transformOrigin: '50% 100%' });
      gsap.set(cart, { x: 0, y: 0, rotation: 0, scale: .82 });
      gsap.set(tick, { strokeDasharray: 10, strokeDashoffset: 10 });

      const tl = gsap.timeline({
        defaults: { overwrite: 'auto' },
        onComplete: () => {
          button.classList.remove('active');
          gsap.set(button, { '--background-scale': 1 });
          gsap.set(shirt, { y: 0, scale: 0 });
          gsap.set(cart, { x: 0, y: 0, rotation: 0, scale: .82 });
        }
      });

      tl.to(button, { '--background-scale': 1, duration: .55, ease: 'elastic.out(1, .55)' }, 0)
        .to(shirt, { scale: 1, y: -29, duration: .28, ease: 'power2.out' }, 0)
        .to(shirt, { y: -23, duration: .18, ease: 'power1.inOut' }, .28)
        .to(shirt, { y: 9, scale: .78, duration: .28, ease: 'power2.in' }, .46)
        .to(shirt, { scale: 0, duration: .16, ease: 'power1.in' }, .70)
        .to(cart, { scale: .9, y: 1, duration: .12, yoyo: true, repeat: 1 }, .68)
        .to(tick, { strokeDashoffset: 0, duration: .22, ease: 'power1.out' }, .78);

      if (window.MorphSVGPlugin && morph) {
        tl.to(morph, {
          morphSVG: 'M0 12C8 12 20 2 32 0C44 2 56 12 64 12V13H0V12Z',
          duration: .22,
          yoyo: true,
          repeat: 1,
          ease: 'power1.inOut'
        }, 0);
      }
    });
  });
})();
