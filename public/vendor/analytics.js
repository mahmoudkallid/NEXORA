'use strict';
function stat(label,value,icon,cash=false){return `<div class="kpi"><div>${ic(icon)}<small>${label}</small></div><strong><bdi><span data-count="${value}" ${cash?'data-cash':''}>${num(value)}</span>${cash?' $':''}</bdi></strong></div>`;}
function chart(rows,days){
 rows=rows.filter(r=>!r.cancelled&&r.status!==7);
 const today=new Date(),buckets=[];
 for(let i=days-1;i>=0;i--){const d=new Date(today);d.setDate(today.getDate()-i);buckets.push({day:dayKey(d),sum:0,count:0});}
 for(const r of rows){const point=buckets.find(b=>b.day===dayKey(new Date(r.createdAt)));if(point){point.sum=V.round(point.sum+Number(r.total));point.count++;}}
 if(!buckets.some(b=>b.count))return blank('لا توجد مبيعات خلال هذه الفترة','تظهر المبيعات اليومية عند تسجيل طلبات لهذا المتجر.','wallet');
 const max=Math.max(1,...buckets.map(b=>b.sum));
 return `<div class="chart" aria-label="قيمة المبيعات اليومية بالدولار" dir="ltr">${buckets.map(b=>`<button type="button" class="bar" style="--h:${100*b.sum/max}%" data-tip="${b.day} · ${num(b.sum)} $ · ${num(b.count)} طلب" aria-label="${b.day}، ${num(b.sum)} دولار، ${num(b.count)} طلب"><i></i></button>`).join('')}</div><div class="chart-axis" dir="ltr"><span>${buckets[0].day}</span><span>${buckets.at(-1).day}</span></div><div class="tooltip" aria-live="polite">اختر يوماً لعرض مبيعاته</div>`;
}
function detailChart(e){const b=e.target.closest('.bar');if(b)b.closest('.card').querySelector('.tooltip').textContent=b.dataset.tip;}
root.addEventListener('focusin',detailChart);root.addEventListener('pointerover',detailChart);root.addEventListener('click',detailChart);
function ranking(rows){rows=rows.filter(r=>!r.cancelled&&r.status!==7);const totals=new Map();for(const g of rows)for(const i of g.items){const x=totals.get(i.productId)||{name:i.name,count:0};x.count+=i.quantity;totals.set(i.productId,x);}
 const top=[...totals.values()].sort((a,b)=>b.count-a.count).slice(0,4);
 return top.length?top.map(x=>`<div class="rank"><div><button class="chart-link" data-act="findProduct" data-id="${esc(x.name)}">${esc(x.name)}</button><b>${num(x.count)} قطعة</b></div><progress value="${x.count}" max="${top[0].count}"></progress></div>`).join(''):blank('لم تُطلب منتجات بعد','ستظهر هنا أكثر القطع طلباً.','products');}
