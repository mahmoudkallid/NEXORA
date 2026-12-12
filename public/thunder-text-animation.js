/* NEXORA - Arabic lightning writing animation (isolated from other canvases) */
(() => {
  const canvas = document.getElementById('nexora-thunder-canvas');
  if (!canvas) return;

  const ctx = canvas.getContext('2d');
  const wrapper = canvas.parentElement;
  const phrase = window.NexoraLocale?.locale === 'en' ? 'In one platform' : 'في منصة واحدة';
  const RED = '#B51E2B';
  const GOLD = '#D9A84E';

  let width = 0, height = 0, dpr = 1;
  let bitmap = null, revealX = 0, frame = 0, pause = 0;
  let bolts = [], sparks = [];
  let font = '';
  let visible = true;

  function resize() {
    const rect = wrapper.getBoundingClientRect();
    width = Math.max(1, rect.width);
    height = Math.max(1, rect.height);
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = Math.round(width * dpr);
    canvas.height = Math.round(height * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    const heading = wrapper.closest('h1');
    const style = getComputedStyle(heading);
    font = `${style.fontWeight} ${style.fontSize} ${style.fontFamily}`;

    const off = document.createElement('canvas');
    off.width = Math.ceil(width);
    off.height = Math.ceil(height);
    const octx = off.getContext('2d', { willReadFrequently: true });
    octx.clearRect(0, 0, off.width, off.height);
    octx.font = font;
    octx.direction = 'rtl';
    octx.textAlign = 'center';
    octx.textBaseline = 'middle';
    octx.lineJoin = 'round';
    octx.lineWidth = Math.max(1.5, parseFloat(style.fontSize) / 34);
    octx.strokeStyle = RED;
    octx.shadowColor = 'rgba(217,168,78,.28)';
    octx.shadowBlur = 9;
    octx.strokeText(phrase, width / 2, height / 2);
    octx.shadowBlur = 0;
    octx.fillStyle = RED;
    octx.fillText(phrase, width / 2, height / 2);
    bitmap = octx.getImageData(0, 0, off.width, off.height);

    revealX = 0;
    pause = 0;
    bolts = [];
    sparks = [];
  }

  function Bolt(x, y) {
    this.x = x;
    this.y = y;
    this.life = 12 + Math.random() * 9;
    this.maxLife = this.life;
    this.points = [{x, y}];
    let px = x, py = y;
    const count = 5 + Math.floor(Math.random() * 5);
    for (let i = 0; i < count; i++) {
      px += (Math.random() - .5) * 17;
      py += (Math.random() - .5) * 15;
      this.points.push({x:px, y:py});
    }
  }
  Bolt.prototype.update = function () { this.life--; };
  Bolt.prototype.draw = function () {
    if (this.life <= 0) return;
    ctx.save();
    ctx.globalAlpha = this.life / this.maxLife;
    ctx.strokeStyle = GOLD;
    ctx.lineWidth = 1.2;
    ctx.shadowBlur = 12;
    ctx.shadowColor = GOLD;
    ctx.beginPath();
    ctx.moveTo(this.points[0].x, this.points[0].y);
    this.points.forEach(p => ctx.lineTo(p.x, p.y));
    ctx.stroke();
    ctx.restore();
  };

  function Spark(x, y) {
    const a = Math.random() * Math.PI * 2;
    const speed = 1 + Math.random() * 3;
    this.x = x; this.y = y;
    this.vx = Math.cos(a) * speed;
    this.vy = Math.sin(a) * speed;
    this.life = 22 + Math.random() * 20;
    this.maxLife = this.life;
    this.size = .7 + Math.random() * 1.7;
  }
  Spark.prototype.update = function () {
    this.x += this.vx; this.y += this.vy;
    this.vx *= .96; this.vy *= .96;
    this.life--;
  };
  Spark.prototype.draw = function () {
    if (this.life <= 0) return;
    ctx.save();
    ctx.globalAlpha = this.life / this.maxLife;
    ctx.fillStyle = GOLD;
    ctx.shadowBlur = 8;
    ctx.shadowColor = GOLD;
    ctx.beginPath();
    ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
    ctx.fill();
    ctx.restore();
  };

  function update() {
    if (!bitmap) return;

    if (revealX < width) {
      const data = bitmap.data;
      const x = Math.floor(revealX);
      for (let y = 0; y < height; y += 2) {
        const i = (y * bitmap.width + x) * 4;
        if (data[i + 3] > 90 && Math.random() > .91) {
          bolts.push(new Bolt(x, y));
          if (Math.random() > .35) {
            for (let n = 0; n < 3; n++) sparks.push(new Spark(x, y));
          }
        }
      }
      revealX += Math.max(1.4, width / 210);
    } else {
      pause++;
      if (pause > 105) {
        revealX = 0;
        pause = 0;
        bolts = [];
        sparks = [];
      }
    }

    bolts.forEach(b => b.update());
    bolts = bolts.filter(b => b.life > 0);
    sparks.forEach(s => s.update());
    sparks = sparks.filter(s => s.life > 0);
  }

  function render() {
    ctx.clearRect(0, 0, width, height);
    if (bitmap && revealX > 0) {
      ctx.putImageData(bitmap, 0, 0, 0, 0, Math.min(width, Math.ceil(revealX)), height);
    }
    bolts.forEach(b => b.draw());
    sparks.forEach(s => s.draw());
  }

  function loop() {
    frame = 0;
    if (!visible || document.hidden) return;
    update();
    render();
    frame = requestAnimationFrame(loop);
  }

  function syncPlayback() {
    if (!visible || document.hidden) {
      cancelAnimationFrame(frame);
      frame = 0;
    } else if (!frame) {
      frame = requestAnimationFrame(loop);
    }
  }

  // Resume the same animation state when the heading returns to view.
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(entries => {
      visible = entries.some(entry => entry.isIntersecting);
      syncPlayback();
    }, { rootMargin: '100px' }).observe(wrapper);
  }
  document.addEventListener('visibilitychange', syncPlayback);

  resize();
  if ('ResizeObserver' in window) {
    new ResizeObserver(resize).observe(wrapper);
  } else {
    window.addEventListener('resize', resize, {passive:true});
  }
  loop();
})();