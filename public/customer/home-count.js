(() => {
  function sync() { document.getElementById('cartCount').textContent = NexoraState.count(); }
  sync();
  window.addEventListener('pageshow', sync);
  window.addEventListener('nx:state', sync);
})();
