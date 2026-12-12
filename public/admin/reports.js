'use strict';
const labels={gross:'مبيعات المنتجات',pending:'مبيعات معلّقة',eligible:'مؤهل للتسوية',commission:'عمولة المول',net:'صافي أرباح التجار'};
function kpi(label,value,money=false,dest='finance'){
 return `<a href="#${dest}" class="kpi"><small>${esc(label)}</small><strong><bdi><span data-value="${value}" ${money?'data-money="1"':''}>${n(money?value/100:value)}</span>${money?' $':''}</bdi></strong></a>`;
}
function ranks(entries,unit=''){const max=Math.max(1,...entries.map(e=>e[1]));
 return entries.map(([name,v])=>`<div class="rank"><div><span>${esc(name)}</span><b>${n(v)} ${unit}</b></div><progress value="${v}" max="${max}"></progress></div>`).join('')||empty('لا توجد بيانات ضمن الفترة');}
function trend(report){
 const original=[...report.days].sort(([a],[b])=>a.localeCompare(b));
 if(!original.length)return empty('لا توجد مبيعات خلال الفترة','أكمل طلباً من واجهة الزبون لعرض أول نقطة على المنحنى.');
 const start=Date.parse(original[0][0]),end=Date.parse(original.at(-1)[0]),span=Math.round((end-start)/864e5)+1,step=Math.max(1,Math.ceil(span/24)),bins=[];
 for(let i=0;i<span;i+=step)bins.push({day:new Date(start+i*864e5).toISOString().slice(0,10),v:0});
 for(const [day,v] of original)bins[Math.floor((Date.parse(day)-start)/(864e5*step))].v+=v;
 const max=Math.max(1,...bins.map(d=>d.v));
 const points=bins.map((d,i)=>({x:bins.length===1?220:15+i*410/(bins.length-1),y:122-(d.v/max)*98,...d}));
 const path=points.map((p,i)=>(i?'L':'M')+p.x+' '+p.y).join(' ');
 return `<div class="plot"><svg class="curve" viewBox="0 0 440 135" role="group" aria-label="منحنى مبيعات المنتجات بالدولار"><defs><linearGradient id="fill" x1="0" x2="0" y1="0" y2="1"><stop stop-color="#b4707d" stop-opacity=".52"/><stop offset="1" stop-color="#f8eee7" stop-opacity=".12"/></linearGradient></defs>${[25,56,89,123].map(y=>'<path class="gridline" d="M0 '+y+'H440"/>').join('')}<path d="${path} L${points.at(-1).x} 123 L${points[0].x} 123 Z" fill="url(#fill)"/><path class="stroke" pathLength="1" d="${path}"/>${points.map(p=>`<g tabindex="0" role="button" aria-label="${p.day}، ${n(p.v/100)} دولار" data-tip="${p.day} · ${n(p.v/100)} $"><circle cx="${p.x}" cy="${p.y}" r="12" fill="transparent"/><circle cx="${p.x}" cy="${p.y}" r="4" fill="#761c35"/></g>`).join('')}</svg><div class="chart-axis" dir="ltr"><bdi>${original[0][0]}</bdi><bdi>${original.at(-1)[0]}</bdi></div><small class="tip" aria-live="polite">${step===1?'إجمالي كل يوم':'تجميع كل '+n(step)+' أيام'} · اختر نقطة لعرض قيمتها</small></div>`;
}
function showTip(e){const t=e.target.closest('[data-tip]');if(t)t.closest('.plot').querySelector('.tip').textContent=t.dataset.tip;}
app.addEventListener('pointerover',showTip);app.addEventListener('focusin',showTip);app.addEventListener('click',showTip);
function dateFields(f){return field('from','من تاريخ',f.from,'type="date"')+field('to','إلى تاريخ',f.to,'type="date"');}
pages.overview=()=>{
 const f=getFilter(),r=A.finance(s,f),active=s.stores.filter(st=>st.adminState==='active').length,counts=A.states.map((x,i)=>r.orders.filter(o=>o.status===i).length),notifications=A.events(s);
 const distribution=new Map();for(const p of s.goods)distribution.set(p.category,(distribution.get(p.category)||0)+1);
 return `<section class="mast"><div class="mast-copy"><small>الملخص التنفيذي</small><h2 data-no-localization>${esc(s.d.settings.name)}</h2><p>${n(active)} متاجر نشطة · ${n(M.floors.length)} طوابق</p></div></section>
 <div class="stats">${kpi('إجمالي المتاجر',s.stores.length,false,'stores')}${kpi('المنتجات',s.goods.length,false,'promotions')}${kpi('الطلبات الرئيسية',r.orders.length,false,'orders')}${kpi(labels.gross,r.sum.gross,true)}</div>
 <section class="card datebar">${filters(dateFields(f))}</section><div class="two"><section class="card"><div class="card-head"><h2>المبيعات عبر الزمن</h2><a href="#finance">التقرير المالي ←</a></div>${trend(r)}</section><section class="card"><h2>توزيع حالات الطلب</h2>${ranks(A.states.map((l,i)=>[l,counts[i]]).filter((x,i)=>x[1]||[0,1,3,6].includes(i)))}</section></div>
 <div class="stats">${kpi('المتاجر النشطة',active,false,'stores')}${kpi('المتاجر الموقوفة',s.stores.filter(st=>st.adminState==='paused').length,false,'stores')}${kpi(labels.commission,r.sum.commission,true)}${kpi(labels.net,r.sum.net,true)}</div>
 <div class="two"><section class="card"><h2>أداء المتاجر</h2>${ranks(r.rows.map(st=>[st.name,st.gross/100]),'$')}</section><section class="card"><h2>توزيع المنتجات حسب الفئة</h2>${ranks([...distribution].sort((a,b)=>b[1]-a[1]))}</section></div>
 <div class="two"><section class="card"><h2>نسب العمولة الحالية</h2>${ranks(s.stores.map(st=>[st.name,M.effective(st.id,Date.now(),s.vendors[st.id].rates,s.d)]),'٪')}</section><section class="card"><div class="card-head"><h2>بحاجة إلى متابعة</h2><a href="#events">كل الأحداث ←</a></div>${notifications.slice(0,5).map(eventRow).join('')||empty('لا توجد أحداث تستدعي المتابعة')}</section></div>`;
};
function eventRow(e){return row(esc(e.title),esc(e.info),navlink(e.page,'فتح ←'));}
pages.events=()=>window.NexoraNotices?'<section class="card">'+NexoraNotices.html()+'</section>':'<section class="card"><h2>الأحداث التشغيلية الحالية</h2><p>الأحداث المرتبطة بمولك.</p>'+(A.events(s).map(eventRow).join('')||empty('لا توجد أحداث حالياً'))+'</section>';
pages.finance=()=>{
 const f=getFilter(),r=A.finance(s,f),contracts=Object.values(s.d.contracts).filter(c=>!f.store||c.storeId===f.store);
 topAction(button('تصدير CSV','csv')+button('طباعة / PDF','print'));
 return `<section class="card datebar">${filters(select('store','المتجر',[['','كل المتاجر'],...storeOptions()],f.store)+dateFields(f))}</section><div class="stats finance-stats">${Object.entries(labels).map(([k,l])=>kpi(l,r.sum[k],true)).join('')}</div>
 <section class="card"><h2>مقارنة المتاجر · ${liveManagement()?'دولار أمريكي':'دولار تجريبي'}</h2><p>التسوية بعد التسليم. تشمل الأرقام قيمة منتجات المتجر، وتُعرض رسوم التوصيل في سجل الطلب.</p>${r.rows.map(st=>`<article class="finance-row"><div><strong data-no-localization>${esc(st.name)}</strong><small>${n(st.count)} طلبات فرعية · مكتمل ${n(st.complete)}</small></div>${Object.entries(labels).map(([k,l])=>pair(l,cash(st[k]))).join('')}</article>`).join('')||empty('لا توجد معاملات ضمن الفترة')}</section>
 <div class="two"><section class="card"><h2>المبيعات اليومية</h2>${trend(r)}</section><section class="card"><h2>ملخص الفترة</h2>${pair('طلبات رئيسية مكتملة',n(r.orders.filter(o=>o.status===6).length))}${pair('عقود المتاجر المحددة (حالياً)',n(contracts.length))}<small>الطلبات الملغاة مستبعدة. العمولة من النسبة المحفوظة عند الشراء، ولا تشمل التوصيل.</small>${liveManagement()?'<div class="actions">'+button('التسويات النقدية','payouts')+'</div>':''}</section></div>`;
};
actions.print=()=>window.print();
actions.csv=()=>{const r=A.finance(s,getFilter()),columns=Object.keys(labels),rows=[['المتجر','فروع الطلبات','المكتملة',...Object.values(labels)],...r.rows.map(st=>[st.name,st.count,st.complete,...columns.map(k=>(st[k]/100).toFixed(2))]),['الإجمالي','','',...columns.map(k=>(r.sum[k]/100).toFixed(2))]];
 const blob=new Blob(['\ufeff'+rows.map((l,index)=>l.map((value,column)=>A.csvCell(index===0||(index===rows.length-1&&column===0)?(window.NexoraTranslation?.text(String(value))??value):value)).join(',')).join('\r\n')],{type:'text/csv;charset=utf-8'}),url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download='NEXORA-finance-'+M.localDay(Date.now())+'.csv';a.click();setTimeout(()=>URL.revokeObjectURL(url),2000);};
