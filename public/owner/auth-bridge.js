/* The approved lamp handles appearance and gestures; this bridge handles server authentication. */
(() => {
 'use strict';
 const {state, request, go, changed} = NexoraOwnerClient;
 let busy = false, phase = state.mode === 'security' ? 'regenerate' : state.mode === 'setup' ? 'enable' : state.mode;
 let recoveryCodes = [];
 const form = document.querySelector('#login'), error = document.querySelector('#loginError'), button = document.querySelector('#submitBtn');
 const show = text => { error.textContent = text || ''; };
 const clearSecrets = () => form.querySelectorAll('input[type=password],input[autocomplete=one-time-code]').forEach(input => input.value = '');
 function showCodes(codes) {
  recoveryCodes = codes;
  const list = document.querySelector('#ownerRecoveryList'); list.replaceChildren();
  for (const value of codes) { const item = document.createElement('li'), code = document.createElement('code'); code.textContent = value; item.append(code); list.append(item); }
  document.querySelector('#ownerRecovery').hidden = false;
  document.querySelector('#ownerQr').replaceChildren();
  document.querySelector('#ownerQr').hidden = true;
  form.querySelectorAll('.form-group').forEach(group => { group.hidden = true; group.querySelectorAll('input').forEach(input => input.disabled = true); });
  phase = 'done'; button.querySelector('.btn-text').textContent = 'دخول اللوحة';
 }
 window.addEventListener('nexora:owner-submit', async () => {
  if (busy || !form.reportValidity()) return;
  if (phase === 'done') { go('/owner/dashboard'); return; }
  busy = true; button.disabled = true; show();
  try {
   if (phase === 'login') {
    const result = await request('/auth/owner/login', 'POST', {email: form.elements.user.value.trim(), password: form.elements.pin.value});
    clearSecrets(); if (!result.two_factor_required) changed();
    go(result.two_factor_required ? '/owner/two-factor-challenge.html' : result.redirect_url);
   } else if (phase === 'challenge') {
    const data = {}, code = form.elements.code.value.trim(), recovery = form.elements.recovery_code.value.trim();
    if (code) data.code = code; if (recovery) data.recovery_code = recovery;
    const result = await request('/auth/owner/two-factor-challenge', 'POST', data);
    clearSecrets(); changed(); go(result.redirect_url);
   } else if (phase === 'enable') {
    const result = await request('/auth/owner/two-factor', 'POST', {password: form.elements.password.value});
    document.querySelector('#ownerQr').innerHTML = result.qr_code;
    document.querySelector('#ownerQr').hidden = false;
    document.querySelector('#ownerPasswordGroup').hidden = true; form.elements.password.disabled = true;
    document.querySelector('#ownerCodeGroup').hidden = false; form.elements.code.disabled = false;
    button.querySelector('.btn-text').textContent = 'تأكيد التفعيل'; phase = 'confirm'; form.elements.code.focus();
   } else if (phase === 'confirm') {
    const result = await request('/auth/owner/two-factor/confirm', 'POST', {code: form.elements.code.value.trim()});
    showCodes(result.recovery_codes); show(result.message); changed();
   } else if (phase === 'regenerate') {
    const result = await request('/auth/owner/two-factor/recovery-codes', 'POST', {password: form.elements.password.value});
    showCodes(result.recovery_codes); show('تم تجديد الأكواد. الأكواد السابقة لم تعد صالحة.');
   }
  } catch (failure) { show(failure.message); }
  finally { clearSecrets(); busy = false; button.disabled = false; }
 });
 document.querySelector('#downloadOwnerRecovery')?.addEventListener('click', () => {
  if (!recoveryCodes.length) return;
  const url = URL.createObjectURL(new Blob(['NEXORA owner recovery codes\n\n' + recoveryCodes.join('\n')], {type: 'text/plain;charset=utf-8'}));
  const link = document.createElement('a'); link.href = url; link.download = 'nexora-owner-recovery-codes.txt'; link.click(); setTimeout(() => URL.revokeObjectURL(url), 1000);
 });
 show(state.status);
})();
