'use strict';
const stateNames={active:'نشط',pending:'بانتظار الموافقة',paused:'موقوف',ended:'منتهٍ',soon:'قريب الانتهاء',upcoming:'قادم',open:'منشور تلقائياً',approved:'معتمد',rejected:'مرفوض',stopped:'موقوف إدارياً'};

const categories=()=>(
  liveManagement()
    ? (NexoraAdminClient.state.data?.categories||[])
    : NexoraMallData.categories
).map(c=>[c.id,c.name]);

const liveManagement=()=>window.NexoraAdminClient?.state.authenticated===true;
const canManage=operation=>!liveManagement()||NexoraAdminClient.state.abilities.includes('store.'+operation);
function managementForm(kind,id,record){
 const template=document.querySelector(kind==='store'?'#adminStoreFields':'#adminFloorFields');
 if(!template)throw Error('لا تملك صلاحية هذه العملية.');
 modal(kind==='store'?(id?'تعديل المتجر':'إضافة متجر'):(id?'بيانات الطابق':'طابق إداري جديد'),template.innerHTML,kind,id);
 const form=panel.querySelector('form');

if(kind==='store'&&record?.category){
  const categoryField=form.elements.namedItem('category');

  if(categoryField){
    const exists=Array.from(categoryField.options)
      .some(option=>option.value===record.category);

    if(!exists){
      categoryField.add(
        new Option(
          'القسم الحالي (غير متاح للاختيار الجديد): '+record.category,
          record.category
        )
      );
    }
  }
}

 if(record)for(const [key,value] of Object.entries(record)){if(form.elements.namedItem(key))form.elements.namedItem(key).value=value;}
 form.elements.version.value=record?.version??'';
 if(kind==='store'&&record)form.elements.state.value=record.adminState;
 if(kind==='store'&&!M.floors.length)form.querySelector('[role=alert]').textContent='أضف طابقًا أولًا من قسم الطوابق والإشغال.';
}

async function saveManagement(kind,data){
 const form=panel.querySelector('form');
 const url='/admin/dashboard/'+(kind==='store'?'stores':'floors')+(editing?'/'+editing:'');

 if(kind==='store'){
  const payload=new FormData(form);
  if(editing){
   payload.set('_method','PUT');
  }else{
   payload.delete('version');
  }
  await NexoraAdminClient.request(url,'POST',payload);
 }else{
  const fields=['name','capacity'];
  const payload=Object.fromEntries(fields.map(key=>[key,data[key]]));
  if(editing)payload.version=Number(form.elements.version.value);
  await NexoraAdminClient.request(url,editing?'PUT':'POST',payload);
 }

 sessionStorage.setItem('nx.admin.notice','حُفظ التحديث');
 location.reload();
}

