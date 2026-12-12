/* Laravel session and CSRF bridge. Identity and secrets are never persisted in browser storage. */
(() => {
 'use strict';
 const state = window.NexoraCustomer || {user: null};
 let csrf = document.querySelector('meta[name="csrf-token"]')?.content;
 let channel;
 try { channel = new BroadcastChannel('nexora.customer.auth'); } catch {}
 const loginPage = '/customer/auth.html';
 async function request(url, method = 'GET', data, retry = true) {
  let response;
  try {
   response = await fetch(url, {
    method, credentials: 'same-origin', cache: 'no-store',
    headers: {'Accept': 'application/json', ...(data ? {'Content-Type': 'application/json'} : {}), ...(csrf ? {'X-CSRF-TOKEN': csrf} : {})},
    ...(data ? {body: JSON.stringify(data)} : {}),
   });
  } catch { throw Error('تعذّر الاتصال بالخادم. تحقق من تشغيل Laravel واتصالك ثم أعد المحاولة.'); }
  if (response.status === 419 && retry) {
   await request('/auth/csrf', 'GET', undefined, false);
   return request(url, method, data, false);
  }
  let result;
  try { result = await response.json(); } catch { throw Error('تعذّر قراءة رد الخادم. أعد المحاولة.'); }
  if (result.csrf_token) csrf = result.csrf_token;
  if (!response.ok) {
   const error = Error(response.status === 429 ? 'محاولات كثيرة. انتظر دقيقة ثم أعد المحاولة.'
    : Object.values(result.errors || {}).flat()[0] || result.message || 'تعذّر إكمال العملية.');
   error.status = response.status;
   if ((response.status === 401 || response.status === 403) && state.user) location.replace(loginPage);
   throw error;
  }
  return result;
 }
 function notifyChange() { channel?.postMessage('changed'); }
 function signedIn(result) {
  state.user = result.user || null;
  notifyChange();
  return result.redirect_url || '/customer/account.html';
 }
 async function logout() {
  await request('/auth/logout', 'POST', {});
  state.user = null;
  notifyChange();
  location.replace(loginPage);
 }
 if (channel) channel.onmessage = () => location.reload();
 window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
 window.NexoraCustomerClient = {state, request, signedIn, logout};
})();