pages.promotions=()=>{
 const f=getFilter(),offers=s.offers.filter(o=>(!f.store||o.storeId===f.store)&&(!f.status||[o.decision,o.timing].includes(f.status)));
 const goods=s.goods.filter(p=>(!f.store||p.storeId===f.store)&&(!f.q||p.name.includes(f.q)));
 return `<section class="card">${filters(select('store','المتجر',[['','كل المتاجر'],...storeOptions()],f.store)+select('status','حالة العرض',[['','كل الحالات'],...['open','pending','approved','rejected','stopped','ended'].map(k=>[k,stateNames[k]])],f.status)+field('q','بحث في المنتجات',f.q))}<h2>مراجعة عروض التجار</h2>${offers.map(o=>row(esc(s.goods.find(p=>p.id===o.productId)?.name||o.productId),esc(storeName(o.storeId))+' · '+esc(o.type==='percent'?n(o.value)+'٪':n(o.value)+' $'),statusPill(o.decision)+tag(({active:'نشط زمنياً',upcoming:'قادم',ended:'منتهٍ',paused:'أوقفه التاجر'})[o.timing])+(NexoraAdminClient.state.abilities.includes('offer.review')?button('مراجعة','review',o.storeId+'/'+o.id):''))).join('')||empty('لا توجد عروض مطابقة')}</section><section class="card"><h2>مراجعة بيانات المنتجات</h2>${goods.map(p=>row(esc(p.name),esc(storeName(p.storeId)+' · '+p.category),cash(Math.round(p.price*100))+button('عرض البيانات','product',p.id))).join('')||empty('لا توجد منتجات مطابقة')}</section>`;};
