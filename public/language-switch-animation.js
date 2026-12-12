(() => {
  const switcher = document.getElementById("languageSwitch");
  if (!switcher) return;
  const options = [...switcher.querySelectorAll(".language-option")];

  options.forEach((option) => {
    option.addEventListener("click", () => {
      const selected = option.dataset.language;
      const alreadyActive = option.classList.contains("is-active");
      if (alreadyActive) {
        switcher.animate(
          [{ transform: "scale(1)" }, { transform: "scale(1.045)" }, { transform: "scale(1)" }],
          { duration: 360, easing: "cubic-bezier(.2,.8,.2,1)" }
        );
        return;
      }

      switcher.classList.toggle("is-english", selected === "en");
      options.forEach((item) => {
        const active = item === option;
        item.classList.toggle("is-active", active);
        item.setAttribute("aria-pressed", String(active));
      });

      const indicator = switcher.querySelector(".language-indicator");
      if (indicator && !window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
        indicator.animate(
          [{ filter: "brightness(1)", scale: "1 1" }, { filter: "brightness(1.2)", scale: ".94 1.08" }, { filter: "brightness(1)", scale: "1 1" }],
          { duration: 620, easing: "cubic-bezier(.65,-.1,.25,1.15)" }
        );
      }
    });
  });
})();
