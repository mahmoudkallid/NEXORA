/* Owner authentication uses Laravel cookies and CSRF; never browser-stored credentials. */
(() => {
 'use strict';
 const state = window.NexoraOwnerState || {mode: 'login', authenticated: false};
 let csrf = document.querySelector('meta[name=csrf-token]')?.content;
 let ownerChannel, customerChannel;
 try { ownerChannel = new BroadcastChannel('nexora.owner.auth'); customerChannel = new BroadcastChannel('nexora.customer.auth'); } catch {}
 const isFrame = window !== window.top;
 function go(path) { window.top.location.assign(path); }
 async function request(path, method = 'GET', data, retry = true) {
  let response;
  const multipart = data instanceof FormData;
  try {
   response = await fetch(path, {method, credentials: 'same-origin', cache: 'no-store',
    headers: {Accept: 'application/json', ...(data && !multipart ? {'Content-Type': 'application/json'} : {}), ...(csrf ? {'X-CSRF-TOKEN': csrf} : {})},
    ...(data ? {body: multipart ? data : JSON.stringify(data)} : {}),
   });
  } catch { throw Error('تعذّر الاتصال بالخادم. تحقق من تشغيل Laravel ثم أعد المحاولة.'); }
  if (response.status === 419 && retry) { await request('/auth/csrf', 'GET', undefined, false); return request(path, method, data, false); }
  let result;
  try { result = await response.json(); } catch { throw Error('تعذّر قراءة رد الخادم. أعد المحاولة.'); }
  if (result.csrf_token) csrf = result.csrf_token;
  if (!response.ok) {
   const error = Error(response.status === 429 ? 'محاولات كثيرة. انتظر دقيقة ثم أعد المحاولة.' : Object.values(result.errors || {}).flat()[0] || result.message || 'تعذّر إكمال العملية.');
   error.status = response.status;
   if (response.status === 401 && state.user) go('/owner/index.html');
   throw error;
  }
  return result;
 }
 function changed() { ownerChannel?.postMessage('changed'); customerChannel?.postMessage('changed'); }
 async function logout() {
  await request('/auth/logout', 'POST', {}); state.authenticated = false; state.user = null; changed(); go('/owner/index.html');
 }
 if (!isFrame) {
  if (ownerChannel) ownerChannel.onmessage = () => location.reload();
  if (customerChannel) customerChannel.onmessage = () => location.reload();
 }
 window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
 window.NexoraOwnerClient = {state, request, changed, logout, go};
})();
