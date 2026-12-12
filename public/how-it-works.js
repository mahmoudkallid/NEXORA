/* NEXORA — isolated How to Shop reveal and gentle pointer depth */
(() => {
  const section = document.querySelector("#how-it-works");
  if (!section) return;

  const reveal = () => section.classList.add("nx-how-visible");
  if (!("IntersectionObserver" in window)) {
    reveal();
  } else {
    const observer = new IntersectionObserver((entries) => {
      for (const entry of entries) {
        if (entry.isIntersecting) {
          reveal();
          observer.unobserve(section);
        }
      }
    }, { threshold: 0.12 });
    observer.observe(section);
  }

  const art = section.querySelector(".nx-how-art-frame");
  const reduceMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  if (art && !reduceMotion && window.matchMedia("(hover: hover) and (pointer: fine)").matches) {
    art.addEventListener("pointermove", (event) => {
      const rect = art.getBoundingClientRect();
      const x = (event.clientX - rect.left) / rect.width - 0.5;
      const y = (event.clientY - rect.top) / rect.height - 0.5;
      art.style.setProperty("--nx-art-tilt-x", `${-y * 2.2}deg`);
      art.style.setProperty("--nx-art-tilt-y", `${x * 2.8}deg`);
    });
    art.addEventListener("pointerleave", () => {
      art.style.setProperty("--nx-art-tilt-x", "0deg");
      art.style.setProperty("--nx-art-tilt-y", "0deg");
    });
  }
})();
