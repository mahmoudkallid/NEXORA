/* NEXORA mall discovery / featured stores interactions.
   Kept in its own file so the existing application script is untouched. */
(() => {
  const section = document.getElementById("featured-stores");
  if (!section) return;
  const track = section.querySelector(".featured-stores-grid");
  const previous = section.querySelector(".nx-store-prev");
  const next = section.querySelector(".nx-store-next");
  if (!track || !previous || !next) return;

  const move = direction => {
    const card = track.querySelector(".featured-store-card");
    const gap = parseFloat(getComputedStyle(track).columnGap || getComputedStyle(track).gap) || 16;
    const distance = card ? card.getBoundingClientRect().width + gap : track.clientWidth * .8;
    track.scrollBy({ left: direction * distance, behavior: "smooth" });
  };

  previous.addEventListener("click", () => move(1));
  next.addEventListener("click", () => move(-1));

  const updateControls = () => {
    const max = track.scrollWidth - track.clientWidth;
    const rtl = getComputedStyle(track).direction === "rtl";
    // Keep both arrows usable; at the edges the carousel wraps to the opposite end.
    previous.setAttribute("aria-label", rtl ? "المتاجر التالية" : "المتاجر السابقة");
    next.setAttribute("aria-label", rtl ? "المتاجر السابقة" : "المتاجر التالية");
    previous.style.opacity = max <= 2 ? ".45" : "1";
    next.style.opacity = max <= 2 ? ".45" : "1";
  };
  track.addEventListener("scroll", updateControls, { passive: true });
  window.addEventListener("resize", updateControls, { passive: true });
  updateControls();

  // Reveal the two new sections gently when they enter the viewport.
  const revealTargets = [
    document.querySelector(".nx-mall-discovery"),
    section
  ].filter(Boolean);
  if ("IntersectionObserver" in window) {
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add("nx-showcase-visible");
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    revealTargets.forEach(target => observer.observe(target));
  } else {
    revealTargets.forEach(target => target.classList.add("nx-showcase-visible"));
  }
})();
