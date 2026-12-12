'use strict';
const orderId=new URLSearchParams(location.search).get('id');
const orderUrl=(page,id)=>page+'.html?id='+encodeURIComponent(id);
function orderInfo(o){
 const count=o.subOrders.reduce((n,g)=>n+g.items.reduce((q,i)=>q+i.quantity,0),0);
 const date=new Date(o.createdAt).toLocaleDateString('ar-SY-u-nu-latn',{year:'numeric',month:'long',day:'numeric'});
 return `<div class="facts"><div><small>رقم الطلب</small><bdi>${esc(o.id)}</bdi></div><div><small>تاريخ الإنشاء</small>${esc(date)}</div><div><small>تفاصيل الشراء</small>${num(count)} قطع · ${num(o.subOrders.length)} متاجر</div><div><small>طريقة الاستلام</small>${methodName(o.method)}</div></div>`;
}
function renderOrders(){
 const orders=historyForCustomer(), o=orders.find(x=>x.id===orderId);
 if(page==='orders'&&!orderId){
 app.innerHTML=orders.length?orders.map(x=>`<section class="panel order"><div class="groupHead"><i>${icon('box')}</i><h2>طلب من ${esc(x.subOrders[0]?.mallName||'مول الحمرا')}</h2><span>${esc(stages(x.method)[x.status])}</span></div>${orderInfo(x)}<div class="actions"><strong>${price(x.total)}</strong>${link('عرض التفاصيل',orderUrl('orders',x.id),true)}${link('تتبّع الطلب',orderUrl('tracking',x.id))}</div></section>`).join('')+((window.NexoraOrders?.pagination?.next||window.NexoraOrders?.pagination?.previous)?'<div class="actions">'+(NexoraOrders.pagination.previous?link('الطلبات الأحدث',NexoraOrders.pagination.previous):'')+(NexoraOrders.pagination.next?link('الطلبات الأقدم',NexoraOrders.pagination.next):'')+'</div>':''):empty('لا توجد طلبات بعد','بعد تأكيد مشترياتك، ستجد هنا رقم الطلب وتفاصيل كل متجر.');return;
 }
 if(!o){app.innerHTML=empty('تعذّر العثور على الطلب','افتح طلباً محفوظاً في جلسة الزبون الحالية.','orders.html','عرض طلباتي','box');return;}
 const groups=o.subOrders.map(g=>`<div class="subLabel"><bdi>${esc(g.id)}</bdi> · ${esc(stages(o.method)[g.status])}</div>${groupsView([g])}`).join('');
 const actions=link('تتبّع الطلب',orderUrl('tracking',o.id),true)+link('متابعة التسوق',shopUrl);
 if(page==='success'){
 app.innerHTML=`<div class="layout"><section class="panel success"><i class="seal">${icon('check')}</i><h2>${Cart.isServer?'تم حفظ طلبك بنجاح':'تم حفظ طلبك التجريبي'}</h2><p>وُزّعت اختياراتك على ${num(o.subOrders.length)} طلبات فرعية، طلب لكل متجر.</p>${orderInfo(o)}<div class="actions">${actions}${link('تفاصيل الطلب',orderUrl('orders',o.id))}</div></section>${summary(o,'',o.method)}</div>`;
 }else if(page==='tracking'){
 app.innerHTML=`<div class="layout"><section class="panel"><h2>مراحل الطلب</h2><p>${Cart.isServer?(o.cancelled?'أُلغي الطلب وأعيدت الكميات المحجوزة.':o.paymentStatus==='paid'?'تم تسليم الطلب وتسجيل دفعه نقدًا.':'آخر حالة مسجلة لطلبك لدى المتاجر.'):'الحالة التجريبية المحفوظة لهذا الطلب على جهازك.'}</p><ol class="timeline">${(o.cancelled?['تم إنشاء الطلب','أُلغي الطلب']:stages(o.method).slice(0,7)).map((s,i)=>`<li class="${i===(o.cancelled?1:o.status)?'current':i<(o.cancelled?1:o.status)?'complete':''}" ${i===(o.cancelled?1:o.status)?'aria-current="step"':''}><i>${i<(o.cancelled?1:o.status)?'✓':icon(['bag','store','check','box','box',o.method==='delivery'?'truck':'store','check'][i])}</i><span>${s}</span>${i===(o.cancelled?1:o.status)?'<small>الحالة الحالية</small>':''}</li>`).join('')}</ol></section><aside class="panel"><h2>بيانات الطلب</h2>${orderInfo(o)}${link('تفاصيل المتاجر',orderUrl('orders',o.id),true)}</aside></div>`;
 }else{
 app.innerHTML=`<div class="layout"><div><section class="panel"><h2>تفاصيل الطلب الرئيسي</h2>${orderInfo(o)}<p>${esc(o.customer?.name)} · ${esc(o.customer?.city)}، ${esc(o.customer?.area)} ${esc(o.customer?.address)}</p>${o.cancelled?'<p>'+esc(o.cancellationReason)+'</p>':o.paymentStatus==='paid'?'<p>تم التحصيل نقدًا · '+price(o.payment?.amount||o.total)+' · <bdi>'+esc(o.payment?.id)+'</bdi></p>':''}</section><h2>الطلبات الفرعية</h2>${groups}</div>${summary(o,actions,o.method)}</div>`;
 }
}
renderOrders();window.addEventListener('storage',renderOrders);

if(Cart.isServer){let refreshing=false;async function refreshOrders(){if(refreshing||document.hidden)return;refreshing=true;try{const url=orderId?'/customer/purchases/'+encodeURIComponent(orderId):'/customer/purchases'+location.search;const result=await NexoraCustomerClient.request(url);window.NexoraOrders=result.order?{orders:[result.order],pagination:null}:result;renderOrders();}catch(error){fail(error);}finally{refreshing=false;}}window.addEventListener('focus',refreshOrders);setInterval(refreshOrders,30000);}

