'use strict';
const V=window.VendorData,L=window.VendorOrders,root=document.querySelector('#shell'),dialog=document.querySelector('#drawer');
const nav={overview:'نظرة عامة',products:'المنتجات',inventory:'المخزون',orders:'طلبات المتجر',offers:'العروض',wallet:'المحفظة',settings:'إعدادات المتجر'};
const paths={overview:'M3 3h7v8H3zM14 3h7v5h-7zM14 12h7v9h-7zM3 15h7v6H3z',products:'m3 7 9-5 9 5v10l-9 5-9-5zm0 0 9 5 9-5m-9 5v10',inventory:'M3 4h18v5H3zM5 9v11h14V9m-10 4h6',orders:'M5 3h14v18l-3-2-4 2-4-2-3 2zM8 8h8M8 12h6',offers:'M3 4h9l10 10-8 8L3 11zm5 4h.1',wallet:'M3 6h16v4M3 6l13-4v4M3 6v14h18V9H5m16 4h-6v4h6',settings:'m12 3 3 2 4 1 1 4 1 3-2 3-1 4-4 1-3 1-3-2-4-1-1-4-1-3 2-3 1-4 4-1zM15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0',home:'m3 10 9-7 9 7v11H3zM9 21v-7h6v7',store:'M3 9l2-6h14l2 6M3 9q2 5 5 0 4 5 8 0 3 5 5 0M5 11v10h14V11m-9 10v-6h4v6',menu:'M3 5h18M3 12h18M3 19h18',arrow:'M20 12H4m6-6-6 6 6 6',plus:'M12 4v16M4 12h16',exit:'M10 4H4v16h6m-1-8h12m-5-5 5 5-5 5',search:'M16 16l5 5M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0',check:'m4 12 5 5L20 6',clock:'M12 7v6l4 2M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0'};
const ic=n=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'+paths[n]+'"/></svg>';
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const nf=new Intl.NumberFormat('ar-SY-u-nu-latn',{maximumFractionDigits:2}),num=n=>nf.format(n),money=n=>'<bdi>'+num(n)+' $</bdi>';
const date=s=>new Date(s).toLocaleDateString('ar-SY-u-nu-latn',{day:'numeric',month:'short',year:'numeric'});
const pic=s=>s?.startsWith('parallax-shoes/')?'../mall/'+s:s;
const img=(src,cls='',alt='')=>'<img class="'+cls+'" src="'+esc(pic(src))+'" alt="'+esc(alt)+'">';
const brand='<a class="brand" dir="ltr" href="../index.html" title="العودة إلى الرئيسية" aria-label="NEXORA — العودة إلى الصفحة الرئيسية">NEXORA<span>✦</span></a>';
const btn=(label,action,id='',cls='')=>`<button type="button" class="btn ${cls}" data-act="${action}" data-id="${esc(id)}">${label}</button>`;
const field=(name,label,value='',attrs='')=>`<label class="field">${label}<input name="${name}" value="${esc(value)}" ${attrs}></label>`;
const option=(value,label,selected)=>`<option value="${esc(value)}" ${value===selected?'selected':''}>${esc(label)}</option>`;
const blank=(title,desc,icon='orders')=>`<div class="empty">${ic(icon)}<strong>${title}</strong><p>${desc}</p></div>`;
const tag=(label,style='')=>'<span class="tag '+style+'">'+esc(label)+'</span>';
const dayKey=d=>[d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');
const vendorTabAbility={overview:'vendor.dashboard',products:'product.view',inventory:'product.view',orders:'suborder.view',offers:'offer.manage',wallet:'wallet.view',settings:'vendor.dashboard'};
const selectedPage=()=>Object.hasOwn(nav,location.hash.slice(1))?location.hash.slice(1):'overview';
const handlers={},forms={},screens={};
let storeId,store,db,products,orders,tab,toastTimer,revision,period=7;
function toast(s){const el=document.querySelector('#toast');el.hidden=false;el.textContent=s;clearTimeout(toastTimer);toastTimer=setTimeout(()=>el.hidden=true,4000);}
function issue(error){const txt=error.message||'تعذّر تنفيذ العملية.';if(dialog.open){const el=dialog.querySelector('[role=alert]');if(el){el.textContent=txt;return;}}toast(txt);}
function modal(title,body,form='',footer=''){
 revision=db.revision;
 const markup=`<div class="dialog-head"><h2 id="dialog-title">${esc(title)}</h2>${btn('×','close','','quiet')}</div>`;
 document.querySelector('#dialog-body').innerHTML=markup+(form?`<form data-form="${form}">${body}<p role="alert"></p><div class="form-actions"><button class="btn primary">حفظ</button>${btn('إلغاء','close')}${footer}</div></form>`:body+'<p role="alert"></p>');
 if(!dialog.open)dialog.showModal();
}
async function mutate(edit,revised=revision){
 const requested=storeId;
 await V.write(requested,d=>{if(L.current()!==requested)throw Error('تغيّرت جلسة المتجر.');edit(d);},revised);
 if(dialog.open)dialog.close();render();toast('حُفظت التغييرات');
}
function showEntry(){
 root.innerHTML=document.querySelector('#vendorLoginTemplate').innerHTML;
 if(NexoraVendorClient.state.status)toast(NexoraVendorClient.state.status);
}

function render(){
 if(!NexoraVendorClient.state.authenticated){showEntry();return;}
 storeId=L.current();tab=selectedPage();
 if(!NexoraVendorClient.state.abilities.includes(vendorTabAbility[tab])){root.innerHTML='<main class=problem><h1>لا تملك صلاحية عرض هذا القسم.</h1><a class=btn href="#overview">العودة للنظرة العامة</a></main>';return;}
 if(!V.original.getStore(storeId)){showEntry();return;}
 try{db=V.load(storeId);store=V.settings(V.original.getStore(storeId),db);products=V.inventory(storeId,db);orders=L.rows();}
 catch(e){root.innerHTML=`<main class="problem"><h1>تعذّر فتح لوحة المتجر</h1><p>${esc(e.message)}</p>${btn('تغيير المتجر','logout')}${btn('إعادة المحاولة','refresh')}</main>`;return;}
 const name=NexoraVendorClient.state.user.name;
 root.innerHTML=`<aside class="rail" id="rail">${brand}<div class="identity" data-no-localization>${store.logo?img(store.logo,'logo'): '<b class="monogram">'+esc(store.monogram)+'</b>'}<div><strong data-no-localization>${esc(store.name)}</strong><small>${esc(store.mallName)}</small></div></div><nav aria-label="أقسام لوحة التاجر">${Object.entries(nav).filter(([k])=>NexoraVendorClient.state.abilities.includes(vendorTabAbility[k])).map(([k,v],i)=>`<a style="--i:${i}" href="#${k}" ${k===tab?'aria-current="page"':''}>${ic(k)} ${v}${k==='orders'&&orders.some(g=>!g.status)?'<b>'+num(orders.filter(g=>!g.status).length)+'</b>':''}</a>`).join('')}</nav><div class="rail-foot"><a href="../mall/store.html?id=${storeId}">${ic('store')} عرض واجهة المتجر</a>${btn(ic('exit')+' تسجيل الخروج','logout','','rail-btn')}</div></aside><button class="shade" aria-label="إغلاق القائمة" data-act="menu"></button><main id="main" class="workspace ${store.compact==='yes'?'compact':''}"><header><div>${btn(ic('menu'),'menu','','mobile')} مساحة التاجر <span>/</span> <b>${nav[tab]}</b></div><div class="header-utilities"><a class="return-home" href="../index.html" title="العودة إلى الصفحة الرئيسية لموقع NEXORA">${ic('home')}<span class="home-label">العودة للرئيسية</span><span class="home-short">الرئيسية</span></a><time>${date(Date.now())}</time></div></header><div class="content"><div class="page-head"><div><small>${tab==='overview'?'مرحباً، '+esc(name):esc(store.name)}</small><h1>${tab==='overview'?'أداء المتجر':nav[tab]}</h1></div><div id="action"></div></div><div id="section"></div></div></main>`;
 document.querySelector('#section').innerHTML=screens[tab]();
 if(tab==='settings'){const save=root.querySelector('form[data-form=settings] > button');const security=document.createElement('a');security.className='btn';security.href='/vendor/security.html';security.textContent='الأمان';save.after(document.createTextNode(' '),security);}
 const notice=sessionStorage.getItem('nx.vendor.notice');if(notice){toast(notice);sessionStorage.removeItem('nx.vendor.notice');}
 document.title=nav[tab]+' | NEXORA';if(!matchMedia('(prefers-reduced-motion: reduce)').matches)animate();
}
function animate(){
 for(const el of root.querySelectorAll('[data-count]')){const end=Number(el.dataset.count),start=performance.now();function frame(now){const t=Math.min(1,(now-start)/480);el.textContent=num((el.hasAttribute("data-cash")?V.round:Math.round)(end*(1-(1-t)**3)));if(t<1&&el.isConnected)requestAnimationFrame(frame);}requestAnimationFrame(frame);}
}
function action(html){document.querySelector('#action').innerHTML=html;}
handlers.close=()=>dialog.close();handlers.refresh=render;
handlers.menu=()=>document.body.classList.toggle('menu-open');
handlers.toggleVendorPassword=(_,button)=>{
 const input=document.querySelector('#vendor-password');if(!input)return;
 const show=input.type==='password';input.type=show?'text':'password';
 button.setAttribute('aria-pressed',String(show));
 button.setAttribute('aria-label',show?'إخفاء كلمة المرور':'إظهار كلمة المرور');
 button.title=show?'إخفاء كلمة المرور':'إظهار كلمة المرور';
};
handlers.logout=()=>NexoraVendorClient.logout();
forms.login=async(form,data)=>{
 try{
  const result=await NexoraVendorClient.request('/auth/vendor/login','POST',{email:data.merchant.trim(),password:data.password});
  if(!result.two_factor_required)NexoraVendorClient.changed();
  NexoraVendorClient.go(result.two_factor_required?'/vendor/two-factor-challenge.html':result.redirect_url);
 }finally{form.elements.password.value='';}
};

document.addEventListener('click',async e=>{const b=e.target.closest('[data-act]');if(!b)return;try{await handlers[b.dataset.act]?.(b.dataset.id,b);}catch(err){issue(err);}});
document.addEventListener('submit',async e=>{if(!e.target.dataset.form)return;e.preventDefault();const form=e.target,b=e.submitter;if(b)b.disabled=true;try{await forms[form.dataset.form](form,Object.fromEntries(new FormData(form)));}catch(err){issue(err);}finally{if(b)b.disabled=false;}});
window.addEventListener('hashchange',()=>{document.body.classList.remove('menu-open');if(dialog.open)dialog.close();render();window.scrollTo(0,0);});
window.addEventListener('storage',e=>{if(e.key==='nexora.phase4.orders'&&!dialog.open)render();});
window.addEventListener('vendor:refresh',()=>{if(!dialog.open)render();});
window.addEventListener('DOMContentLoaded',render);
document.addEventListener('keydown',e=>{if(e.key==='Escape')document.body.classList.remove('menu-open');});

window.addEventListener("vendor:refresh",()=>{if(!dialog.open)render();});
window.addEventListener("focus",()=>{if(window.NexoraVendorClient?.state.authenticated&&NexoraVendorClient.state.abilities.includes("suborder.view"))L.refresh().catch(issue);});
