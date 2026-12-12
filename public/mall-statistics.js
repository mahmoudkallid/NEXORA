/* NEXORA — Mall statistics counters and reveal. Fully isolated. */
(() => {
  const section = document.querySelector("#mall-statistics");
  if (!section) return;

  const counters = [...section.querySelectorAll("[data-count]")];
  const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  const animateCounter = (el) => {
    if (el.dataset.counted === "true") return;
    el.dataset.counted = "true";
    const target = Number(el.dataset.count || 0);
    const duration = reducedMotion ? 1 : 1850;
    const start = performance.now();

    const tick = (now) => {
      const progress = Math.min((now - start) / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 4);
      const value = Math.round(target * eased);
      el.textContent = value.toLocaleString("en-US") + (el.dataset.suffix || "");
      if (progress < 1) requestAnimationFrame(tick);
      else el.classList.add("nx-stat-counted");
    };
    requestAnimationFrame(tick);
  };

  const reveal = () => {
    section.classList.add("nx-stats-visible");
    counters.forEach((counter, index) => {
      window.setTimeout(() => animateCounter(counter), reducedMotion ? 0 : index * 140 + 180);
    });
  };

  if (!("IntersectionObserver" in window)) {
    reveal();
    return;
  }

  const observer = new IntersectionObserver((entries) => {
    if (entries.some((entry) => entry.isIntersecting)) {
      reveal();
      observer.disconnect();
    }
  }, { threshold: 0.18 });
  observer.observe(section);
})();
