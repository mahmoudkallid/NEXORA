(() => {
 'use strict';
 const {state,request,go,changed}=NexoraFulfillmentClient;
 const form=document.querySelector('#adminSecurity, #adminChallenge'),error=document.querySelector('#adminError'),button=document.querySelector('#adminSubmit');
 let phase=state.mode==='setup'?'enable':state.mode==='security'?'regenerate':'challenge',busy=false,codes=[];
 const clear=()=>form.querySelectorAll('input[type=password], input[autocomplete=one-time-code]').forEach(input=>input.value='');
 const showCodes=values=>{
  codes=values;const list=document.querySelector('#adminRecoveryList');list.replaceChildren();
  for(const value of values){const li=document.createElement('li'),code=document.createElement('code');code.textContent=value;li.append(code);list.append(li);}
  form.hidden=true;document.querySelector('#adminRecovery').hidden=false;
 };
 form.addEventListener('submit',async event=>{
  event.preventDefault();if(busy||!form.reportValidity())return;
  busy=true;button.disabled=true;error.textContent='';
  try{
   if(phase==='challenge'){
    const data={};if(!form.elements.code.disabled)data.code=form.elements.code.value.trim();else data.recovery_code=form.elements.recovery_code.value.trim();
    const result=await request('/auth/fulfillment/two-factor-challenge','POST',data);changed();go(result.redirect_url);
   }else if(phase==='enable'){
    const result=await request('/auth/fulfillment/two-factor','POST',{password:form.elements.password.value});
    document.querySelector('#adminQr').innerHTML=result.qr_code;document.querySelector('#adminQr').hidden=false;
    document.querySelector('#adminPasswordGroup').hidden=true;form.elements.password.disabled=true;
    document.querySelector('#adminCodeGroup').hidden=false;form.elements.code.disabled=false;document.querySelector('#adminScanHint').hidden=false;
    button.textContent='تأكيد التفعيل';phase='confirm';form.elements.code.focus();
   }else if(phase==='confirm'){
    const result=await request('/auth/fulfillment/two-factor/confirm','POST',{code:form.elements.code.value.trim()});showCodes(result.recovery_codes);changed();
   }else{
    const result=await request('/auth/fulfillment/two-factor/recovery-codes','POST',{password:form.elements.password.value});showCodes(result.recovery_codes);
   }
  }catch(failure){error.textContent=failure.message;}
  finally{clear();busy=false;button.disabled=false;}
 });
 document.querySelector('#adminDisable')?.addEventListener('click',async event=>{
  if(busy||!form.elements.password.reportValidity())return;
  busy=true;button.disabled=true;event.target.disabled=true;error.textContent='';
  try{await request('/auth/fulfillment/two-factor','DELETE',{password:form.elements.password.value});go('/fulfillment/dashboard');}
  catch(failure){error.textContent=failure.message;}
  finally{clear();busy=false;button.disabled=false;event.target.disabled=false;}
 });
 document.querySelector('#adminUseRecovery')?.addEventListener('click',event=>{
  clear();const recovery=form.elements.recovery_code.disabled;
  form.elements.code.disabled=recovery;form.elements.recovery_code.disabled=!recovery;
  document.querySelector('#adminTotpGroup').hidden=recovery;document.querySelector('#adminRecoveryGroup').hidden=!recovery;
  event.target.textContent=recovery?'استخدام رمز التطبيق':'استخدام كود استرداد';
 });
 document.querySelector('#adminDownload')?.addEventListener('click',()=>{
  if(!codes.length)return;
  const url=URL.createObjectURL(new Blob(['NEXORA fulfillment recovery codes\n\n'+codes.join('\n')],{type:'text/plain;charset=utf-8'}));
  const a=document.createElement('a');a.href=url;a.download='nexora-fulfillment-recovery-codes.txt';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
 });
 error.textContent=state.status||'';
})();