actions.product=id=>{const p=s.goods.find(p=>p.id===id);modal(p.name,`<div class="facts">${pair('المتجر',esc(storeName(p.storeId)))}${pair('الكمية',n(p.stock))}${pair('سعر البيع',cash(Math.round(p.price*100)))}${pair('الحالة',p.state==='active'?'نشط':'متوقف')}</div><p data-no-localization>${esc(p.description)}</p>`);};
actions.review=id=>{const [store,offer]=id.split('/'),o=s.offers.find(x=>x.storeId===store&&x.id===offer),r=s.d.reviews[id];
 modal('مراجعة عرض '+storeName(store),(liveManagement()?'<input type="hidden" name="version" value="'+o.version+'">':'')+'<p>'+esc(s.goods.find(p=>p.id===o.productId)?.name||o.productId)+' · '+esc(M.localDay(o.start)+' — '+M.localDay(o.end))+'</p>'+select('decision','القرار',[['approved','موافقة'],['rejected','رفض'],['stopped','إيقاف']],(liveManagement()?o.decision:r?.state))+noteField('reason','سبب القرار (مطلوب للرفض والإيقاف)',(liveManagement()?o.reason:r?.reason)),'review',id);};
submits.review=async d=>{if(liveManagement()){const [,id]=editing.split('/');await NexoraAdminClient.request('/admin/dashboard/offers/'+encodeURIComponent(id)+'/review','POST',{version:Number(d.version),decision:d.decision,reason:d.reason},false);location.reload();return;}if(d.decision!=='approved'&&!d.reason)throw Error('أدخل سبب الرفض أو الإيقاف.');
 const [st,id]=editing.split('/'),original=s.offers.find(o=>o.storeId===st&&o.id===id);
 return commit(db=>{const o=VendorData.load(st).offers[id];if(!o||M.signature(original)!==M.signature(o))throw Error('غيّر التاجر العرض. افتح تفاصيله مجدداً.');db.reviews[editing]={state:d.decision,reason:d.reason,signature:M.signature(o),at:Date.now()};});};