const term=c=>c.history.at(-1);
const storeById=id=>s.stores.find(st=>st.id===id);
const statusPill=k=>tag(stateNames[k]||k,['active','approved'].includes(k)?'green':'amber');
const vendorBaseline=id=>Object.fromEntries(['name','description','category'].map(k=>[k,s.vendors[id]?.settings[k]||'']));
const adminStore=st=>({vendorBaseline:vendorBaseline(st.id),name:st.name,description:st.description,category:st.category,floor:st.floor,unit:st.unit||'',state:st.adminState});
const roleNames={customer:'زبون',vendor:'تاجر',admin:'مدير المول',officer:'موظف التجميع'};
const noteField=(key,label,value='')=>`<label class="field">${label}<textarea name="${key}" maxlength="1500">${esc(value)}</textarea></label>`;
function pair(label,v){return '<div class="datum"><small>'+label+'</small><strong>'+v+'</strong></div>';}
function row(main,sub,end){return `<div class="record"><div class="grow"><strong>${main}</strong><small>${sub}</small></div><div class="actions">${end}</div></div>`;}
pages.stores=()=>{
 const f=getFilter(),items=s.stores.filter(st=>(st.name+' '+st.id).toLowerCase().includes(f.q.toLowerCase())&&(!f.status||st.adminState===f.status)&&(!f.category||st.category===f.category));
 topAction(canManage('create')?button(icon('plus')+' إضافة متجر','store','','primary'):'');
 return '<section class="card">'+filters(field('q','بحث بالاسم أو المعرّف',f.q)+select('status','الحالة',[['','كل الحالات'],...['active','paused','pending'].map(k=>[k,stateNames[k]])],f.status)+select('category','التصنيف',[['','كل الفئات'],...categories()],f.category))+
 items.map(st=>row(esc(st.name),esc(catName(st.category)+' · '+(st.unit||'موقع غير محدد')),statusPill(st.adminState)+button('التفاصيل','storeDetail',st.id))).join('')+(items.length?'':empty('لا توجد متاجر مطابقة'))+'</section>';
};
actions.storeDetail=id=>{
 const st=storeById(id),goods=s.goods.filter(p=>p.storeId===id),orders=s.orders.flatMap(o=>o.subOrders.filter(g=>g.storeId===id));
 modal(st.name,`<div class="facts">${pair('معرّف المتجر','<bdi>'+esc(st.id)+'</bdi>')}${pair('الحالة',statusPill(st.adminState))}${pair('الطابق',esc(M.floors.find(f=>f.id===st.floor)?.name||st.floor))}${pair('العمولة الحالية',n(M.effective(id,Date.now(),s.vendors[id].rates,s.d))+'٪')}</div><p data-no-localization>${esc(st.description)}</p><h3>منتجات المتجر (${n(goods.length)})</h3>${goods.map(p=>row(esc(p.name),esc(p.category),cash(Math.round(p.price*100)))).join('')||empty('لا توجد منتجات')}<h3>الطلبات الفرعية (${n(orders.length)})</h3>${orders.map(g=>row(esc(g.id),esc(A.states[g.status]),button('عرض الطلب','order',g.parentId))).join('')||empty('لا توجد طلبات')}<h3>العقود المرتبطة</h3>${Object.values(s.d.contracts).filter(c=>c.storeId===id).map(c=>row(esc(c.id),esc(term(c).end),button('سجل العقد','contractDetail',c.id))).join('')||'<p>لا يوجد عقد مرتبط.</p>'}<div class="actions">${canManage('update')?button('تعديل المتجر','store',id):''}${canManage('update')?button(st.adminState==='active'?'إيقاف المتجر':st.adminState==='pending'?'الموافقة على الانضمام':'تفعيل المتجر','toggleStore',id,'primary'):''}</div>`,'',id);
};
actions.store=id=>{const st=storeById(id);
 if(liveManagement())return managementForm('store',id,st);
 modal(id?'تعديل المتجر':'إضافة متجر',field('name','اسم المتجر',st?.name,'required maxlength="100"')+'<div class="fields">'+select('category','الفئة',categories(),st?.category)+select('floor','الطابق',M.floors.map(f=>[f.id,f.name]),st?.floor)+'</div>'+field('unit','الوحدة أو الموقع الإداري',st?.unit,'maxlength="100"')+noteField('description','وصف المتجر',st?.description)+select('state','حالة المتجر',[['pending','طلب انضمام'],['active','نشط'],['paused','موقوف']],st?.adminState||'pending'),'store',id);};
submits.store=d=>{if(liveManagement())return saveManagement('store',d);if(!d.name)throw Error('أدخل اسم المتجر.');const id=editing||'mall-'+uid().slice(0,12);return commit(db=>{db.stores[id]={...d,vendorBaseline:vendorBaseline(id)};});};
actions.toggleStore=async id=>{
 const st=storeById(id),state=st.adminState==='active'?'paused':'active';
 if(liveManagement()){
  await NexoraAdminClient.request('/admin/dashboard/stores/'+id+'/state','PATCH',{state,version:st.version});
  sessionStorage.setItem('nx.admin.notice','حُفظ التحديث');location.reload();return;
 }
 return commit(db=>{db.stores[id]={...adminStore(st),state};});
};
pages.floors=()=>{topAction(canManage('create')?button(icon('plus')+' إضافة طابق','floor','','primary'):'');
 return '<section class="spatial card"><div>'+icon('floors')+'<h2>توزيع المتاجر داخل المول</h2><p>تعرض هذه البيانات التوزيع الإداري.</p></div></section><div class="floor-grid">'+M.floors.map(f=>{
 const stores=s.stores.filter(st=>st.floor===f.id),occupied=stores.filter(st=>st.adminState==='active').length;
 return `<section class="card"><div class="card-head"><h2>${esc(f.name)}</h2>${canManage('update')?button('تعديل','floor',f.id):''}</div><p>${f.capacity?(liveManagement()?'الإشغال ':'الإشغال التجريبي ')+n(occupied)+' من '+n(f.capacity)+' وحدات':'متاجر نشطة '+n(occupied)+' · السعة غير محددة'}</p>${f.capacity?'<progress value="'+occupied+'" max="'+f.capacity+'"></progress>':''}${stores.map(st=>row(esc(st.name),esc(catName(st.category)+' · '+(st.unit||'غير محدد')),statusPill(st.adminState))).join('')||empty('لا توجد متاجر في هذا الطابق')}</section>`;
 }).join('')+'</div>';};
