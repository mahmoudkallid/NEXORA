(() => {
  'use strict';
  const D=PlatformOwner,A=OwnerAnalytics;
  const h=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const n=v=>Number(v).toLocaleString('ar-SY-u-nu-latn'),money=c=>n(c/100)+' $',date=t=>D.validDate(t)?new Date(t).toLocaleDateString('ar-SY-u-nu-latn'):'غير مسجّل';
  const labels={active:'نشط',paused:'موقوف',blocked:'محظور',archived:'محذوف',pending:'طلب انضمام',unknown:'غير مسجّل'};
  const badge=k=>'<span class="badge '+h(k)+'">'+h(labels[k]||k)+'</span>';
  const img=v=>v.startsWith('data:')||v.startsWith('/owner/malls/')||v.startsWith('/owner/platform/')?h(v):'../assets/'+h(v);
  const btn=(act,text,id='',cls='secondary')=>'<button class="'+cls+'" data-act="'+act+'" data-id="'+h(id)+'">'+text+'</button>';
  const empty=(s)=>'<div class="empty">'+h(s)+'</div>';
  const option=(v,text,current)=>'<option value="'+h(v)+'" '+(v===current?'selected':'')+'>'+h(text)+'</option>';
  const select=(id,title,items,current)=>'<label>'+title+'<select name="'+id+'">'+items.map(([v,t])=>option(v,t,current)).join('')+'</select></label>';
  const input=(id,title,v='',attrs='')=>'<label>'+title+'<input name="'+id+'" value="'+h(v)+'" '+attrs+'></label>';
  const kpi=(label,value,note='',tab='')=>'<'+(tab?'a href="#'+tab+'"':'div')+' class="kpi"><small>'+label+'</small><strong>'+value+'</strong><span>'+note+'</span></'+(tab?'a':'div')+'>';
  const title=(heading,extra='')=>'<div class="heading"><h1>'+heading+'</h1>'+extra+'</div>';
  const cents=o=>Math.round(o.total*100);
  function chart(bins,field,label,currency=false){
    const width=580,height=120,pad=8,max=Math.max(1,...bins.map(b=>b[field])),points=bins.map((b,i)=>[pad+(width-2*pad)*(bins.length===1?.5:i/(bins.length-1)),height-pad-b[field]/max*(height-2*pad)]);
    const coords=points.map(p=>p.join(',')).join(' ');
    return '<figure><figcaption>'+label+'</figcaption><svg role="img" aria-label="'+label+'" class="chart" dir="ltr" viewBox="0 0 580 120" preserveAspectRatio="none"><path class="grid" d="M0 20H580 M0 65H580 M0 112H580"/><polygon points="'+points[0][0]+',116 '+coords+' '+points.at(-1)[0]+',116"/><polyline pathLength="1" points="'+coords+'"/></svg><label class="probe">تفاصيل يوم <input type="range" min="0" max="'+(bins.length-1)+'" value="'+(bins.length-1)+'" data-chart="'+field+'"><output>'+h(bins.at(-1).day)+' · '+(currency?money(bins.at(-1)[field]):n(bins.at(-1)[field]))+'</output></label><div class="axis"><bdi>'+bins[0].day+'</bdi><bdi>'+bins.at(-1).day+'</bdi></div></figure>';
  }
  function overview(s,ui){
    const visible=s.malls.filter(m=>m.state!=='archived'),active=visible.filter(m=>m.state==='active');
    const customers=s.customers.filter(c=>c.state!=='archived'),blocked=customers.filter(c=>c.state==='blocked').length;
    const r=A.report(s,A.period(7)),net=visible.filter(m=>s.d.settings.showPaused||m.state==='active');
    if(s.d.settings.order==='activity')net.sort((a,b)=>s.orders.filter(o=>D.mallOf(o)===b.id).length-s.orders.filter(o=>D.mallOf(o)===a.id).length);
    else net.sort((a,b)=>a.name.localeCompare(b.name,'ar'));
    return '<section class="hero"><div class="hero-body"><small>شبكة المولات</small><h1>نظرة على المنصة</h1><p>'+n(active.length)+' مول نشط ضمن شبكة '+h(s.d.settings.name)+'</p><div class="network">'+(net.map(m=>btn('detailMall','<i></i>'+h(m.name),m.id,'node')).join('')||'لا توجد مولات ظاهرة حالياً')+'</div></div></section><div class="section-title"><h2>أداء المنصة</h2><span>جميع الفترات</span></div><div class="metrics">'+[
      kpi('المولات المسجّلة',n(visible.length),n(active.length)+' نشط · '+n(visible.length-active.length)+' موقوف','malls'),
      kpi('المتاجر المسجّلة',n(s.stores.length),n(s.stores.filter(st=>st.adminState==='active').length)+' متجر نشط','stores'),
      kpi('حسابات الزبائن',n(customers.length),n(blocked)+' محظور','customers'),
      kpi('الطلبات الرئيسية',n(s.orders.length),n(s.orders.filter(o=>o.status===6).length)+' مكتمل','orders'),
      kpi('قيمة الطلبات المسجّلة',money(s.orders.filter(o=>o.status!==7&&!o.cancelled).reduce((v,o)=>v+cents(o),0)),'تجريبية · شاملة رسوم التوصيل','reports')
    ].join('')+'</div><div class="split"><section class="panel"><h2>حركة الطلبات</h2>'+chart(r.bins,'orders','آخر سبعة أيام')+'</section><section class="panel"><h2>ملخص الشبكة</h2>'+r.malls.filter(m=>m.state!=='archived').slice(0,4).map(m=>'<div class="line"><strong>'+h(m.name)+'</strong><span>'+n(m.orders)+' طلب · '+n(m.stores)+' متجر</span></div>').join('')+(s.d.settings.alerts?'<p class="note">للمراجعة · '+n(blocked)+' حساب محظور و'+n(visible.length-active.length)+' مول موقوف</p>':'')+'</section></div>';
  }
  function mallActions(m){
    return btn('detailMall','التفاصيل',m.id)+(D.allowed('mall.update')?(m.state==='archived'?btn('mall-active','استعادة',m.id)+btn('purgeMall','حذف نهائي',m.id,'warn'):btn('editMall','تعديل',m.id)+btn(m.state==='active'?'mall-paused':'mall-active',m.state==='active'?'إيقاف':'تفعيل',m.id)+btn('mall-archived','حذف',m.id,'warn')):'');
  }
  function listMalls(s,ui){
    const list=s.malls.filter(m=>(ui.mallState==='all'||(ui.mallState==='current'?m.state!=='archived':ui.mallState===m.state))&&(m.name+' '+m.city).includes(ui.mallQ));
    return title('إدارة المولات',D.allowed('mall.create')?btn('addMall','＋ إضافة مول','','primary'):'')+'<div class="filters">'+input('mallQ','البحث بالاسم أو المدينة',ui.mallQ,'type="search"')+select('mallState','حالة المول',[['current','المولات المسجّلة'],['active','نشط'],['paused','موقوف'],['archived','المحذوفات'],['all','الكل']],ui.mallState)+'</div><div class="cards">'+(list.map(m=>'<article class="mall"><div class="cover"><img alt="" src="'+img(m.image)+'">'+badge(m.state)+'</div><div class="mall-body"><small>'+h(m.city)+'</small><h2>'+h(m.name)+'</h2><div class="line"><span>'+n(s.stores.filter(st=>D.storeMall(st)===m.id).length)+' متجر</span><span>'+n(s.orders.filter(o=>D.mallOf(o)===m.id).length)+' طلب</span></div><small>تاريخ الإضافة · '+date(m.createdAt)+'</small><div class="actions">'+mallActions(m)+'</div></div></article>').join('')||empty('لا توجد مولات تطابق البحث.'))+'</div>';
  }
  function customerFacts(c,s){
    const orders=s.orders.filter(o=>o.owner===c.id).sort((a,b)=>Date.parse(b.createdAt)-Date.parse(a.createdAt));
    return {orders:orders.length,spend:money(orders.filter(o=>o.status!==7&&!o.cancelled).reduce((v,o)=>v+cents(o),0)),latest:date(orders[0]?.createdAt)};
  }
  function customers(s,ui){
    const list=s.customers.filter(c=>(ui.customerState==='all'||(ui.customerState==='current'?c.state!=='archived':ui.customerState===c.state))&&[c.name,c.email,c.id].join(' ').toLowerCase().includes(ui.customerQ.toLowerCase()));
    return title('زبائن المنصة')+'<div class="filters">'+input('customerQ','بحث بالاسم أو البريد أو المعرّف',ui.customerQ,'type="search"')+select('customerState','حالة الحساب',[['current','الحسابات الحالية'],['active','نشط'],['blocked','محظور'],['archived','المحذوفات'],['all','الكل']],ui.customerState)+'</div><div class="panel">'+(list.map(c=>{const k=customerFacts(c,s);return '<article class="row"><div><strong>'+h(c.name)+'</strong><small><bdi>'+h(c.email||c.id)+'</bdi></small></div>'+badge(c.state)+'<div>'+n(k.orders)+' طلب<small>'+k.spend+'</small></div>'+btn('detailCustomer','فتح الحساب',c.id)+'</article>';}).join('')||empty('لا توجد حسابات مطابقة. تظهر حسابات الزبائن المسجلة في المنصة.'))+'</div>';
  }
  function stores(s){
    const count=state=>s.stores.filter(st=>st.adminState===state).length;
    const ranked=s.malls.map(m=>({...m,count:s.stores.filter(st=>D.storeMall(st)===m.id).length})).sort((a,b)=>b.count-a.count);
    return title('متاجر الشبكة')+'<div class="metrics three">'+kpi('إجمالي المتاجر',n(s.stores.length))+kpi('نشطة',n(count('active')))+kpi('موقوفة',n(count('paused')),n(count('pending'))+' بانتظار الموافقة')+'</div><section class="panel"><h2>توزيع المتاجر حسب المول</h2>'+ranked.map(m=>'<div class="line"><strong>'+h(m.name)+'</strong><span>'+n(m.count)+' متجر</span>'+'</div>').join('')+'</section>';
  }
  function orders(s){
    const done=s.orders.filter(o=>o.status===6).length;
    return title('طلبات المنصة')+'<div class="metrics three">'+kpi('طلبات رئيسية',n(s.orders.length))+kpi('مكتملة',n(done))+kpi('قيد المعالجة',n(s.orders.length-done))+'</div><section class="panel"><h2>سجل الطلبات الرئيسية</h2>'+(s.orders.slice().sort((a,b)=>Date.parse(b.createdAt)-Date.parse(a.createdAt)).map(o=>'<article class="row"><div><strong><bdi>'+h(o.id)+'</bdi></strong><small>'+date(o.createdAt)+'</small></div><span>'+h(s.malls.find(m=>m.id===D.mallOf(o))?.name||D.mallOf(o))+'</span><span>'+n(o.subOrders.length)+' فروع · '+h(VendorOrders.status[o.status])+'</span><bdi>'+money(cents(o))+'</bdi></article>').join('')||empty('يظهر أول طلب هنا بعد تأكيد الشراء من واجهة الزبون.'))+'</section>';
  }
  function reports(s,ui){
    const r=A.report(s,ui.range);const metrics=r.malls.map(m=>'<tr><th>'+h(m.name)+'</th><td>'+badge(m.state)+'</td><td>'+n(m.stores)+'</td><td>'+n(m.orders)+'</td><td>'+money(m.sales)+'</td></tr>').join('');
    return title('التقارير العامة','<div class="actions">'+btn('csv','تصدير CSV')+btn('print','طباعة / PDF')+'</div>')+'<form class="filters" id="range">'+select('period','الفترة',[['7','آخر 7 أيام'],['30','آخر 30 يوماً'],['90','آخر 90 يوماً'],['custom','فترة مخصصة']],ui.period)+input('from','من',ui.range.from,'type="date" required')+input('to','إلى',ui.range.to,'type="date" required')+'<button>تطبيق الفترة</button></form><p class="print-only">'+h(ui.range.from)+' — '+h(ui.range.to)+'</p><section class="panel"><h2>مقارنة أداء المولات</h2><table><thead><tr><th>المول</th><th>الحالة</th><th>متاجر حالية</th><th>طلبات الفترة</th><th>قيمة الطلبات</th></tr></thead><tbody>'+metrics+'</tbody></table></section><div class="split charts">'+[['orders','نشاط الطلبات'],['sales','قيمة الطلبات'],['malls','إضافات المولات المؤرخة'],['customers','تسجيلات الزبائن المؤرخة']].map(([field,label])=>'<section class="panel">'+(field==='malls'&&!s.malls.some(m=>D.validDate(m.createdAt))||field==='customers'&&!s.customers.some(c=>D.validDate(c.createdAt))?'<h2>'+label+'</h2>'+empty('لا تتوفر تواريخ تسجيل محفوظة لرسم السلسلة.') :chart(r.bins,field,label,field==='sales'))+'</section>').join('')+'</div>';
  }
  function settings(s){
    const v=s.d.settings;
    return title('إعدادات المنصة')+'<form class="panel form" id="settings">'+input('name','اسم المنصة',v.name,'required maxlength="80"')+input('contact','معلومات الاتصال',v.contact,'maxlength="180"')+input('logo','شعار لوحة المنصة','','type="file" accept="image/png,image/jpeg,image/webp"')+(v.logo?'<label class="check"><input type="checkbox" name="removeLogo">إزالة الشعار المرفوع</label>':'')+select('order','ترتيب المولات في النظرة العامة',[['name','حسب الاسم'],['activity','حسب عدد الطلبات']],v.order)+'<label class="check"><input type="checkbox" name="showPaused" '+(v.showPaused?'checked':'')+'>إظهار المولات الموقوفة في شبكة النظرة العامة</label><label class="check"><input type="checkbox" name="alerts" '+(v.alerts?'checked':'')+'>إظهار تنبيهات المراجعة للمالك</label><p>تُطبّق هذه الإعدادات داخل لوحة المالك · إصدار الواجهة 8</p><button class="primary">حفظ الإعدادات</button></form>';
  }



function categories(s){
  // عرض الأقسام غير المحذوفة فقط
  const items=(s.categories||[]).filter(c=>!c.archived);

  return title(
    'إدارة الأقسام الرئيسية',
    btn('addCategory','＋ إضافة قسم','','primary')
  )+
  '<p class="note">إضافة وتعديل وترتيب أقسام منصة NEXORA</p>'+
  '<section class="panel">'+

  (items.map(c=>
    '<article class="row" style="'+
      'display:grid;'+
      'grid-template-columns:minmax(0,1fr) 105px minmax(0,1fr);'+
      'align-items:center;'+
      'gap:12px;'+
    '">'+

      '<div style="min-width:0">'+
        '<strong>'+h(c.name)+'</strong>'+
        
'<small>الترتيب: '+n(c.sortOrder)+'</small>'+

      '</div>'+

      '<div style="text-align:center">'+
        badge(c.isVisible?'active':'paused')+
      '</div>'+

      '<div class="actions" style="'+
        'display:flex;'+
        'justify-content:flex-end;'+
        'flex-wrap:wrap;'+
        'gap:8px;'+
      '">'+
        btn('editCategory','تعديل',c.id)+

'<button type="button" class="secondary" '+
  'data-translation-open="categories" '+
  'data-record="'+h(c.id)+'">'+
  'ترجمة'+
'</button>'+

        btn('toggleCategory',c.isVisible?'إخفاء':'إظهار',c.id)+
        btn('deleteCategory','حذف',c.id,'warn')+
      '</div>'+

    '</article>'
  ).join('')||empty('لا توجد أقسام مسجلة.'))+

  '</section>';
}



  
window.OwnerViews={h,n,money,img,date,badge,btn,select,input,customerFacts,overview,malls:listMalls,customers,stores,orders,reports,settings,categories};

})();