function statusChart(rows){return [0,1,2,3,4,5,6,7].map((s)=>({s,count:rows.filter(r=>r.status===s).length})).filter(x=>x.count||x.s<4).map(x=>`<div class="rank"><div><button class="chart-link" data-act="filterOrders" data-id="${x.s}">${L.status[x.s]}</button><b>${num(x.count)}</b></div><progress value="${x.count}" max="${rows.length||1}"></progress></div>`).join('');}
function row(g){return `<div class="item-row"><span class="tile">${ic('orders')}</span><div class="grow"><strong><bdi>${esc(g.id)}</bdi></strong><small>${date(g.createdAt)} · ${g.method==='delivery'?'توصيل محلي':'استلام من المول'}</small></div><b>${money(g.total)}</b>${tag(L.status[g.status],g.status>=3&&g.status!==7?'green':'amber')}${btn('التفاصيل','order',g.id)}</div>`;}
const zeroOrders=()=>blank('لا توجد طلبات لهذا المتجر','أكمل طلباً من واجهة الزبون ليظهر هنا طلب المتجر الفرعي.');
screens.overview=()=>{
 const w=L.wallet(orders,db.rates),active=products.filter(p=>p.state==='active');
 const attention=active.filter(p=>p.stock<=3).sort((a,b)=>a.stock-b.stock);
 action('<a class="btn" href="../mall/store.html?id='+storeId+'">'+ic('store')+' زيارة المتجر</a>');
 return `<section class="cover" style="--cover:url('${esc(pic(store.hero))}')"><div>${store.logo?img(store.logo,'logo'): '<b class="monogram">'+esc(store.monogram)+'</b>'}<div><small>${esc(store.mallName||'مول الحمرا')} · ${esc(store.unit||'')}</small><h2>${esc(store.name)}</h2></div></div><a href="#orders">عرض طلبات المتجر ${ic('arrow')}</a></section>
 <div class="stats">${stat('المبيعات المسجلة',w.gross,'wallet',true)}${stat('صافي المستحق بعد التسليم',w.net,'wallet',true)}${stat('الطلبات الفرعية',orders.length,'orders')}${stat('المنتجات النشطة',active.length,'products')}</div>
 <div class="two"><section class="card"><div class="card-head"><h2>المبيعات اليومية</h2><select aria-label="فترة المبيعات" id="period">${[7,14,30].map(n=>option(String(n),num(n)+' يوماً',String(period))).join('')}</select></div>${chart(orders,period)}</section><section class="card"><h2>حالات الطلبات</h2>${statusChart(orders)}</section></div>
 <div class="two"><section class="card"><div class="card-head"><h2>أحدث الطلبات</h2><a href="#orders">عرض الكل ←</a></div>${orders.slice(0,3).map(row).join('')||zeroOrders()}</section><section class="card"><h2>الأكثر طلباً</h2>${ranking(orders)}</section></div>
 <section class="card"><div class="card-head"><h2>تنبيهات المخزون <small>(${num(attention.length)})</small></h2><a href="#inventory">إدارة المخزون ←</a></div>${attention.slice(0,4).map(p=>`<div class="item-row">${img(p.image,'thumb')}<div class="grow"><strong>${esc(p.name)}</strong><small>${num(p.stock)} قطعة متبقية</small></div>${stockTag(p)}${canProduct('update')?btn('تحديث','stock',p.id):''}</div>`).join('')||'<p>الكميات فوق حد التنبيه لجميع المنتجات النشطة.</p>'}</section>`;
};
let orderFilter='',fromDate='',toDate='';
root.addEventListener('change',e=>{
 if(e.target.id==='period'){period=Number(e.target.value);render();}
 if(e.target.name==='orderFilter'){orderFilter=e.target.value;render();}
});
screens.orders=()=>`<section class="card"><div class="card-head"><h2>طلبات التجهيز</h2>${picks('orderFilter','حالة الطلب',[['','كل الحالات'],...L.status.map((s,i)=>[String(i),s])],orderFilter)}</div>${orders.filter(g=>orderFilter===''||g.status===Number(orderFilter)).map(row).join('')||zeroOrders()}</section>`;
handlers.order=id=>{const g=L.rows().find(g=>g.id===id);if(!g)throw Error('تعذّر العثور على طلب المتجر.');
 modal('تفاصيل طلب المتجر',`<div class="ticket-meta"><small>رقم الطلب الرئيسي</small><bdi>${esc(g.parentId)}</bdi><small>رقم الطلب الفرعي</small><bdi>${esc(g.id)}</bdi></div>
 <p>${date(g.createdAt)} · ${g.method==='delivery'?'توصيل محلي':'استلام من المول'} · ${esc(g.customer)}</p>
 <ol class="timeline">${(g.cancelled?['أُلغي الطلب']:L.status.slice(0,4)).map((s,i)=>`<li class="${!g.cancelled&&i<=g.status?'done':''}">${!g.cancelled&&i<g.status?'✓ ':''}${s}</li>`).join('')}</ol>
 ${g.items.map(i=>`<div class="item-row"><div class="grow"><strong>${esc(i.name)}</strong><small>${esc([i.colorName,i.size].filter(Boolean).join(' · '))} · ${num(i.quantity)} قطعة</small></div><b>${money(i.price*i.quantity)}</b></div>`).join('')}
 <div class="card-head"><strong>إجمالي المتجر</strong><b>${money(g.total)}</b></div><div class="actions">${g.cancelled?'<button type="button" class="btn primary" disabled>الطلب ملغى</button>':g.status<3?btn('تحديث إلى «'+L.status[g.status+1]+'»','advance',g.id,'primary'):btn('بطاقة التجميع QR','qr',g.id,'primary')}</div>`);
 const next=dialog.querySelector('[data-act=advance]');if(next)next.dataset.next=g.status+1;
};
handlers.advance=async(id,b)=>{const g=orders.find(g=>g.id===id);b.disabled=true;try{await L.advance(g.parentId,id,Number(b.dataset.next));render();handlers.order(id);toast('حُدّثت حالة التجهيز');}finally{b.disabled=false;}};
handlers.qr=async id=>{
 const g=L.rows().find(r=>r.id===id);if(!g)throw Error('طلب غير متاح.');
 const live=!!window.NexoraVendorClient;
 const payload=live?(await NexoraVendorClient.request('/user/sub-orders/'+encodeURIComponent(g.id)+'/collection-code','POST',{},false)).code:L.payload(g);
 const qr=new window.VendorQR(-1,0);qr.addData(payload);qr.make();
 modal('بطاقة التجميع',`<article class="ticket"><span class="word" dir="ltr">NEXORA</span><h3>${esc(store.name)}</h3><canvas id="code" aria-label="${live?'نسخ رمز التجميع الموثق':'رمز تجميع الطلب الفرعي'}"></canvas><strong><bdi>${esc(g.id)}</bdi></strong><small>الطلب الرئيسي · <bdi>${esc(g.parentId)}</bdi></small><small>${live?'وصلت بطاقة QR إلى لوحة موظف التجميع. يمكنك أيضًا طباعتها وإرفاقها بالطرد.':'رمز تجريبي لتجميع الطرد'}</small></article><div class="actions">${btn('تنزيل PNG','downloadQR',id,'primary')}${btn('طباعة البطاقة','print')}</div>`);
 const c=document.querySelector('#code'),n=qr.getModuleCount(),scale=8;c.width=c.height=(n+8)*scale;const ctx=c.getContext('2d');ctx.fillStyle='#fff';ctx.fillRect(0,0,c.width,c.height);ctx.fillStyle='#151110';
 for(let r=0;r<n;r++)for(let col=0;col<n;col++)if(qr.isDark(r,col))ctx.fillRect((col+4)*scale,(r+4)*scale,scale,scale);
 if(live){const copy=async()=>{try{await navigator.clipboard.writeText(payload);toast('نُسخ رمز التجميع الموثق');}catch{toast('تعذّر النسخ؛ يمكنك تنزيل صورة QR ومسحها بالكاميرا.');}};c.tabIndex=0;c.setAttribute('role','button');c.title='نسخ رمز التجميع';c.addEventListener('click',copy);c.addEventListener('keydown',e=>{if(['Enter',' '].includes(e.key)){e.preventDefault();copy();}});}
};
handlers.downloadQR=id=>{const a=document.createElement('a');a.download=id+'.png';a.href=document.querySelector('#code').toDataURL();a.click();};
handlers.print=()=>window.print();
const shortWalletReference=id=>id.length>20?id.slice(0,3)+'…'+id.slice(-8):id;
const walletReference=id=>'<bdi data-wallet-reference="'+esc(id)+'" data-act="walletEntry" data-id="'+esc(id)+'" role="button" tabindex="0" title="'+esc(id)+'" aria-label="تفاصيل القيد '+esc(id)+'">'+esc(shortWalletReference(id))+'</bdi>';
window.addEventListener('beforeprint',()=>root.querySelectorAll('[data-wallet-reference]').forEach(e=>e.textContent=e.dataset.walletReference));
window.addEventListener('afterprint',()=>root.querySelectorAll('[data-wallet-reference]').forEach(e=>e.textContent=shortWalletReference(e.dataset.walletReference)));
root.addEventListener('keydown',event=>{const entry=event.target.closest('[data-wallet-reference]');if(entry&&['Enter',' '].includes(event.key)){event.preventDefault();handlers.walletEntry(entry.dataset.walletReference);}});
handlers.walletEntry=id=>{const source=NexoraVendorClient.state.wallet,payout=source?.payouts.find(p=>p.id===id),order=source?.orders.find(o=>o.id===id);if(payout)modal('تفاصيل الصرف النقدي','<p><bdi>'+esc(id)+'</bdi></p><p>'+esc(payout.receiver)+' · '+esc(payout.paymentReference)+' · '+date(payout.paidAt)+'</p><strong>'+money(payout.amount)+'</strong>');else if(order)modal('تفاصيل قيد المتجر','<p><bdi>'+esc(id)+'</bdi></p><p>'+date(order.createdAt)+' · '+(order.earning?'مستحقات مثبتة بعد التسليم':'قيد التسوية')+'</p><p>المبيعات '+money(order.total)+' · العمولة '+num(order.percent)+'٪</p><strong>الصافي '+money(order.earning?.net||0)+'</strong>');};
screens.wallet=()=>{
 const selected=orders.filter(o=>{const d=dayKey(new Date(o.createdAt));return(!fromDate||d>=fromDate)&&(!toDate||d<=toDate);}),w=L.wallet(selected,db.rates,{from:fromDate,to:toDate});
 action(btn('طباعة كشف الحساب','print')+' '+btn('نسبة العمولة','rate'));
 return `<div class="stats">${stat('المبيعات المسجلة',w.gross,'wallet',true)}${stat('مبيعات قيد التسوية',w.pending,'clock',true)}${stat('عمولة الطلبات المسلّمة',w.commission,'store',true)}${stat(window.NexoraVendorClient?'الرصيد المتاح للصرف':'صافي المستحق',w.net,'wallet',true)}</div><section class="card"><h2>كشف حساب ${esc(store.name)}</h2><p>${window.NexoraVendorClient?'تثبت العمولة عند الشراء وتستحق بعد التسليم، دون التوصيل. الرصيد المتاح يشمل جميع الفترات بعد خصم الصرف النقدي.':'العمولة التجريبية للطلبات الجديدة '+num(L.rateAt(db.rates,Date.now()))+'٪. تتم التسوية بعد التسليم، على قيمة منتجات المتجر فقط.'}</p><form class="filters" data-form="dates">${field('from','من تاريخ',fromDate,'type="date"')}${field('to','إلى تاريخ',toDate,'type="date"')}<button class="btn">تطبيق</button>${btn('الكل','resetDates')}</form>${w.entries.map(g=>`<div class="item-row"><div class="grow">${walletReference(g.id)}<small>${date(g.createdAt)}</small></div><div>المبيعات ${money(g.total)}<small>${g.delivered?'مستحق':'معلّق'} · عمولة ${num(g.percent)}٪ · ${money(g.commission)}</small></div><strong>الصافي ${money(g.net)}</strong></div>`).join('')+(w.payouts||[]).map(p=>`<div class="item-row"><div class="grow">${walletReference(p.id)}<small>${esc(p.paymentReference)}</small></div><div>${esc(p.receiver)}</div><strong>− ${money(p.amount)}</strong></div>`).join('')||blank('لا توجد حركات ضمن الفترة','ستظهر هنا تسويات طلبات المتجر.','wallet')}</section><section class="card"><h2>المبيعات اليومية خلال آخر 30 يوماً</h2>${chart(selected,30)}</section>`;
};
forms.dates=async(f,d)=>{if(d.from&&d.to&&d.from>d.to)throw Error('تحقّق من ترتيب تاريخي البداية والنهاية.');fromDate=d.from;toDate=d.to;render();};
handlers.resetDates=()=>{fromDate='';toDate='';render();};
handlers.rate=()=>{if(window.NexoraVendorClient){modal('نسبة العمولة','<p>النسبة الحالية للطلبات الجديدة '+num(L.rateAt([],Date.now()))+'٪. يحدد مدير المول النسبة والعقود؛ تحتفظ الطلبات السابقة بنسبتها المحفوظة، ولا تشمل العمولة رسوم التوصيل. الطلب القديم بلا نسبة محفوظة لا تُفرض عليه عمولة بأثر رجعي.</p>');return;}return modal('عمولة المول التجريبية','<p>تسري النسبة على الطلبات التي تُنشأ بعد الحفظ. تبقى النسبة السابقة للطلبات الأقدم.</p>'+field('percent','نسبة العمولة ٪',L.rateAt(db.rates,Date.now()),'required type="number" min="0" max="100" step=".01"'),'rate');};
forms.rate=async(f,data)=>mutate(d=>d.rates.push({from:Date.now(),percent:Number(data.percent)}));

handlers.filterOrders=id=>{orderFilter=id;location.hash='orders';};
handlers.findProduct=name=>{filters={q:name,category:'',state:''};location.hash='products';};
