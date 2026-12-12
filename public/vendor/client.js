/* Vendor identity and permissions come only from Laravel's session. */
(() => {
 'use strict';
 const state=window.NexoraVendorState||{mode:'login',authenticated:false};
 let csrf=document.querySelector('meta[name=csrf-token]')?.content;
 const channels=[];
 for(const name of ['nexora.owner.auth','nexora.customer.auth'])try{channels.push(new BroadcastChannel(name));}catch{}
 const go=path=>location.assign(path);
 async function request(path,method='GET',data,retry=true){
  const multipart=data instanceof FormData;
  let response;
  try{response=await fetch(path,{method,credentials:'same-origin',cache:'no-store',
   headers:{Accept:'application/json',...(data&&!multipart?{'Content-Type':'application/json'}:{}),...(csrf?{'X-CSRF-TOKEN':csrf}:{})},
   ...(data?{body:multipart?data:JSON.stringify(data)}:{}),
  });}catch{throw Error('تعذّر الاتصال بالخادم. تحقق من تشغيل Laravel ثم أعد المحاولة.');}
  if(response.status===419&&retry){await request('/auth/csrf','GET',undefined,false);return request(path,method,data,false);}
  let result;try{result=await response.json();}catch{throw Error('تعذّر قراءة رد الخادم. أعد المحاولة.');}
  if(result.csrf_token)csrf=result.csrf_token;
  if(!response.ok){
   if(response.status===401&&state.user)go('/vendor/index.html');
   const error=Error(response.status===429?'محاولات كثيرة. انتظر دقيقة ثم أعد المحاولة.':Object.values(result.errors||{}).flat()[0]||result.message||'تعذّر إكمال العملية.');error.status=response.status;throw error;
  }
  return result;
 }
 function changed(){for(const channel of channels)channel.postMessage('changed');}
 async function logout(){await request('/auth/logout','POST',{});state.authenticated=false;changed();go('/vendor/index.html');}
 for(const channel of channels)channel.onmessage=()=>go('/vendor/index.html');
 window.addEventListener('pageshow',event=>{if(event.persisted)location.reload();});
 window.addEventListener('focus',async()=>{
  if(!state.authenticated)return;
  try{await request('/auth/vendor/session');}catch(error){if([401,403].includes(error.status))go('/vendor/index.html');}
 });
 window.NexoraVendorClient={state,request,go,changed,logout};
})();
