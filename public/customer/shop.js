'use strict';
const steps=['مراجعة المنتجات','بيانات الزبون','طريقة الاستلام','تأكيد الطلب'];
const draftKey='draft.'+owner();
let d={name:'',phone:'',city:'',area:'',address:'',notes:'',method:'pickup',step:0,token:uid()};
if(page==='checkout'){
  const p=profile(), stored=saved(draftKey,{},sessionStorage);
  Object.assign(d,{name:p?.name||'',phone:p?.phone||'',city:p?.city||'',area:p?.area||'',address:p?.addresses[0]||''},stored);
  for(const key of ['name','phone','city','area','address','notes']) if(typeof d[key]!=='string')d[key]='';
  if(!['pickup','delivery'].includes(d.method))d.method='pickup';
  if(typeof d.token!=='string'||!d.token)d.token=uid();
  if(!Number.isInteger(d.step)||d.step<0||d.step>3)d.step=0;
}
let reviewed='',busy=false,quote=null;
const sqlCheckout=Cart.isServer===true;
function selectedGroups(){
 const groups=snapshot();if(!sqlCheckout)return groups;
 const ids=[...new Set(groups.map(g=>String(g.mallId)))];
 if(!ids.includes(String(d.mallId)))d.mallId=ids[0];
 return groups.filter(g=>String(g.mallId)===String(d.mallId));
}
async function reviewQuote(){
 if(!sqlCheckout)return;
 quote=await NexoraOrderClient.quote(d.mallId,d.method);reviewed=quote;
}
const keep=()=>save(draftKey,d,sessionStorage);
function cartPage(){
 const groups=snapshot();
 app.innerHTML=groups.length?`<div class="layout"><div>${groupsView(groups,true)}<div class="actions">${link('متابعة التسوق',shopUrl)}<button data-clear class="textBtn">إفراغ السلة</button></div></div>${summary(totals(groups),' <a class="btn primary" href="checkout.html">متابعة إتمام الطلب ←</a>')}</div><dialog><h2>إفراغ السلة؟</h2><p>ستُزال جميع المنتجات التي اخترتها.</p><form method="dialog" class="actions"><button class="btn" autofocus>الاحتفاظ بالمنتجات</button><button class="btn primary" data-confirm-clear>إفراغ السلة</button></form></dialog>`:empty('سلتك بانتظار اختياراتك','اجمع منتجاتك من متاجر مختلفة، ثم استلمها بطلب واحد.');
}
function checkout(){
 const selected=selectedGroups(),groups=sqlCheckout&&d.step===3&&quote?quote.groups:selected;
 if(!groups.length){app.innerHTML=empty('السلة فارغة','أضف منتجات قبل الانتقال إلى إتمام الطلب.');return;}
 const dataFields=field('name','الاسم الكامل',d.name,'autocomplete="name"')+field('phone','رقم الهاتف',d.phone,'type="tel" autocomplete="tel"')+field('city','المدينة',d.city)+field('area','المنطقة',d.area)+field('notes','ملاحظات إضافية (اختياري)',d.notes);
 const amount=sqlCheckout&&d.step===3&&quote?quote:totals(groups,d.method);
 const mall=groups[0]?.mallName||'المول';
 const choices=['pickup','delivery'].map((m,i)=>`<label class="choice"><input type="radio" name="method" value="${m}" ${d.method===m?'checked':''}>${icon(i?'truck':'store')}<span><strong>${methodName(m)}</strong><small>${sqlCheckout?(i?'رسوم التوصيل '+num(totals(groups,'delivery').delivery)+' $':'نقطة التجميع المركزية · '+esc(mall)):(i?'رسوم توضيحية قدرها 3 $':'نقطة التجميع المركزية · مول الحمرا')}</small></span></label>`).join('');
 const addresses=profile()?.addresses||[];
 const destination=d.method==='delivery'?field('address','عنوان التوصيل بالتفصيل',d.address,'list="addresses"')+'<datalist id="addresses">'+addresses.map(a=>'<option value="'+esc(a)+'"></option>').join('')+'</datalist>':'';
 const details=`<div class="review"><strong>${esc(d.name)}</strong><span><bdi>${esc(d.phone)}</bdi> · ${esc(d.city)}، ${esc(d.area)}</span><span>${methodName(d.method)} · ${d.method==='delivery'?esc(d.address):'نقطة التجميع المركزية'}</span>${d.notes?'<small>'+esc(d.notes)+'</small>':''}<small>الدفع عند الاستلام${sqlCheckout?'':' — تجريبي'}</small></div>`;
 const malls=[...new Map(snapshot().map(g=>[g.mallId,g.mallName])).entries()];
 const picker=sqlCheckout&&malls.length>1?'<label class="field">مول هذا الطلب<select name="mallId">'+malls.map(([id,name])=>'<option value="'+esc(id)+'" '+(String(id)===String(d.mallId)?'selected':'')+'>'+esc(name)+'</option>').join('')+'</select></label><p>الطلب لمتاجر مول واحد. تبقى منتجات المولات الأخرى في السلة لطلب لاحق.</p>':'';
 const views=[picker+groupsView(groups),'<div class="fields">'+dataFields+'</div>',choices+destination,details+groupsView(groups)];
 if(d.step===3&&!sqlCheckout)reviewed=JSON.stringify(groups);
 app.innerHTML=`<ol class="steps">${steps.map((s,i)=>`<li class="${i===d.step?'active':i<d.step?'done':''}" ${i===d.step?'aria-current="step"':''}><b>${i<d.step?'✓':num(i+1)}</b>${s}</li>`).join('')}</ol><div class="layout"><form id="checkout" novalidate class="panel stage"><h2>${steps[d.step]}</h2>${views[d.step]}<p id="error" role="alert"></p><div class="actions"><button type="submit" class="btn primary" ${sqlCheckout&&d.step===3&&!quote?'disabled':''}>${d.step===3?(sqlCheckout?'تأكيد الطلب · ':'تأكيد الطلب التجريبي · ')+price(amount.total):'التالي ←'}</button>${d.step?'<button type="button" data-back class="btn">السابق</button>':link('تعديل السلة','cart.html')}</div></form>${summary(amount,'',d.method)}</div>`;
}
function validate(){
 const errors={name:['أدخل الاسم الكامل.',d.name.trim().split(/\s+/).length>=2],phone:['أدخل رقم هاتف صحيحاً من 7 إلى 15 رقماً.',/^\+?[0-9٠-٩۰-۹]{7,15}$/.test(d.phone.replace(/[\s()-]/g,''))],city:['أدخل المدينة.',d.city.trim()],area:['أدخل المنطقة.',d.area.trim()],address:['أدخل عنوان التوصيل بالتفصيل.',d.method!=='delivery'||d.address.trim().length>=4]};
 for(const [k,[msg,ok]] of Object.entries(errors)){
  const step=k==='address'?2:1;
  if(!ok&&(d.step===step||d.step===3)){d.step=step;checkout();document.querySelector('#error').textContent=msg;const f=app.querySelector('[name="'+k+'"]');f.setAttribute('aria-invalid','true');f.focus();return false;}
 }return true;
}
app.addEventListener('input',e=>{
 if(e.target.form?.id!=='checkout'||!e.target.name)return;
 d[e.target.name]=e.target.value;keep();
 if(['method','mallId'].includes(e.target.name)){quote=null;checkout();app.querySelector('[name="'+e.target.name+'"]')?.focus();}
});
app.addEventListener('submit',async e=>{
 if(e.target.id!=='checkout')return;e.preventDefault();
 if(busy||!validate())return;
 if(d.step<3){
  busy=true;e.submitter.disabled=true;
  try{if(d.step===2)await reviewQuote();d.step++;keep();checkout();app.scrollIntoView();}catch(error){fail(error);}
  finally{busy=false;if(e.submitter.isConnected)e.submitter.disabled=false;}return;
 }
 busy=true;e.submitter.disabled=true;e.submitter.textContent='جارٍ حفظ الطلب…';
 try{const order=await placeOrder(d,reviewed);try{sessionStorage.removeItem(namespace+draftKey);}catch{}location.replace('success.html?id='+encodeURIComponent(order.id));}
 catch(err){busy=false;if(sqlCheckout){quote=null;d.step=2;keep();}checkout();fail(err);}
});
app.addEventListener('click',async e=>{
 const b=e.target.closest('button');if(!b)return;
 if(b.hasAttribute('data-back')){d.step--;quote=null;keep();checkout();}
 if(b.hasAttribute('data-clear'))app.querySelector('dialog').showModal();
 if(b.hasAttribute('data-confirm-clear')){e.preventDefault();b.disabled=true;try{if(await Cart.clear()===false)fail(Error(Cart.lastMessage()));}finally{b.disabled=false;}}
 if(b.dataset.remove){const row=b.closest('.line');if(!reduced()&&row.animate)await row.animate([{opacity:1},{opacity:0,transform:'translateX(-18px)'}],{duration:150}).finished;if(await Cart.remove(b.dataset.remove)===false)fail(Error(Cart.lastMessage()));}
 if(b.dataset.delta){const row=Cart.cart().find(r=>r.key===b.dataset.key);if(!row)return;
 const old=Cart.total();b.disabled=true;try{if(!await Cart.update(row.key,row.quantity+Number(b.dataset.delta)))fail(Error(Cart.lastMessage?.()||'تعذّر تحديث الكمية.'));}finally{b.disabled=false;}const el=app.querySelector('[data-total]'),to=Cart.total();
 if(el&&!reduced()){const start=performance.now();function tick(now){const t=Math.min(1,(now-start)/230);el.innerHTML=price(Math.round((old+(to-old)*t)*100)/100);if(t<1&&el.isConnected)requestAnimationFrame(tick);}requestAnimationFrame(tick);}
 const btn=[...app.querySelectorAll('[data-delta]')].find(x=>x.dataset.key===row.key&&x.dataset.delta===b.dataset.delta&&!x.disabled);btn?.focus({preventScroll:true});}
});
function renderShop(){if(busy)return;if(sqlCheckout&&page==='checkout'&&d.step===3){quote=null;d.step=2;}page==='cart'?cartPage():checkout();}
window.addEventListener('nx:state',renderShop);
async function startShop(){
 if(sqlCheckout){await Cart.ready;
  if(page==='checkout')try{const order=await NexoraOrderClient.recover(d.token);if(order){try{sessionStorage.removeItem(namespace+draftKey);}catch{}location.replace('success.html?id='+encodeURIComponent(order.id));return;}}catch(error){fail(error);}
 }
 renderShop();
}
startShop();