actions.floor=id=>{const f=M.floors.find(x=>x.id===id);if(liveManagement())return managementForm('floor',id,f);modal(id?'بيانات الطابق':'طابق إداري جديد',field('name','اسم الطابق',f?.name,'required maxlength="80"')+field('capacity','إجمالي الوحدات التجريبية (0 لغير محدد)',f?.capacity||0,'type="number" min="0" max="10000" required'),'floor',id);};
submits.floor=d=>{if(liveManagement())return saveManagement('floor',d);if(!d.name)throw Error('أدخل اسم الطابق.');const id=editing||'F-'+uid().slice(0,8),occupied=s.stores.filter(st=>st.floor===id&&st.adminState==='active').length;if(+d.capacity&&+d.capacity<occupied)throw Error('السعة أقل من عدد المتاجر النشطة.');return commit(db=>db.floors[id]={name:d.name,capacity:Number(d.capacity)});};
pages.orders=()=>{
 const f=getFilter(),orders=s.orders.filter(o=>A.matches(o,f));
 return '<section class="card">'+filters(field('q','رقم رئيسي أو فرعي',f.q)+select('store','المتجر',[['','كل المتاجر'],...storeOptions()],f.store)+select('status','حالة الطلب الرئيسي',[['','كل الحالات'],...A.states.map((l,i)=>[i,l])],f.status)+field('from','من',f.from,'type="date"')+field('to','إلى',f.to,'type="date"'))+
 orders.map(o=>row('<bdi>'+esc(o.id)+'</bdi>',esc(M.localDay(Date.parse(o.createdAt)))+' · '+n(o.subOrders.length)+' متاجر',tag(A.states[o.status])+cash(Math.round(o.total*100))+button('التفاصيل','order',o.id))).join('')+(orders.length?'':empty('لا توجد طلبات مطابقة','تظهر الطلبات بعد تأكيد الزبون للسلة.'))+'</section>';};
actions.order=id=>{const o=s.orders.find(o=>o.id===id);if(!o)return;
 modal('تفاصيل الطلب',`<div class="facts">${pair('الرقم الرئيسي','<bdi>'+esc(o.id)+'</bdi>')}${pair('الزبون',esc(o.customer?.name||'زائر'))}${pair('الاستلام',o.method==='delivery'?'توصيل محلي':'من المول')}${pair('حالة الطلب',tag(A.states[o.status]))}</div><p>جاهز للتجميع أو بعده · ${n(o.subOrders.filter(g=>g.status>=3&&g.status!==7).length)} من ${n(o.subOrders.length)} فروع</p>${o.subOrders.map(g=>`<section class="sub"><h3>${esc(g.storeName)}</h3><bdi>${esc(g.id)}</bdi> ${tag(A.states[g.status])}${g.items.map(i=>row(esc(i.name),esc([i.colorName,i.size].filter(Boolean).join(' · ')),n(i.quantity)+' × '+cash(Math.round(i.price*100)))).join('')}<strong>إجمالي المتجر ${cash(Math.round(g.total*100))}</strong></section>`).join('')}<p>الإجمالي شامل رسوم الاستلام المطبقة ${cash(Math.round(o.total*100))}</p>${o.cancelled?'<p>أُلغي الطلب · '+esc(o.cancellationReason)+'</p>':o.paymentStatus==='paid'?'<p>تم التحصيل نقدًا · <bdi>'+esc(o.payment?.id)+'</bdi></p>':''}${o.canCancel?'<div class="actions">'+button('إلغاء الطلب','cancelOrder',o.id)+'</div>':''}`);};
