const menuToggle = document.getElementById("menuToggle");
const mainNav = document.getElementById("mainNav");
const toast = document.getElementById("toast");
let cartCount = 0;
let toastTimer;

// Draw the favorite heart without relying on the font's Unicode glyph.
// Keep the original glyph's space so the header's size and alignment stay intact.
const favoritesButton = document.querySelector('.header-actions button[aria-label="المفضلة"]');
if (favoritesButton) {
  const spacer = document.createElement('span');
  spacer.textContent = favoritesButton.textContent;
  spacer.setAttribute('aria-hidden', 'true');
  spacer.style.visibility = 'hidden';
  const heart = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
  heart.setAttribute('viewBox', '0 0 24 24');
  heart.setAttribute('aria-hidden', 'true');
  heart.setAttribute('focusable', 'false');
  heart.setAttribute('fill', 'none');
  heart.setAttribute('stroke', 'currentColor');
  heart.setAttribute('stroke-width', '1.8');
  heart.setAttribute('stroke-linecap', 'round');
  heart.setAttribute('stroke-linejoin', 'round');
  heart.style.cssText = 'position:absolute;top:50%;left:50%;width:1em;height:1em;transform:translate(-50%,-50%);pointer-events:none';
  const outline = document.createElementNS('http://www.w3.org/2000/svg', 'path');
  outline.setAttribute('d', 'M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78Z');
  heart.append(outline);
  favoritesButton.replaceChildren(spacer, heart);
}

menuToggle.addEventListener("click", () => {
  mainNav.classList.toggle("open");
});

function showToast(message) {
  toast.textContent = message;
  toast.classList.add("show");
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toast.classList.remove("show"), 2600);
}

document.querySelectorAll(".category-card").forEach(card => {
  card.addEventListener("click", event => {
    if(window.NexoraPublicState)return;
    event.preventDefault();
    showToast(`سيتم عرض منتجات قسم ${card.dataset.search} قريباً`);
  });
});

document.querySelector(".cart-button").addEventListener("click", () => {
  location.href = "customer/cart.html";
});

document.querySelectorAll(".icon-btn").forEach(button => {
  if (button.matches(".user-account-btn")) {
    button.addEventListener("click", () => location.href = "customer/account.html");
  } else if (button.getAttribute('aria-label')==='المفضلة') {
    button.addEventListener('click',()=>location.href='/customer/account.html?tab=favorites');
  } else if (!button.classList.contains("cart-button")) {
    button.addEventListener("click", () => showToast("هذه الميزة ستكون متاحة بعد تسجيل الدخول"));
  }
});

function searchSite() {
  const value = document.getElementById("searchInput").value.trim();
  if (!value) return showToast("اكتب اسم منتج أو متجر أو مول للبحث");
  if(window.NexoraPublicState){location.href='/mall/search.html?q='+encodeURIComponent(value);return;}
  showToast(`جارٍ البحث عن: ${value}`);
}
document.getElementById("searchButton").addEventListener("click", searchSite);
document.getElementById("searchInput").addEventListener("keydown", e => {
  if (e.key === "Enter") searchSite();
});

document.querySelectorAll('a[href^="#"]').forEach(link => {
  link.addEventListener("click", () => {
    if (mainNav.classList.contains("open")) mainNav.classList.remove("open");
  });
});


const weatherToggle = document.getElementById("weatherToggle");
if (weatherToggle) {
  const weatherStars = document.getElementById("weatherStars");
  if (weatherStars) {
    let stars = "";
    for (let i = 0; i < 14; i++) {
      const x = Math.random() * 100, y = Math.random() * 100;
      stars += `<i style="left:${x}%;top:${y}%;animation-delay:${(Math.random()*3).toFixed(2)}s"></i>`;
    }
    weatherStars.innerHTML = stars;
  }
  // Sunny is the template's daytime state; cloudy is its night state.
  weatherToggle.classList.add("is-sunny");
  weatherToggle.classList.remove("is-cloudy");
  document.body.classList.add("weather-sunny");
  document.body.classList.remove("weather-cloudy");
  weatherToggle.addEventListener("click", () => {
    const sunny = !weatherToggle.classList.contains("is-sunny");
    weatherToggle.classList.toggle("is-sunny", sunny);
    weatherToggle.classList.toggle("is-cloudy", !sunny);
    document.body.classList.toggle("weather-cloudy", !sunny);
    document.body.classList.toggle("weather-sunny", sunny);
    weatherToggle.setAttribute("aria-pressed", String(sunny));
    weatherToggle.setAttribute("aria-label", sunny ? "التبديل إلى الطقس الغائم" : "التبديل إلى الطقس المشمس");
    weatherToggle.setAttribute("title", sunny ? "الطقس المشمس" : "الطقس الغائم");
  });
}


// Featured stores are frontend demo cards until the Laravel integration.
document.querySelectorAll("[data-demo-store]").forEach(button => {
  button.addEventListener("click", () => {
    const storeName = button.dataset.demoStore;
    showToast(`صفحة متجر ${storeName} ستُفعّل عند ربط النظام بـ Laravel`);
  });
});


// Gradient Border Effect — original package pointer tracking
const updateGradientBorderPointer = ({ clientX: x, clientY: y }) => {
  document.documentElement.style.setProperty("--x", x.toFixed(2));
  document.documentElement.style.setProperty("--xp", (x / window.innerWidth).toFixed(2));
  document.documentElement.style.setProperty("--y", y.toFixed(2));
  document.documentElement.style.setProperty("--yp", (y / window.innerHeight).toFixed(2));
};
document.body.addEventListener("pointermove", updateGradientBorderPointer, { passive: true });

// Existing controls now navigate to server-published records.
if(window.NexoraPublicState){
 document.addEventListener('click',e=>{const b=e.target.closest('[data-catalog-url]');if(b){e.preventDefault();location.href=b.dataset.catalogUrl;}});
 document.querySelectorAll('.category-card[data-search]').forEach((a,i)=>{a.href='/mall/search.html?category='+['fashion','electronics','beauty','home','kids','food'][i];});
}
