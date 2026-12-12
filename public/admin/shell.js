'use strict';
const M=window.MallAdminData,A=window.AdminMetrics,app=document.querySelector('#app'),panel=document.querySelector('#panel');
const titles={overview:'نظرة عامة',stores:'المتاجر',floors:'الطوابق والإشغال',orders:'الطلبات المركزية',contracts:'العقود والعمولات',finance:'التقارير المالية',promotions:'العروض والمحتوى',events:'مركز الإشعارات',settings:'إعدادات المول'};
const path={overview:'M3 3h7v8H3zM14 3h7v5h-7zM14 12h7v9h-7zM3 15h7v6H3z',stores:'M3 10l2-6h14l2 6M4 10v10h16V10M9 20v-6h6v6M3 10q2 4 5 0 2 4 4 0 3 4 5 0 2 4 4 0',floors:'m2 7 10-5 10 5-10 5zM2 12l10 5 10-5M2 17l10 5 10-5',orders:'m3 7 9-5 9 5v11l-9 5-9-5zm0 0 9 5 9-5m-9 5v11',contracts:'M5 2h10l4 4v16H5zM9 9h6M9 13h6M9 17h4',finance:'M3 20h18M5 17V9m6 8V4m6 13v-6',promotions:'M3 4h9l10 10-8 8L3 11zm5 4h.1',events:'M4 18h16l-2-4V9a6 6 0 0 0-12 0v5zM10 21h4',settings:'M3 6h18M3 12h18M3 18h18M8 3v6m8 0v6m-6 0v6',menu:'M3 5h18M3 12h18M3 19h18',exit:'M10 3H4v18h6m-2-9h13m-5-5 5 5-5 5',home:'m2 11 10-9 10 9M5 9v12h14V9',plus:'M12 4v16M4 12h16'};
const icon=k=>'<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="'+path[k]+'"/></svg>';
const esc=x=>String(x??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const n=x=>new Intl.NumberFormat('ar-SY-u-nu-latn',{maximumFractionDigits:2}).format(x),cash=c=>'<bdi>'+n(c/100)+' $</bdi>';
const home='<a class="brand" dir="ltr" aria-label="NEXORA، الرئيسية" href="../index.html">NEXORA<span>✦</span></a>';
const button=(label,act,id='',cls='')=>`<button type="button" class="btn ${cls}" data-act="${act}" data-id="${esc(id)}">${label}</button>`;
const field=(key,label,value='',attrs='')=>`<label class="field">${label}<input name="${key}" value="${esc(value)}" ${attrs}></label>`;
const select=(key,label,choices,value)=>`<label class="field">${label}<select name="${key}">${choices.map(([k,v])=>`<option value="${esc(k)}" ${String(k)===String(value)?'selected':''}>${esc(v)}</option>`).join('')}</select></label>`;
const tag=(label,color='')=>`<span class="tag ${color}">${esc(label)}</span>`;
const empty=(label,note='')=>`<div class="empty"><strong>${esc(label)}</strong><p>${esc(note)}</p></div>`;
const navlink=(k,label)=>`<a class="btn" href="#${k}">${label}</a>`;
const pages={},actions={},submits={},defaultFilter={q:'',store:'',status:'',from:'',to:'',category:''};
let s,tab,editing='',timer,revision;
const uid=()=>crypto.randomUUID?.()||[...crypto.getRandomValues(new Uint32Array(3))].map(x=>x.toString(16)).join('-');
const storeName=id=>s.stores.find(x=>x.id===id)?.name||id;

const catName=id=>(
  window.NexoraAdminClient?.state.authenticated
    ? (NexoraAdminClient.state.data?.categories||[])
    : NexoraMallData.categories
).find(c=>c.id===id)?.name||id;

const storeOptions=()=>s.stores.map(x=>[x.id,x.name]);
const filterKey=()=> 'nx.admin.filter.'+(NexoraAdminClient.state.mall?.id||'guest')+'.'+tab;
const getFilter=()=>{try{return {...defaultFilter,...JSON.parse(sessionStorage.getItem(filterKey())||'{}')};}catch{return {...defaultFilter};}};
const ability={overview:'mall.dashboard',stores:'store.view',floors:'store.view',orders:'order.view',contracts:'contract.manage',finance:'report.view',promotions:'store.view',events:'mall.dashboard',settings:'mall.dashboard'};
const canTab=k=>NexoraAdminClient.state.abilities.includes(ability[k]);
function notify(text){const el=document.querySelector('#toast');el.textContent=text;el.hidden=false;clearTimeout(timer);timer=setTimeout(()=>el.hidden=true,3200);}
function error(e){const loginError=document.querySelector('.panda-login .panda-error');if(loginError){loginError.textContent=e.message;loginError.hidden=false;return;}if(panel.open){const el=panel.querySelector('[role=alert]');if(el){el.textContent=e.message;return;}}notify(e.message);}
function modal(title,body,form='',id=''){
  editing=id;revision=s.d.revision;
  const heading=`<div class="dialog-head"><h2 id="panel-title">${esc(title)}</h2>${button('إغلاق','close')}</div>`;
  document.querySelector('#panel-body').innerHTML=heading+(form?`<form data-form="${form}">${body}<p role="alert"></p><div class="actions"><button class="btn primary">حفظ</button>${button('إلغاء','close')}</div></form>`:body+'<p role="alert"></p>');
  if(!panel.open)panel.showModal();
}
async function commit(edit){await M.save(panel.open?revision:s.d.revision,edit);sessionStorage.setItem('nx.admin.notice','حُفظ التحديث');location.reload();}
function filters(fields){return `<form data-form="filter" class="filters">${fields}<button class="btn primary">تطبيق</button>${button('مسح','reset')}</form>`;}
function entry(){
 app.innerHTML=document.querySelector('#adminLoginTemplate').innerHTML;
 window.mountPandaLogin?.();
 const message=NexoraAdminClient.state.status;
 if(message){const error=app.querySelector('.panda-error');error.textContent=message;error.hidden=false;}
}
function render(){
 tab=Object.hasOwn(titles,location.hash.slice(1))?location.hash.slice(1):'overview';
 try{
 if(!NexoraAdminClient.state.authenticated){entry();return;}
 if(!canTab(tab)){app.innerHTML='<main class="problem"><h1>لا تملك صلاحية عرض هذا القسم.</h1><a class="btn" href="#overview">العودة للنظرة العامة</a></main>';return;}
 window.unmountPandaLogin?.();
 s=A.snapshot();
 const count=s.d.settings.alerts?A.events(s).filter(e=>e.unread!==false).length:0;
 app.innerHTML=`<aside class="rail"><div>${home}<small class="rail-caption">إدارة المول</small></div><nav aria-label="أقسام الإدارة">${Object.entries(titles).filter(([k])=>canTab(k)).map(([k,t],i)=>`<a style="--i:${i}" href="#${k}" ${k===tab?'aria-current="page"':''}>${icon(k)}${t}${k==='events'&&count?'<b>'+n(count)+'</b>':''}</a>`).join('')}</nav><div class="rail-foot"><a href="../index.html">${icon('home')}العودة للرئيسية</a>${button(icon('exit')+' خروج','logout','','rail-btn')}</div></aside><button class="shade" data-act="menu" aria-label="إغلاق القائمة"></button><main id="main" class="workspace"><header><div><button class="btn mobile" data-act="menu" aria-label="قائمة الإدارة" aria-expanded="false">${icon('menu')}</button><b data-no-localization>${esc(s.d.settings.name)}</b><span>/</span> الإدارة المركزية</div><a class="bell" href="#events" aria-label="الإشعارات">${icon('events')}${count?'<b>'+n(count)+'</b>':''}</a></header><div class="content"><div class="page-head"><div><small data-no-localization>${(window.NexoraTranslation?.text(tab==='overview'?'غرفة العمليات':'إدارة')||(tab==='overview'?'غرفة العمليات':'إدارة'))+(tab==='overview'?'':' '+esc(s.d.settings.name))}</small><h1>${titles[tab]}</h1></div><div id="action"></div></div><div id="section"></div></div></main>`;
 document.querySelector('#section').innerHTML=pages[tab]();document.title=titles[tab]+' | إدارة NEXORA';
 if(tab==='settings'){
  const save=app.querySelector('form[data-form=settings] > button');
  const security=document.createElement('a');security.className='btn';security.href='/admin/security.html';security.textContent='الأمان';save.after(document.createTextNode(' '),security);
 }
 if(!matchMedia('(prefers-reduced-motion:reduce)').matches)for(const el of app.querySelectorAll('[data-value]')){
   const v=Number(el.dataset.value),start=performance.now();function tick(t){const f=Math.min(1,(t-start)/420);el.textContent=n(Math.round(v*(1-(1-f)**3))/(el.dataset.money?100:1));if(f<1&&el.isConnected)requestAnimationFrame(tick);}requestAnimationFrame(tick);
 }
 const notice=sessionStorage.getItem('nx.admin.notice');if(notice){notify(notice);sessionStorage.removeItem('nx.admin.notice');}
 }catch(e){app.innerHTML=`<main class="problem"><h1>تعذّر فتح لوحة الإدارة</h1><p>${esc(e.message)}</p>${button('إعادة التحميل','refresh')}<a class="btn" href="../index.html">العودة للرئيسية</a></main>`;}
}
function topAction(html){document.querySelector('#action').innerHTML=html;}
actions.close=()=>panel.close();actions.refresh=()=>location.reload();
actions.menu=()=>{const open=document.body.classList.toggle('menu-open');document.querySelector('.mobile')?.setAttribute('aria-expanded',String(open));};
actions.logout=()=>NexoraAdminClient.logout();
actions.reset=()=>{sessionStorage.removeItem(filterKey());render();};
submits.login=async d=>{
 const password=document.querySelector('#password');
 try{
  const result=await NexoraAdminClient.request('/auth/admin/login','POST',{email:d.username.trim(),password:d.password});
  if(!result.two_factor_required)NexoraAdminClient.changed();
  NexoraAdminClient.go(result.two_factor_required?'/admin/two-factor-challenge.html':result.redirect_url);
 }finally{password.value='';}
};
submits.filter=d=>{if(d.from&&d.to&&d.from>d.to)throw Error('تاريخ النهاية يسبق البداية.');sessionStorage.setItem(filterKey(),JSON.stringify(d));render();};
document.addEventListener('click',async e=>{const b=e.target.closest('[data-act]');if(b)try{await actions[b.dataset.act]?.(b.dataset.id);}catch(err){error(err);}});
document.addEventListener('submit',async e=>{const f=e.target;if(!f.dataset.form)return;e.preventDefault();const b=e.submitter;if(b)b.disabled=true;try{await submits[f.dataset.form](Object.fromEntries([...new FormData(f)].map(([k,v])=>[k,
typeof v==='string' && f.elements[k]?.type!=='password'?v.trim():v
])));}catch(err){error(err);}finally{if(b)b.disabled=false;}});
window.addEventListener('hashchange',()=>{if(panel.open)panel.close();document.body.classList.remove('menu-open');render();scrollTo(0,0);});
window.addEventListener('storage',e=>{if(e.key===M.key){if(panel.open)notify('تغيّر سجل الإدارة في تبويب آخر.');else location.reload();}else if(e.key==='nexora.phase4.orders'&&!panel.open)render();});
window.addEventListener('vendor:refresh',()=>{if(!panel.open)render();});
window.addEventListener('DOMContentLoaded',render);
document.addEventListener('keydown',e=>{if(e.key==='Escape')document.body.classList.remove('menu-open');});

window.addEventListener("focus",async()=>{if(!NexoraAdminClient.state.authenticated||!NexoraAdminClient.state.abilities.includes("order.view"))return;try{const result=await NexoraAdminClient.request("/admin/dashboard/orders");NexoraAdminClient.state.data.orders=result.orders;if(!panel.open)render();}catch(e){error(e);}});

window.addEventListener('portal:notices-changed',()=>{if(NexoraAdminClient.state.authenticated&&!panel.open&&!document.querySelector('form:focus-within'))render();});