pages.contracts=()=>{topAction(button(icon('plus')+' عقد جديد','contract','','primary'));const f=getFilter(),cs=Object.values(s.d.contracts).filter(c=>(!f.status||A.contractState(c)===f.status)&&(!f.store||c.storeId===f.store));
 return '<section class="card">'+filters(select('store','المتجر',[['','كل المتاجر'],...storeOptions()],f.store)+select('status','حالة العقد',[['','كل الحالات'],...['active','soon','ended','upcoming','paused'].map(k=>[k,stateNames[k]])],f.status))+cs.map(c=>row(esc(storeName(c.storeId)),esc(c.id+' · '+term(c).start+' — '+term(c).end),statusPill(A.contractState(c))+n(term(c).rate)+'٪'+button('إدارة العقد','contractDetail',c.id))).join('')+(cs.length?'':empty('لا توجد عقود مطابقة','يمكن إنشاء عقد وربطه بمتجر موجود.'))+'</section>';
};
actions.contractDetail=id=>{const c=s.d.contracts[id];modal('سجل العقد '+c.id,`<h3>${esc(storeName(c.storeId))}</h3><ol class="audit">${[...c.history].reverse().map(h=>`<li><strong>${esc(h.action||'تعديل')} · ${n(h.rate)}٪</strong><small>${esc(new Date(h.at).toLocaleString('ar-SY-u-nu-latn'))}</small><p><bdi>${esc(h.start+' — '+h.end)}</bdi><br>${esc(h.note)}</p></li>`).join('')}</ol><div class="actions">${button('تعديل','contract',id)}${button('تجديد','renew',id)}${!term(c).paused?button('إيقاف العقد','stopContract',id):''}</div>`,'',id);};
async function contractForm(id,renew=false){if(liveManagement()){const result=await NexoraAdminClient.request('/admin/dashboard/contracts/'+(id?encodeURIComponent(id)+(renew?'/renew':'/edit'):'create'));modal(renew?'تجديد العقد':id?'تعديل العقد':'عقد جديد',result.html,renew?'renew':'contract',id);return;}const c=s.d.contracts[id],h=c&&term(c),now=M.localDay(Date.now());
 modal(renew?'تجديد العقد':id?'تعديل العقد':'عقد جديد',(id?'<p>'+esc(storeName(c.storeId))+' · '+esc(c.id)+'</p>':select('store','المتجر',storeOptions(),''))+'<div class="fields">'+field('start','بداية العقد',renew&&h.end<now?now:h?.start||now,'required type="date"')+field('end','نهاية العقد',renew?'':h?.end||'','required type="date"')+'</div>'+field('rate','عمولة المول ٪',h?.rate??s.d.defaults.at(-1)?.rate??5,'type="number" min="0" max="100" step=".01" required')+noteField('note','ملاحظات إدارية',h?.note)+'<p>يسري أثر التعديل على الطلبات اللاحقة لتوقيت الحفظ وضمن مدة العقد.</p>',renew?'renew':'contract',id);}
actions.contract=id=>contractForm(id);actions.renew=id=>contractForm(id,true);
async function saveContract(d,renew){if(liveManagement()){const payload={start:d.start,end:d.end,rate:d.rate,note:d.note};if(editing)payload.version=Number(d.version);if(!editing||renew)payload.token=d.token;if(!editing)payload.store=Number(d.store);return financialWrite('/admin/dashboard/contracts'+(editing?'/'+encodeURIComponent(editing)+(renew?'/renew':''):''),editing&&!renew?'PUT':'POST',payload);}const c=s.d.contracts[editing],id=editing||'CT-'+uid().slice(0,8),storeId=c?.storeId||d.store;
 if(d.end<d.start||(renew&&d.end<=term(c).end))throw Error('تحقّق من مدة العقد، ويجب أن يتجاوز التجديد تاريخ النهاية السابق.');
 if(Object.values(s.d.contracts).some(other=>other.id!==id&&other.storeId===storeId&&!term(other).paused&&d.start<=term(other).end&&d.end>=term(other).start))throw Error('يوجد عقد آخر لهذا المتجر يغطي هذه الفترة.');
 return commit(db=>{const contract=db.contracts[id]||(db.contracts[id]={id,storeId,history:[]});contract.history.push({at:Date.now(),start:d.start,end:d.end,rate:Number(d.rate),note:d.note,paused:false,action:renew?'تجديد':c?'تعديل':'إنشاء'});});}
