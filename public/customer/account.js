'use strict';
let section=new URLSearchParams(location.search).get('tab')==='favorites'?'favorites':'profile', accountBusy=false;
const customerClient=window.NexoraCustomerClient;
function favorites(){
 const ids=Cart.favorites();
 return ids.length?ids.map(id=>{const p=Catalog.getProduct(id);return `<div class="line"><a href="${productUrl(id)}"><img alt="" src="${esc(p.image)}"></a><div><a class="itemName" href="${productUrl(id)}">${esc(p.name)}</a><small>${price(p.price)}</small></div><button class="textBtn" data-unfav="${esc(id)}">إزالة</button></div>`;}).join(''):empty('مفضّلتك فارغة','احفظ المنتجات بالقلب أثناء تصفّح المتاجر.',shopUrl,'اكتشف المتاجر','heart');
}
function account(){
 const p=profile();
 if(!p){window.location.replace('auth.html');return;}
 const tabs=[['profile','ملفي الشخصي'],['addresses','دفتر العناوين'],['favorites','المفضلة']];
 let body='';
 if(section==='profile')body=`<form id="profile"><div class="fields">${field('name','اسم الحساب',p.name,'required minlength="2"')}${field('phone','رقم الهاتف',p.phone,'type="tel"')}${field('city','المدينة',p.city)}${field('area','المنطقة',p.area)}</div><button class="btn primary">حفظ التعديلات</button> <a class="btn" href="security.html">الأمان</a></form>`;
 if(section==='addresses')body=p.addresses.map((a,i)=>`<div class="pair address"><span>${esc(a)}</span><button class="textBtn" data-delete="${i}">إزالة</button></div>`).join('')+`<form id="address">${field('address','إضافة عنوان توصيل','','required minlength="4"')}<button class="btn primary">حفظ العنوان</button></form>`;
 if(section==='favorites')body='<p>المنتجات المحفوظة في حسابك.</p>'+favorites();
 app.innerHTML=`<div class="accountLayout"><aside class="panel accountNav"><i>${icon('person')}</i><h2>${esc(p.name)}</h2><small title="${esc(p.email)}">حساب NEXORA</small>${tabs.map(([k,l])=>`<button data-tab="${k}" ${k===section?'aria-current="page"':''}>${l}</button>`).join('')}<a href="orders.html">طلباتي ←</a><button data-logout>تسجيل الخروج</button></aside><section class="panel"><h2>${tabs.find(t=>t[0]===section)[1]}</h2>${body}</section></div>`;
}
async function updateProfile(data){
 const result=await customerClient.request('/customer/profile','PATCH',data);
 customerClient.state.user=result.user;
 account();
}
async function accountAction(action){
 if(accountBusy)return;
 accountBusy=true;
 const buttons=[...app.querySelectorAll('button')];buttons.forEach(b=>b.disabled=true);
 try{await action();}catch(error){message(error.message);}
 finally{buttons.forEach(b=>b.disabled=false);accountBusy=false;}
}
app.addEventListener('submit',event=>{
 event.preventDefault();
 const form=event.target;
 if(!form.reportValidity())return;
 const data=Object.fromEntries([...new FormData(form)].map(([k,v])=>[k,v.trim()]));
 accountAction(async()=>{
  if(form.id==='profile'){await updateProfile(data);message('تم حفظ معلومات الحساب.');}
  if(form.id==='address'){await updateProfile({addresses:[...new Set([...profile().addresses,data.address])]});message('تم حفظ العنوان.');}
 });
});
app.addEventListener('click',event=>{
 const b=event.target.closest('button');
 if(!b||accountBusy||!(b.dataset.tab||b.dataset.unfav||b.hasAttribute('data-delete')||b.hasAttribute('data-logout')))return;
 message();
 accountAction(async()=>{
  if(b.dataset.tab){section=b.dataset.tab;account();}
  else if(b.dataset.unfav){if(await Cart.toggleFavorite(b.dataset.unfav)===null)throw Error(Cart.lastMessage());account();}
  else if(b.hasAttribute('data-delete'))await updateProfile({addresses:profile().addresses.filter((_,i)=>i!==Number(b.dataset.delete))});
  else if(b.hasAttribute('data-logout'))await customerClient.logout();
 });
});
account();window.addEventListener('storage',()=>{if(section==='favorites'&&!accountBusy)account();});

window.addEventListener('nx:state',()=>{if(section==='favorites'&&!accountBusy)account();});