pages.settings=()=>{
 if(NexoraAdminClient.state.abilities.includes('order.configure'))topAction(button('رسوم التوصيل','orderSettings'));
 const settings=s.d.settings;
 return `<form class="card settings" data-form="settings"><input type="hidden" name="version" value="${s.d.revision}"><h2>معلومات المول</h2><div class="fields">${field('name','اسم المول',settings.name,'required maxlength="100"')}${field('contact','معلومات التواصل',settings.contact,'maxlength="180"')}${field('rate','العمولة الافتراضية للطلبات الجديدة ٪',s.d.defaults.at(-1)?.rate??5,'type="number" min="0" max="100" step=".01" required')}${field('low','حد تنبيه المخزون',settings.low,'type="number" min="0" max="10000" required')}${select('review','سياسة نشر عروض التجار',[['open','النشر التلقائي مع المراجعة'],['review','يشترط اعتماد الإدارة']],settings.review?'review':'open')}${select('alerts','شارة الإشعارات',[['yes','ظاهرة'],['no','مخفية']],settings.alerts?'yes':'no')}</div><p>عند اشتراط المراجعة يتوقف تطبيق العروض غير المعتمدة حتى الموافقة. يتقدم العقد الساري على النسبة الخاصة بالتاجر ثم الافتراضية.</p><button class="btn primary" ${liveManagement()&&!NexoraAdminClient.state.abilities.includes('contract.manage')?'disabled':''}>حفظ الإعدادات</button></form><section class="card"><div class="card-head"><h2>حسابات الأدوار</h2>${NexoraAdminClient.state.abilities.includes('staff.manage')?button('إضافة حساب','account'):''}</div><p>حسابات التجار مرتبطة بمتاجر هذا المول. حساب مدير المول ينشئه المالك، وينشئ المدير حساب موظف التجميع لموله.</p>${s.d.accounts.map(a=>row(esc(a.name),esc(roleNames[a.role]+' · '+a.storeName+' · '+a.email+' · '+(a.status==='active'?'نشط':'موقوف')),button('تعديل','account',a.id))).join('')||empty('لا توجد حسابات أدوار إضافية','أضف حساب تاجر بعد إنشاء متجره.')}</section>`;
};
submits.settings=d=>{if(liveManagement())return financialWrite('/admin/dashboard/finance/settings','PATCH',{...d,version:Number(d.version),low:Number(d.low)});if(!d.name)throw Error('أدخل اسم المول.');return commit(db=>{db.settings={name:d.name,contact:d.contact,low:Number(d.low),review:d.review==='review',alerts:d.alerts==='yes'};if((db.defaults.at(-1)?.rate??5)!==+d.rate)db.defaults.push({at:Date.now(),rate:+d.rate});});};
actions.vendorAccount=id=>{
 if(!NexoraAdminClient.state.abilities.includes('staff.manage'))throw Error('لا تملك صلاحية إدارة حسابات التجار.');
 const a=s.d.accounts.find(a=>a.id===id),template=document.querySelector('#adminVendorAccountFields');
 modal(id?'تعديل حساب التاجر':'حساب تاجر جديد',template.innerHTML,'account',id);
 const form=panel.querySelector('form');
 for(const key of ['name','email','status','version'])if(a)form.elements[key].value=a[key];
 document.querySelector('#vendorAccountPassword').hidden=!!id;
 for(const input of document.querySelectorAll('#vendorAccountPassword input'))input.disabled=!!id;
 form.elements.store.disabled=!!id;document.querySelector('#vendorAccountStore').hidden=!!id;
 if(a){const info=document.createElement('p');info.textContent=a.storeName+' · '+(a.twoFactorEnabled?'التحقق بخطوتين مفعّل':'التحقق بخطوتين غير مفعّل');form.prepend(info);}
 if(!id&&!form.elements.store.options.length)form.querySelector('[role=alert]').textContent='أنشئ متجرًا أولًا من قسم المتاجر.';
};
submits.account=async d=>{
 const fields=editing?['name','email','status']:['name','email','status','store','password','password_confirmation'];
 const payload=Object.fromEntries(fields.map(key=>[key,d[key]]));if(editing)payload.version=Number(d.version);
 try{await NexoraAdminClient.request('/admin/dashboard/vendors'+(editing?'/'+editing:''),editing?'PUT':'POST',payload);sessionStorage.setItem('nx.admin.notice','حُفظ حساب التاجر');location.reload();}
 finally{for(const input of panel.querySelectorAll('input[type=password]'))input.value='';}
};

