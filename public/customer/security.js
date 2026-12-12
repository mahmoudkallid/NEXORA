(() => {
 'use strict';
 const {request} = NexoraCustomerClient;
 const passwordForm = document.querySelector('#securityPassword'), confirmForm = document.querySelector('#twoFactorConfirm');
 let busy = false, codes = [];
 function showCodes(value) {
  codes = value;
  const list = document.querySelector('#recoveryList'); list.replaceChildren();
  for (const value of codes) {
   const item = document.createElement('li'), code = document.createElement('code');
   code.textContent = value; item.append(code); list.append(item);
  }
  document.querySelector('#recoveryCodes').hidden = false;
 }
 function showEnabled() {
  document.querySelector('#securityStatus').textContent = 'التحقق بخطوتين مفعّل لحسابك.';
  passwordForm.querySelector('.actions').innerHTML = '<button class="btn primary" type="submit" name="action" value="regenerate">تجديد أكواد الاسترداد</button><button class="btn" type="submit" name="action" value="disable">تعطيل التحقق بخطوتين</button>';
 }
 async function submit(form, operation) {
  if (busy || !form.reportValidity()) return;
  busy = true; message();
  const buttons = [...form.querySelectorAll('button')]; buttons.forEach(b => b.disabled = true);
  try { await operation(); } catch (error) { message(error.message); }
  finally {
   form.querySelectorAll('input:not([type=hidden])').forEach(input => input.value = '');
   buttons.forEach(b => b.disabled = false); busy = false;
  }
 }
 passwordForm.addEventListener('submit', event => {
  event.preventDefault();
  const action = event.submitter?.value || 'enable';
  submit(passwordForm, async () => {
   const password = passwordForm.elements.password.value;
   if (action === 'enable') {
    const result = await request('/auth/customer/two-factor', 'POST', {password});
    document.querySelector('#twoFactorQr').innerHTML = result.qr_code;
    document.querySelector('#twoFactorEnrollment').hidden = false;
    confirmForm.elements.code.focus();
   } else if (action === 'regenerate') {
    const result = await request('/auth/customer/two-factor/recovery-codes', 'POST', {password});
    showCodes(result.recovery_codes); message('تم تجديد الأكواد. الأكواد السابقة لم تعد صالحة.');
   } else if (action === 'disable') {
    await request('/auth/customer/two-factor', 'DELETE', {password});
    location.reload();
   }
  });
 });
 confirmForm.addEventListener('submit', event => {
  event.preventDefault();
  submit(confirmForm, async () => {
   const result = await request('/auth/customer/two-factor/confirm', 'POST', {code: confirmForm.elements.code.value.trim()});
   document.querySelector('#twoFactorEnrollment').hidden = true;
   document.querySelector('#twoFactorQr').replaceChildren();
   showEnabled(); showCodes(result.recovery_codes); message(result.message);
  });
 });
 document.querySelector('#downloadRecovery').addEventListener('click', () => {
  if (!codes.length) return;
  const url = URL.createObjectURL(new Blob(['NEXORA recovery codes\n\n' + codes.join('\n')], {type: 'text/plain;charset=utf-8'}));
  const link = document.createElement('a'); link.href = url; link.download = 'nexora-recovery-codes.txt'; link.click();
  setTimeout(() => URL.revokeObjectURL(url), 1000);
 });
})();
