'use strict';
const app = document.querySelector('#app'), page = document.body.dataset.page;
const esc = v => String(v ?? '').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const num = n => new Intl.NumberFormat('ar-SY-u-nu-latn').format(n);
const price = n => '<bdi>'+num(n)+' $</bdi>';
const shopUrl = window.NexoraPublicState?'../mall/search.html':'../mall/index.html#stores';
const productUrl = id => '../mall/product.html?id='+encodeURIComponent(id);
const link = (label,url,primary=false) => '<a class="btn '+(primary?'primary':'')+'" href="'+esc(url)+'">'+label+'</a>';
const paths = {bag:'M4 8h16l1 13H3L4 8Zm4 0V6a4 4 0 0 1 8 0v2', store:'M3 10l2-6h14l2 6M4 10v10h16V10M9 20v-6h6v6M3 10q2 4 5 0 2 4 4 0 2 4 4 0 3 4 5 0',check:'m5 12 4 4 10-10', truck:'M2 5h12v11H2zM14 9h4l4 5v2h-8M8 18a2 2 0 1 1-4 0 2 2 0 0 1 4 0Zm12 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z', person:'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM4 21a8 8 0 0 1 16 0',box:'m3 7 9-5 9 5v11l-9 5-9-5V7Zm0 0 9 5 9-5M12 12v10',heart:'M12 21 3 12C-2 4 7 0 12 7c5-7 14-3 9 5Z'};
function icon(name){return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'+paths[name]+'"/></svg>';}
function message(text=''){const el=document.querySelector('#message');el.textContent=text;el.hidden=!text;if(text)el.scrollIntoView({block:'nearest'});}
function empty(title,desc,url=shopUrl,action='اكتشف المتاجر',symbol='bag'){return '<section class="empty panel"><i>'+icon(symbol)+'</i><h2>'+title+'</h2><p>'+desc+'</p>'+link(action,url,true)+'</section>';}
function groupsView(groups,editable=false){
  return groups.map(g=>`<section class="panel group"><div class="groupHead"><i>${icon('store')}</i><h2>${esc(g.storeName)}</h2><span>${num(g.items.reduce((n,i)=>n+i.quantity,0))} قطع</span></div>
  ${g.items.map((i,n)=>`<article class="line" style="--i:${Math.min(n,5)}"><a href="${productUrl(i.productId)}"><img src="${esc((i.image?.startsWith("parallax-shoes/")?"../mall/"+i.image:i.image) || Catalog.getProduct(i.productId)?.colors.find(c=>c.id===i.color)?.image || Catalog.getProduct(i.productId)?.image || '../assets/mall-hero.jpg')}" alt="${esc(i.name)}"></a><div><a class="itemName" href="${productUrl(i.productId)}">${esc(i.name)}</a><small>${esc([i.colorName,i.size].filter(Boolean).join(' · ') || 'الخيار الأساسي')}</small><small>${price(i.price)} × ${num(i.quantity)}</small></div><div class="lineActions"><strong>${price(i.price*i.quantity)}</strong>${editable?`<div class="quantity"><button data-delta="-1" data-key="${esc(i.key)}" aria-label="تقليل الكمية" ${i.quantity<=1?'disabled':''}>−</button><b>${num(i.quantity)}</b><button data-delta="1" data-key="${esc(i.key)}" aria-label="زيادة الكمية" ${i.quantity>=i.max?'disabled':''}>+</button></div><button class="textBtn" data-remove="${esc(i.key)}">إزالة</button>`:''}</div></article>`).join('')}
  <div class="pair subtotal"><span>مجموع المتجر</span><strong>${price(g.total)}</strong></div></section>`).join('');
}
function summary(t,actions='',method='pickup'){
 return `<aside class="receipt"><div class="receiptTitle">${icon('bag')}<h2>ملخص الطلب</h2></div><div class="pair"><span>قيمة المنتجات</span>${price(Number(t.itemsTotal)+Number(t.discount))}</div><div class="pair"><span>خصم المتاجر</span><bdi>− ${price(t.discount)}</bdi></div><div class="pair"><span>${method==='delivery'?(Cart.isServer?'رسوم التوصيل':'توصيل تجريبي'):'الاستلام من المول'}</span>${Number(t.delivery)?price(t.delivery):'مجاني'}</div><div class="pair grand"><strong>الإجمالي</strong><strong data-total="${t.total}">${price(t.total)}</strong></div>${actions}<small>الأسعار بالدولار الأمريكي · ${Cart.isServer?'الدفع عند الاستلام':'تجربة محلية'}</small></aside>`;
}
function field(key,label,value='',options=''){return `<label class="field">${label}<input name="${key}" value="${esc(value)}" maxlength="160" ${options}></label>`;}
function updateCount(){document.querySelector('#count').textContent=num(Cart.count());}
updateCount();window.addEventListener('nx:state',updateCount);
window.addEventListener('pageshow',e=>{if(e.persisted)location.reload();});
const reduced=()=>matchMedia('(prefers-reduced-motion: reduce)').matches;
function fail(e){if(Cart.isServer){message(e?.message||'تعذّر الحفظ. أعد المحاولة.');return;}if(e?.name==='AccountRestriction'){message(e.message);return;}message(e?.message?.includes('السلة')?e.message:'تعذّر حفظ البيانات المحلية. تحقّق من مساحة المتصفح وإعدادات التخزين وأعد المحاولة.');}