submits.contract=d=>saveContract(d,false);submits.renew=d=>saveContract(d,true);
actions.stopContract=id=>liveManagement()?financialWrite('/admin/dashboard/contracts/'+encodeURIComponent(id)+'/stop','POST',{version:s.d.contracts[id].version}):commit(db=>{const c=db.contracts[id];c.history.push({...term(c),at:Date.now(),paused:true,action:'إيقاف'});});

actions.cancelOrder=id=>{const order=s.orders.find(o=>o.id===id);if(!order?.canCancel)throw Error('الإلغاء غير متاح لهذه الحالة.');modal('إلغاء الطلب','<p>يُلغى الطلب كاملاً وتُعاد الكميات مرة واحدة. تأكد من إعادة الطرود المستلمة إلى متاجرها.</p><input type="hidden" name="version" value="'+order.version+'">'+noteField('reason','سبب الإلغاء',''),'cancelOrder',id);const reason=panel.querySelector('[name=reason]');reason.required=true;reason.minLength=3;reason.maxLength=1000;};
submits.cancelOrder=async d=>{try{const result=await NexoraAdminClient.request('/admin/dashboard/orders/'+encodeURIComponent(editing)+'/cancel','POST',{version:Number(d.version),reason:d.reason},false);NexoraAdminClient.state.data.orders=result.orders;panel.close();render();notify(result.message);}catch(error){if(error.status===419)await NexoraAdminClient.request('/auth/csrf').catch(()=>{});throw error;}};

async function financialWrite(path,method,payload){
 try{const result=await NexoraAdminClient.request(path,method,payload,false);sessionStorage.setItem('nx.admin.notice',result.message);location.reload();}
 catch(error){if(error.status===419)await NexoraAdminClient.request('/auth/csrf').catch(()=>{});if(NexoraAdminClient.state.abilities.includes('report.view')){try{const result=await NexoraAdminClient.request('/admin/dashboard/finance');NexoraAdminClient.state.data.finance=result.finance;}catch{}}throw error;}
}
actions.payouts=async()=>{const result=await NexoraAdminClient.request('/admin/dashboard/finance');NexoraAdminClient.state.data.finance=result.finance;const wallets=Object.values(result.finance.wallets),entries=wallets.flatMap(w=>w.payouts.map(p=>({...p,storeName:w.name}))).sort((a,b)=>b.paidAt.localeCompare(a.paidAt));modal('التسويات النقدية',(NexoraAdminClient.state.abilities.includes('wallet.settle')?'<div class="actions">'+button('تسجيل صرف نقدي','payout','','primary')+'</div>':'')+entries.map(p=>row(esc(p.storeName)+' · <bdi>'+esc(p.id)+'</bdi>',esc(p.receiver)+' · '+esc(p.paymentReference)+' · '+esc(new Date(p.paidAt).toLocaleString('ar-SY-u-nu-latn')),cash(Math.round(Number(p.amount)*100)))).join('')+(entries.length?'':empty('لا توجد تسويات نقدية','تُسجل بعد دفع المستحقات فعليًا.')));};
actions.payout=async()=>{const result=await NexoraAdminClient.request('/admin/dashboard/finance/payouts/create');modal('تسجيل تسوية نقدية',result.html,'payout');const f=panel.querySelector('form');const update=()=>{const o=f.elements.store.selectedOptions[0];f.elements.version.value=o?.dataset.version||'';f.elements.amount.max=o?.dataset.balance||'0';};f.elements.store.onchange=update;update();};
submits.payout=d=>financialWrite('/admin/dashboard/finance/payouts','POST',{store:Number(d.store),version:Number(d.version),token:d.token,amount:d.amount,receiver_name:d.receiver_name,payment_reference:d.payment_reference,confirmed:d.confirmed==='1'});
