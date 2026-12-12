/* Laravel supplies the officer identity and mall. Browser demo credentials are ignored. */
(() => {
 'use strict';
 const state=window.NexoraFulfillmentState;
 let csrf=document.querySelector('meta[name=csrf-token]')?.content;
 const channels=[];
 for(const name of ['nexora.owner.auth','nexora.customer.auth'])try{channels.push(new BroadcastChannel(name));}catch{}
 const go=path=>location.assign(path);
 async function request(url,method='GET',data,retry=true){
  let response;
  try{response=await fetch(url,{method,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json',...(data?{'Content-Type':'application/json'}:{}),...(csrf?{'X-CSRF-TOKEN':csrf}:{})},...(data?{body:JSON.stringify(data)}:{})});}
  catch{throw Error('تعذّر الاتصال بالخادم. راجع حالة الطلب قبل إعادة المسح.');}
  if(response.status===419&&retry&&method==='GET'){await request('/auth/csrf','GET',undefined,false);return request(url,method,data,false);}
  let result;try{result=await response.json();}catch{throw Error('تعذّر قراءة رد الخادم. حدّث الحالة قبل إعادة الإجراء.');}
  if(result.csrf_token)csrf=result.csrf_token;
  if(!response.ok){if(response.status===401&&state.authenticated)go('/fulfillment/index.html');const e=Error(Object.values(result.errors||{}).flat()[0]||result.message||'تعذّر إكمال العملية.');e.status=response.status;throw e;}
  return result;
 }
 const changed=()=>channels.forEach(c=>c.postMessage('changed'));
 async function logout(){await request('/auth/logout','POST',{},false);state.authenticated=false;changed();go('/fulfillment/index.html');}
 for(const channel of channels)channel.onmessage=()=>go('/fulfillment/index.html');
 window.addEventListener('pageshow',e=>{if(e.persisted)location.reload();});
 window.NexoraFulfillmentClient={state,request,go,changed,logout};
})();
