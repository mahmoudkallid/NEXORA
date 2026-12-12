/* Existing animated card, now connected to Laravel's customer session. */
'use strict';
(() => {
 const {request, signedIn, state} = NexoraCustomerClient;
 const loginForm = document.getElementById('loginForm');
 const signupForm = document.getElementById('signupForm');
 const notice = document.getElementById('authNotice');
 let busy = false;
 const show = text => { notice.textContent = text || ''; notice.hidden = !text; };
 const clearSecrets = () => {
  for (const id of ['loginPassword', 'signupPassword', 'confirmPassword']) document.getElementById(id).value = '';
 };
 const success = (button, text, next) => {
  button.textContent = text;
  clearSecrets();
  window.setTimeout(() => window.location.assign(next), window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 30 : 450);
 };
 window.onAuthFlip = () => { show(''); clearSecrets(); };
 show(state.status);
 document.getElementById('forgotPassword').addEventListener('click', event => {
  event.preventDefault();
  window.location.assign('/customer/forgot-password.html');
 });
 async function submit(event, register) {
  event.preventDefault();
  const form = event.currentTarget;
  if (busy || !form.reportValidity()) return;
  const buttons = [loginForm, signupForm].map(f => f.querySelector('.main-btn'));
  busy = true; buttons.forEach(b => b.disabled = true); show('');
  const button = form.querySelector('.main-btn'), label = button.textContent;
  button.textContent = 'جارٍ التحقق…';
  const prefix = register ? 'signup' : 'login';
  const data = {
   email: document.getElementById(prefix + 'Email').value.trim(),
   password: document.getElementById(prefix + 'Password').value,
  };
  if (register) {
   data.name = document.getElementById('signupName').value.trim();
   data.password_confirmation = document.getElementById('confirmPassword').value;
  } else data.remember = document.getElementById('rememberMe').checked;
  try {
   const result = await request('/auth/customer/' + (register ? 'register' : 'login'), 'POST', data);
   const next = result.two_factor_required ? '/customer/two-factor-challenge.html' : signedIn(result);
   success(button, result.two_factor_required ? 'أكمل التحقق بخطوتين' : register ? '✓ تم إنشاء الحساب' : '✓ تم الدخول', next);
  } catch (error) {
   show(error.message); clearSecrets(); busy = false;
   buttons.forEach(b => b.disabled = false); button.textContent = label;
  }
 }
 loginForm.addEventListener('submit', event => submit(event, false));
 signupForm.addEventListener('submit', event => submit(event, true));
})();
