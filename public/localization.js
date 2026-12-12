/* UI text only; source form values, identifiers, prices and business state are never rewritten. */
(() => {
 'use strict';
 const state=window.NexoraLocale;if(!state)return;
 const normalize=text=>text.replace(/\s+/g,' ').trim();
 const latinDigits=value=>value.replace(/[\u0660-\u0669\u06f0-\u06f9]/g,d=>String(d.charCodeAt(0)-(d<='\u0669'?0x0660:0x06f0))).replace(/\u066b/g,'.').replace(/\u066c/g,',');
 const dictionary=Object.fromEntries(Object.entries(state.strings||{}).filter(([key])=>!/^[\d\u0660-\u0669\u06f0-\u06f9.,\s]+$/.test(key)).map(([key,value])=>[latinDigits(key),value]));
 const escape=value=>value.replace(/[.*+?^${}()|[\]\\]/g,'\\$&');
 const keys=Object.keys(dictionary).filter(k=>dictionary[k]&&k.length>1).sort((a,b)=>b.length-a.length);
 const pattern=keys.length?new RegExp('(?<![\\p{L}\\p{M}])('+keys.map(escape).join('|')+')(?![\\p{L}\\p{M}])','gu'):null;
 let protectedPattern=null,sourceSignature='';
 function protectSources(){
  if(state.locale!=='en')return;
  const values=new Set(),seen=new Set();const fields=new Set(['name','description','city','area','address','notes','receiver','customer_name','customer_address','customer_city','customer_area']);
  function walk(value,depth=0){if(!value||typeof value!=='object'||seen.has(value)||depth>10)return;seen.add(value);for(const [key,item] of Object.entries(value)){if(['categories','colors','variants'].includes(key))continue;if(fields.has(key)&&typeof item==='string'&&/[ء-ي]/u.test(item)&&item.length>1&&item.length<3000)values.add(item);else if(key==='addresses'&&Array.isArray(item))item.forEach(v=>{if(typeof v==='string'&&v.length>1)values.add(v);});else if(item&&typeof item==='object')walk(item,depth+1);}}
  [window.NexoraPublicState,window.NexoraMapData,window.NexoraOrders,window.NexoraCustomerClient?.state,window.NexoraVendorClient?.state,window.NexoraAdminClient?.state,window.NexoraOwnerClient?.state,window.NexoraFulfillmentClient?.state].forEach(value=>walk(value));
  const names=[...values].sort((a,b)=>b.length-a.length).slice(0,4000),signature=names.join('\0');if(signature===sourceSignature)return;sourceSignature=signature;
  protectedPattern=names.length?new RegExp('(?<![\\p{L}\\p{M}])('+names.map(escape).join('|')+')(?![\\p{L}\\p{M}])','gu'):null;
 }
 function text(value,protect=true){
  if(!value)return value;
  if(state.locale!=='en')return latinDigits(value);
  const held=[];let result=protect&&protectedPattern?value.replace(protectedPattern,match=>{held.push(match);return '\uE000'+(held.length-1)+'\uE001';}):value;
  result=result.replace(/[٠-٩]/g,d=>String('٠١٢٣٤٥٦٧٨٩'.indexOf(d))).replaceAll('٫','.').replaceAll('٬',',').replaceAll('٪','%');
  const key=normalize(result);if(Object.hasOwn(dictionary,key))result=result.replace(/\S[\s\S]*\S|\S/u,dictionary[key]);else if(pattern)result=result.replace(pattern,key=>dictionary[key]);
  return latinDigits(result.replace(/\uE000(\d+)\uE001/g,(match,index)=>held[index]??match));
 }

 // Normalize visible digits in both languages without changing stored source values.
 const skip='script,style,textarea,input,code,pre';
 function translate(root=document.body){
  if(!root)return;
  const visit=node=>{
   if(node.parentElement?.closest(skip))return;
   const previous=node.nodeValue,next=node.parentElement?.closest('[data-no-localization]')?latinDigits(previous):text(previous);
   if(previous!==next)node.nodeValue=next;
  };
  if(root.nodeType===3){visit(root);return;}
  if(root.nodeType!==1||root.closest('script,style,textarea,code,pre'))return;
  const walker=document.createTreeWalker(root,NodeFilter.SHOW_TEXT);let node;while(node=walker.nextNode())visit(node);
  const elements=[root,...root.querySelectorAll('[placeholder],[title],[aria-label],[alt],input[type=submit],input[type=button],input[type=number],input[type=date],input[type=time],input[type=month],input[type=datetime-local]')];
  for(const element of elements){
   const convert=element.closest('[data-no-localization]')?latinDigits:text;
   for(const name of ['placeholder','title','aria-label','alt'])if(element.hasAttribute(name)){const prior=element.getAttribute(name),next=convert(prior);if(prior!==next)element.setAttribute(name,next);}
   if(element.matches('input[type=submit],input[type=button]'))element.value=convert(element.value);
   if(element.matches('input[type=number],input[type=date],input[type=time],input[type=month],input[type=datetime-local]')){element.lang='en-US';element.dir='ltr';}
  }
 }
 let csrf=state.csrf;
 async function change(locale){
  let response=await fetch('/language',{method:'POST',credentials:'same-origin',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({locale})});
  if(response.status===419){const token=await(await fetch('/auth/csrf',{headers:{Accept:'application/json'}})).json();csrf=token.csrf_token;return change(locale);}
  if(!response.ok)throw Error(text('تعذّر تغيير اللغة. أعد المحاولة.'));
  setTimeout(()=>location.reload(),matchMedia('(prefers-reduced-motion: reduce)').matches?0:650);
 }
 let dialog;
 const client=()=>window.NexoraOwnerClient||window.NexoraAdminClient||window.NexoraVendorClient;
 const prefix=()=>window.NexoraOwnerClient?'/owner/translations':window.NexoraAdminClient?'/admin/dashboard/translations':'/user/translations';
 async function open(group,id){
  if(dialog?.open)return;
  const response=await fetch(prefix()+'/'+encodeURIComponent(group)+'/'+encodeURIComponent(id),{headers:{Accept:'text/html'},credentials:'same-origin',cache:'no-store'});
  if(!response.ok)throw Error(text('تعذّر فتح الترجمة. حدّث الصفحة.'));
  dialog=document.createElement('dialog');dialog.className='content-translation-dialog';dialog.style.padding='clamp(16px, 3vw, 28px)';dialog.innerHTML=await response.text();document.body.append(dialog);translate(dialog);dialog.addEventListener('close',()=>dialog.remove(),{once:true});dialog.showModal();
 }
 function attach(){
  let group,id,head;
  const vendor=window.NexoraVendorClient,admin=window.NexoraAdminClient,owner=window.NexoraOwnerClient;
  if(vendor?.state.authenticated){
   if(document.querySelector('form[data-form=product]')&&typeof editorProduct!=='undefined'&&editorProduct&&vendor.state.abilities.includes('product.update')){group='products';id=editorProduct;head=document.querySelector('#drawer .dialog-head');}
   else if(document.querySelector('form[data-form=settings]')&&vendor.state.abilities.includes('store.configure')){group='stores';id=vendor.state.store.id;head=document.querySelector('#action');}
  }else if(admin?.state.authenticated&&admin.state.abilities.includes('store.update')){
   const form=document.querySelector('#panel form[data-form=store],#panel form[data-form=floor]');
   if(form&&typeof editing!=='undefined'&&editing){group=form.dataset.form==='floor'?'floors':'stores';id=editing;head=document.querySelector('#panel .dialog-head');}
  }else if(owner?.state.authenticated&&owner.state.abilities.includes('mall.update')){
   const form=document.querySelector('#mallForm'),match=form&&new URL(form.action).pathname.match(/^\/owner\/malls\/(\d+)$/);
   if(match){group='malls';id=match[1];head=document.querySelector('#sheet .heading');}
  }
  if(!head||head.querySelector('[data-translation-open]'))return;
  const button=document.createElement('button');button.type='button';button.className='btn light';button.dataset.translationOpen=group;button.dataset.record=id;button.textContent=text('ترجمة');button.title=text('ترجمة البيانات المحفوظة');
  const close=head.querySelector('button');if(close)head.insertBefore(button,close);else head.append(button);
 }
 document.addEventListener('click',async event=>{
  const target=event.target.closest('[data-language],[data-translation-open],[data-translation-close],[data-translation-suggest]');if(!target)return;
  if(target.hasAttribute('data-language')){if(target.dataset.language===state.locale)return;target.disabled=true;try{await change(target.dataset.language);}catch(error){target.disabled=false;alert(error.message);}return;}
  event.preventDefault();target.disabled=true;
  try{
   if(target.hasAttribute('data-translation-open'))await open(target.dataset.translationOpen,target.dataset.record);
   else if(target.hasAttribute('data-translation-close'))dialog.close();
   else {
    const form=target.closest('form'),message=form.querySelector('[data-translation-message]');message.textContent=text('جارٍ إنشاء اقتراح الترجمة…');
    const result=await client().request(form.dataset.endpoint+'/suggest','POST',{locale:'en',source_hash:form.elements.source_hash.value},false);
    for(const [key,value] of Object.entries(result.translations))form.elements['translations['+key+']'].value=value;
    message.textContent=text(result.message);
   }
  }catch(error){const message=dialog?.querySelector('[data-translation-message]');if(message)message.textContent=text(error.message);else alert(text(error.message));}finally{target.disabled=false;}
 });
 document.addEventListener('submit',async event=>{
  const form=event.target.closest('[data-translation-form]');if(!form)return;event.preventDefault();event.stopImmediatePropagation();const save=form.querySelector('[type=submit]');save.disabled=true;
  try{const fields={};for(const [key,value] of new FormData(form)){const match=key.match(/^translations\[(\w+)\]$/);if(match)fields[match[1]]=value;}
   await client().request(form.dataset.endpoint,'PUT',{locale:'en',source_hash:form.elements.source_hash.value,version:Number(form.elements.version.value),translations:fields},false);dialog.close();window.dispatchEvent(new Event('translations:saved'));
  }catch(error){form.querySelector('[data-translation-message]').textContent=text(error.message);}finally{save.disabled=false;}
 },true);
 if(state.locale==='en'){const originalAlert=window.alert,originalConfirm=window.confirm;window.alert=value=>originalAlert.call(window,text(String(value)));window.confirm=value=>originalConfirm.call(window,text(String(value)));}
 function ready(){
  protectSources();
  const switcher=document.querySelector('#languageSwitch');if(switcher){switcher.classList.toggle('is-english',state.locale==='en');switcher.querySelectorAll('[data-language]').forEach(button=>{const active=button.dataset.language===state.locale;button.classList.toggle('is-active',active);button.setAttribute('aria-pressed',String(active));});}
  translate();if(!document.documentElement.hasAttribute('data-content-title'))document.title=text(document.title);attach();
  const observer=new MutationObserver(records=>{observer.disconnect();protectSources();for(const record of records){if(record.type==='characterData'||record.type==='attributes')translate(record.target);else for(const node of record.addedNodes)translate(node);}if(!document.documentElement.hasAttribute('data-content-title'))document.title=text(document.title);attach();observer.observe(document.body,{subtree:true,childList:true,characterData:true,attributes:true,attributeFilter:['placeholder','title','aria-label','alt']});});observer.observe(document.body,{subtree:true,childList:true,characterData:true,attributes:true,attributeFilter:['placeholder','title','aria-label','alt']});
 }
 window.NexoraTranslation={open,text:value=>text(value,false),locale:state.locale};
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ready);else ready();
})();
