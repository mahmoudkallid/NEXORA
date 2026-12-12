(() => {
 'use strict';
 const form = document.getElementById('passwordForm'), notice = document.getElementById('authNotice');
 if (!form) return;
 let busy = false;
 form.addEventListener('submit', async event => {
  event.preventDefault();
  if (busy || !form.reportValidity()) return;
  const button = form.querySelector('[type=submit]');
  busy = true; button.disabled = true; notice.hidden = true;
  try {
   const values = Object.fromEntries(new FormData(form)); delete values._token;
   const result = await NexoraCustomerClient.request(form.getAttribute('action'), 'POST', values, false);
   notice.textContent = result.message; notice.hidden = false;
   if (result.redirect_url) {
    form.querySelectorAll('[type=password]').forEach(input => { input.value = ''; });
    setTimeout(() => location.assign(result.redirect_url), 2200);
   }
  } catch (error) { notice.textContent = error.message; notice.hidden = false; }
  finally { busy = false; button.disabled = false; }
 });
})();
