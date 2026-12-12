/* Private persisted notifications. No external service or browser prototype identities. */
(() => {
 'use strict';
 const config=window.NexoraNoticeState;if(!config)return;
 const state={items:[],unread:0,cursor:0,version:'',moreBefore:null};let busy=false,loaded=false,noticeDialog;
 const escape=value=>String(value??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 function client(){return ({admin:window.NexoraAdminClient,vendor:window.NexoraVendorClient,customer:window.NexoraCustomerClient,owner:window.NexoraOwnerClient,fulfillment:window.NexoraFulfillmentClient})[config.portal];}
 function link(item){const url=new URL(item.destination,location.origin);return url.origin===location.origin?url.pathname+url.search+url.hash:'#';}
 function html(){
  return '<h2>الإشعارات</h2>'+(state.items.length?'<div class="actions"><button type="button" class="btn light" data-notice-all>قراءة الكل حتى الآن</button></div>':'')+state.items.map(item=>'<article class="'+(config.portal==='admin'?'record':config.portal==='vendor'?'item-row':'line')+'"><div class="grow"><strong>'+escape(item.title)+(item.unread?' · جديد':'')+'</strong><small>'+escape(item.message)+' · '+escape(new Date(item.createdAt).toLocaleString('ar-SY-u-nu-latn'))+'</small></div><a class="btn" href="'+escape(link(item))+'" data-notice-open="'+item.id+'">فتح</a></article>').join('')+(state.items.length?'':'<p>لا توجد إشعارات محفوظة بعد.</p>')+(state.moreBefore?'<button type="button" class="btn light" data-notice-more>المزيد</button>':'');
 }
 function attach(){
  if(!['vendor','customer'].includes(config.portal)||!state.items.length)return;
  const form=document.querySelector(config.portal==='vendor'?'form[data-form=settings]':'#profile');if(!form||form.querySelector('[data-notice-centre]'))return;
  const save=form.querySelector('button.primary,button[type=submit]');if(!save)return;
  const button=document.createElement('button');button.type='button';button.className='btn';button.dataset.noticeCentre='';button.textContent='الإشعارات';button.title=state.unread+' غير مقروء';
  const security=[...form.querySelectorAll('a')].find(a=>a.href.includes('/security.html'));(security||save).after(document.createTextNode(' '),button);
 }
 function repaint(){attach();if(noticeDialog?.open){const container=noticeDialog.querySelector('[data-notice-content]');if(container)container.innerHTML=html();}window.dispatchEvent(new Event('portal:notices-changed'));}
 async function refresh(force=false){
  if(busy)return;busy=true;
  try{const result=await client().request(config.endpoint+(!force&&state.version?'?version='+state.version:''));if(!result.unchanged){const prior=state.cursor;Object.assign(state,result);repaint();if(loaded&&state.cursor>prior&&!document.querySelector('dialog[open],form:focus-within')){const toast=document.querySelector('#toast,#notice');if(toast){toast.hidden=false;toast.textContent=state.items[0]?.title||'إشعار جديد';toast.classList.add(toast.id==='notice'?'show':'visible');setTimeout(()=>{toast.classList.remove('visible','show');toast.textContent='';},4500);}}}loaded=true;}catch(error){if(![401,403,423,429].includes(error.status))console.debug('Notifications will retry on the next visible poll.');}finally{busy=false;}
 }
 async function open(){
  if(document.querySelector('dialog[open]'))return;await refresh(true);
  const existing=config.portal==='vendor'?document.querySelector('#drawer'):config.portal==='admin'?document.querySelector('#panel'):null;
  noticeDialog=existing||document.createElement('dialog');const body=existing?.querySelector(config.portal==='vendor'?'#dialog-body':'#panel-body')||noticeDialog;
  body.innerHTML='<div class="dialog-head"><h2>مركز الإشعارات</h2><button type="button" class="btn light" data-notice-close>إغلاق</button></div><div data-notice-content>'+html()+'</div><p role="alert"></p>';
  if(!existing){document.body.append(noticeDialog);noticeDialog.addEventListener('close',()=>noticeDialog.remove(),{once:true});}noticeDialog.showModal();
 }
 document.addEventListener('click',async event=>{
  const target=event.target.closest('[data-notice-centre],[data-notice-close],[data-notice-open],[data-notice-all],[data-notice-more]');if(!target)return;
  event.preventDefault();target.disabled=true;
  try{
   if(target.hasAttribute('data-notice-centre'))await open();
   else if(target.hasAttribute('data-notice-close'))noticeDialog?.close();
   else if(target.hasAttribute('data-notice-all')){await client().request(config.endpoint+'/read-all','POST',{cursor:state.cursor},false);await refresh(true);}
   else if(target.hasAttribute('data-notice-more')){const result=await client().request(config.endpoint+'?before='+state.moreBefore);state.items.push(...result.items);state.moreBefore=result.moreBefore;repaint();}
   else {const item=state.items.find(n=>n.id===Number(target.dataset.noticeOpen));if(!item)return;await client().request(config.endpoint+'/'+item.id+'/read','POST',{},false);const destination=link(item);noticeDialog?.close();if(destination!=='#'){location.assign(destination);if(new URL(destination,location.origin).pathname===location.pathname)location.reload();}}
  }catch(error){const box=noticeDialog?.querySelector('[role=alert]');if(box)box.textContent=error.message;if(error.status===419)await client().request('/auth/csrf').catch(()=>{});}finally{target.disabled=false;}
 });
 const observer=new MutationObserver(()=>attach());observer.observe(document.documentElement,{childList:true,subtree:true});
 window.NexoraNotices={state,refresh,html,open};
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',()=>refresh());else refresh();
 setInterval(()=>{if(document.visibilityState==='visible')refresh();},12000);
 window.addEventListener('focus',()=>refresh());
})();
