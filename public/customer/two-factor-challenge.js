(() => {
 'use strict';
 const {request, signedIn} = NexoraCustomerClient;
 const form = document.querySelector('#challengeForm'), input = document.querySelector('#challengeCode');
 const toggle = document.querySelector('#recoveryToggle'), notice = document.querySelector('#authNotice');
 let recovery = false, busy = false;
 toggle.addEventListener('click', () => {
  if (busy) return;
  recovery = !recovery;
  input.value = '';
  input.name = recovery ? 'recovery_code' : 'code';
  input.inputMode = recovery ? 'text' : 'numeric';
  input.maxLength = recovery ? 128 : 6;
  if (recovery) input.removeAttribute('pattern'); else input.pattern = '[0-9]{6}';
  document.querySelector('#challengeLabel').textContent = recovery ? 'كود الاسترداد' : 'رمز التحقق';
  document.querySelector('#challengeHint').textContent = recovery ? 'أدخل أحد أكواد الاسترداد التي احتفظت بها عند التفعيل.' : 'أدخل الرمز الظاهر في تطبيق المصادقة لإكمال الدخول.';
  toggle.textContent = recovery ? 'استخدام تطبيق المصادقة' : 'استخدام كود استرداد';
  notice.hidden = true;
  input.focus();
 });
 form.addEventListener('submit', async event => {
  event.preventDefault();
  if (busy || !form.reportValidity()) return;
  busy = true;
  const button = form.querySelector('[type=submit]');
  button.disabled = true;
  notice.hidden = true;
  try {
   const result = await request('/auth/customer/two-factor-challenge', 'POST', {[input.name]: input.value.trim()});
   input.value = '';
   location.assign(signedIn(result));
  } catch (error) {
   notice.textContent = error.message; notice.hidden = false; input.value = ''; input.focus();
  } finally { busy = false; button.disabled = false; }
 });
})();