actions.orderSettings=async()=>{const result=await NexoraAdminClient.request('/admin/dashboard/order-settings');modal('رسوم توصيل المول',result.html);};
submits.orderSettings=async d=>{await NexoraAdminClient.request('/admin/dashboard/order-settings','PATCH',{version:Number(d.version),delivery_fee:d.delivery_fee},false);panel.close();notify('حُفظت رسوم التوصيل للطلبات الجديدة');};

actions.account=id=>{const account=s.d.accounts.find(a=>a.id===id);if(account?.role==='officer')return actions.officerAccount(id);if(id)return actions.vendorAccount(id);modal('نوع الحساب الجديد',button('حساب تاجر','vendorAccount','','primary')+' '+button('موظف التجميع','officerAccount'));};
actions.officerAccount=id=>{if(!NexoraAdminClient.state.abilities.includes('staff.manage'))throw Error('لا تملك صلاحية إدارة الموظفين.');const a=s.d.accounts.find(a=>a.id===id&&a.role==='officer');modal(a?'تعديل حساب الموظف':'حساب موظف التجميع',document.querySelector('#adminOfficerAccountFields').innerHTML,'officerAccount',a?.recordId||'');const f=panel.querySelector('form');for(const key of ['name','email','status','version'])if(a)f.elements[key].value=a[key];document.querySelector('#officerAccountPassword').hidden=!!a;for(const e of document.querySelectorAll('#officerAccountPassword input'))e.disabled=!!a;};
submits.officerAccount=async d=>{const fields=editing?['name','email','status','version']:['name','email','status','password','password_confirmation'];const payload=Object.fromEntries(fields.map(k=>[k,d[k]]));if(editing)payload.version=Number(d.version);try{await NexoraAdminClient.request('/admin/dashboard/officers'+(editing?'/'+editing:''),editing?'PUT':'POST',payload,false);sessionStorage.setItem('nx.admin.notice','حُفظ حساب الموظف');location.reload();}finally{for(const e of panel.querySelectorAll('input[type=password]'))e.value='';}};
