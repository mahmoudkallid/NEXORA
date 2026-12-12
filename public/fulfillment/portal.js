(() => {
  'use strict';
  const F=Fulfillment, app=document.querySelector('#app'), notice=document.querySelector('#notice');
  const tabs={home:'غرفة العمليات',orders:'قائمة الطلبات',scanner:'استلام المتاجر',assembly:'تجميع الطرود',pickup:'الاستلام من المول',delivery:'التوصيل المحلي',events:'سجل الإشعارات'};
  const paths={home:'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',orders:'M5 3h14v18H5z M8 8h8 M8 12h8 M8 16h5',scanner:'M8 3H3v5 M16 3h5v5 M3 16v5h5 M21 16v5h-5 M3 12h18',assembly:'M2 7l10-5 10 5v10l-10 5-10-5z M2 7l10 5 10-5 M12 12v10 M7 4.5l10 5',pickup:'M3 10h18l-2-6H5z M5 10v11h14V10 M9 21v-7h6v7',delivery:'M2 5h12v12H2z M14 9h4l4 5v3h-8 M7 20a2 2 0 1 0 0-4 2 2 0 0 0 0 4 M18 20a2 2 0 1 0 0-4 2 2 0 0 0 0 4',events:'M12 3a8 8 0 0 1 8 8v4l2 3H2l2-3v-4a8 8 0 0 1 8-8z M9 21h6'};
  const icon=k=>'<svg aria-hidden="true" viewBox="0 0 24 24"><path d="'+paths[k]+'"/></svg>';
  const h=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const num=n=>Number(n).toLocaleString('ar-SY-u-nu-latn'), date=t=>new Date(t).toLocaleString('ar-SY-u-nu-latn',{dateStyle:'short',timeStyle:'short'});
  const money=n=>Number.isFinite(Number(n))?new Intl.NumberFormat('ar-SY-u-nu-latn',{style:'currency',currency:'USD'}).format(n):'غير مسجّل';
  const day=t=>{const d=new Date(t);return [d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');};
  const method=o=>({pickup:'استلام من المول',delivery:'توصيل محلي'}[o.method]||'غير محدد');
  const brand='<a class="brand" href="../index.html" aria-label="NEXORA، العودة إلى الرئيسية" lang="en">NEXORA<span>◆</span></a>';
  const link=(tab,id='')=>'#'+tab+(id?'?id='+encodeURIComponent(id):'');
  const button=(tab,id,label)=>'<a class="btn light" href="'+h(link(tab,id))+'">'+h(label)+'</a>';
  const empty=(title,copy='')=>'<div class="empty">'+icon('assembly')+'<strong>'+h(title)+'</strong><span>'+h(copy)+'</span></div>';
  const badge=o=>'<span class="badge '+(F.state(o)==='cancelled'?'review':F.state(o))+'">'+F.labels[F.state(o)]+'</span>';
  const eventLabels={pack:'اكتمل تجميع الطرد',pickup:'أصبح الطلب جاهزاً للاستلام',dispatch:'خرج الطرد للتوصيل',deliver:'اكتمل التسليم والتحصيل',cancel:'أُلغي الطلب وأعيد المخزون'};
  const filter={q:'',state:'',store:'',method:'',date:''};
  let rows=[], tab='home', selected='', days=7, noticeTimer;
  const option=(v,label,active)=>'<option value="'+h(v)+'" '+(active===v?'selected':'')+'>'+h(label)+'</option>';
  function toast(msg,error=false) {
    clearTimeout(noticeTimer);notice.textContent=msg;notice.className=error?'show error':'show';
    noticeTimer=setTimeout(()=>{notice.className='';},5200);
  }
  function artwork(){
    return '<div class="art" aria-hidden="true"><svg viewBox="0 0 300 180"><g class="gridlines"><path d="M5 133l120-62 153 74 M0 156l125-63 170 81 M48 175l118-60 M85 178l118-61 M6 110l139 68 M43 93l160 81"/></g><g class="parcel"><path fill="#e2b97f" d="M78 57l69-34 74 36-70 37z"/><path fill="#ab784b" d="M78 57l73 39v63l-73-40z"/><path fill="#c6925e" d="M151 96l70-37v64l-70 36z"/><path fill="#f3d8a3" d="M109 42l17-8 74 37-17 9z"/><path fill="#dabc8c" d="M183 80l17-9v22l-17 9z"/><path stroke="#704527" stroke-width="3" d="M90 99l22 12m-22-6 14 7"/></g></svg></div>';
  }
  const client=window.NexoraFulfillmentClient;
  const mallName=()=>client?.state.mall?.name||'مول الحمرا';
  const officerName=()=>client?.state.user?.name||sessionStorage.getItem(F.session);
  function login(){
    // Preserve the approved login markup; Laravel supplies identity in SQL mode.
    app.innerHTML=`<main class="fulfillment-template-login" id="main">
      <div class="fulfillment-glass-wrapper">
        <form id="login" autocomplete="off">
          <h1>دخول مركز التجميع</h1>
          <p class="fulfillment-login-subtitle">NEXORA · التجميع والتوصيل</p>
          <div class="input-box">
            <input type="text" name="officer" placeholder="اسم الموظف" aria-label="اسم الموظف التجريبي" required maxlength="60" value="موظف العمليات" autocomplete="username">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-4.7 0-8.5 2.5-8.5 5.5V22h17v-2.5c0-3-3.8-5.5-8.5-5.5z"/></svg>
          </div>
          <div class="input-box">
            <input type="password" name="credential" id="fulfillment-credential" placeholder="رمز الدخول التجريبي" aria-label="رمز الدخول التجريبي" required maxlength="64" autocomplete="off">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M18 9h-1V7a5 5 0 0 0-10 0v2H6a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2zM9 7a3 3 0 1 1 6 0v2H9zm4 10.7V19h-2v-1.3a2 2 0 1 1 2 0z"/></svg>
          </div>
          <div class="remember-forgot">
            <label for="fulfillment-show-credential"><input id="fulfillment-show-credential" type="checkbox"> إظهار الرمز</label>
            <a href="../index.html">العودة للرئيسية</a>
          </div>
          <p class="fulfillment-login-error" id="fulfillment-login-error" role="alert" hidden></p>
          <button class="btn" type="submit">دخول مركز العمليات</button>
          <div class="register-link"><p>دخول تجريبي فقط · الرمز: <strong dir="ltr">demo</strong></p></div>
        </form>
      </div>
    </main>`;
    if(client){const f=app.querySelector('#login');f.elements.officer.value='';f.elements.officer.type='email';f.elements.officer.maxLength=140;f.elements.officer.placeholder='البريد الإلكتروني';f.elements.officer.setAttribute('aria-label','بريد الموظف');f.elements.credential.maxLength=128;f.elements.credential.placeholder='كلمة المرور';f.elements.credential.setAttribute('aria-label','كلمة المرور');f.elements.credential.autocomplete='current-password';app.querySelector('.register-link p').textContent='حساب الموظف ينشئه مدير المول · التحقق بخطوتين اختياري';const box=app.querySelector('#fulfillment-login-error');if(client.state.status){box.textContent=client.state.status;box.hidden=false;}}

  }
  function shell(content){
    const nav=Object.entries(tabs).map(([k,v])=>'<a href="#'+k+'" '+(tab===k?'aria-current="page"':'')+'>'+icon(k)+v+'</a>').join('');
    app.innerHTML='<div class="workspace"><aside>'+brand+'<small>مركز التجميع والتوصيل</small><nav aria-label="التنقل الرئيسي">'+nav+'</nav><a class="back" href="../index.html">العودة للرئيسية ↗</a></aside><main id="main"><header><span>'+h(mallName())+' <i>/</i> '+tabs[tab]+'</span><div class="actions"><a class="logout btn" href="/fulfillment/security.html">أمان الحساب</a><button class="logout" data-action="logout">خروج · '+h(officerName())+'</button></div></header><div class="page">'+content+'</div></main></div>';
  }
  function timeline(o) {
    if(F.problem(o))return [{text:F.labels.review}];
    const f=o.fulfillment||{}, items=[];
    for(const g of o.subOrders.filter(g=>!o.cancelled&&g.status>=3&&g.status<=6))items.push({text:'اكتمل تجهيز '+(g.storeName||g.storeId)});
    if(!o.cancelled&&o.subOrders.every(g=>g.status>=3&&g.status<=6))items.push({text:'الطلب جاهز للتجميع'});
    for(const s of f.scans||[])items.push({text:'استلام فرع '+(o.subOrders.find(g=>g.id===s.id)?.storeName||s.store),at:s.at});
    if(f.scans?.length===o.subOrders.length)items.push({text:'اكتمل استلام جميع الفروع',at:f.scans.at(-1).at});
    for(const e of f.events||[])items.push({text:eventLabels[e.type],at:e.at});
    return items;
  }
  function home(){
    const counts=Object.fromEntries(Object.keys(F.labels).filter(k=>k!=='cancelled').map(k=>[k,rows.filter(o=>F.state(o)===k).length]));
    const packed=rows.filter(o=>!o.cancelled&&o.status>=4&&o.status<=6).length;
    const durations=rows.filter(o=>!F.problem(o)&&o.fulfillment?.scans.length && o.fulfillment.events.some(e=>e.type==='pack')).map(o=>(Date.parse(o.fulfillment.events.find(e=>e.type==='pack').at)-Date.parse(o.fulfillment.scans[0].at))/60000);
    const series=Array.from({length:days},(_,i)=>{const d=new Date();d.setDate(d.getDate()-days+1+i);return {date:day(d),n:0};});
    for(const o of rows)for(const e of timeline(o)){const bin=e.at&&series.find(b=>b.date===day(e.at));if(bin)bin.n++;}
    const peak=Math.max(1,...series.map(b=>b.n));
    const kpis=Object.entries(counts).map(([k,n])=>'<a class="metric" href="#orders" data-filter="'+k+'"><small>'+F.labels[k]+'</small><b>'+num(n)+'</b><span>↗</span></a>').join('');
    return '<section class="hero"><div><span class="eyebrow">'+h(mallName())+' · العمليات اللوجستية</span><h1>غرفة العمليات</h1><p>تابع جاهزية التجار وحركة الطرود حتى التسليم.</p><a class="btn ivory" href="#scanner">'+icon('scanner')+' استلام فروع المتاجر</a></div>'+artwork()+'</section><div class="sectionhead"><h2>حالة الطلبات</h2><span>'+num(rows.length)+' طلب رئيسي</span></div><div class="metrics">'+kpis+'</div><div class="split"><section class="card"><div class="sectionhead"><h2>نشاط العمليات</h2><select id="period" aria-label="فترة النشاط">'+[7,14,30].map(n=>option(String(n),num(n)+' أيام',String(days))).join('')+'</select></div><div class="bars">'+series.map(b=>'<div tabindex="0" title="'+b.date+' · '+b.n+'" aria-label="'+b.date+' · '+b.n+'"><i style="height:'+Math.round(90*b.n/peak)+'%"></i></div>').join('')+'</div><div class="axis"><bdi>'+series[0].date+'</bdi><bdi>'+series.at(-1).date+'</bdi></div><small>'+num(series.reduce((sum,b)=>sum+b.n,0))+' عمليات مسجلة في الفترة</small></section><section class="card"><h2>ملخص التجميع</h2>'+[['الطرود التي اكتمل تجميعها',num(packed)],['متوسط مدة التجميع',durations.length?num(Math.round(durations.reduce((a,b)=>a+b,0)/durations.length*10)/10)+' دقيقة':'لا تتوفر أوقات بعد'],['استلام من المول',num(rows.filter(o=>o.method==='pickup').length)],['توصيل محلي',num(rows.filter(o=>o.method==='delivery').length)]].map(([k,v])=>'<div class="line"><span>'+k+'</span><strong>'+v+'</strong></div>').join('')+'</section></div>';
  }
  function record(o){
    const groups=o.subOrders, ready=groups.filter(g=>g.status>=3&&g.status<=6);
    return '<article class="record"><div class="sectionhead"><bdi>'+h(o.id)+'</bdi>'+badge(o)+'</div><small>'+h(date(o.createdAt))+' · '+method(o)+' · '+money(o.total)+'</small><p>'+num(new Set(groups.map(g=>g.storeId)).size)+' متاجر · '+num(groups.length)+' فروع</p><div>جهّزت الطلب · '+h(ready.map(g=>g.storeName||g.storeId).join('، ')||'—')+'</div><div>بانتظار التجهيز · '+h(groups.filter(g=>g.status<3).map(g=>g.storeName||g.storeId).join('، ')||'—')+'</div>'+button('assembly',o.id,'فتح التفاصيل')+'</article>';
  }
  function orders(){
    const stores=new Map(rows.flatMap(o=>o.subOrders.map(g=>[g.storeId,g.storeName||g.storeId])));
    const select=(key,title,entries)=>'<label>'+title+'<select name="'+key+'">'+option('','الكل',filter[key])+Array.from(entries,([k,v])=>option(k,v,filter[key])).join('')+'</select></label>';
    const result=rows.filter(o=>(!filter.q||o.id.toLowerCase().includes(filter.q.toLowerCase()))&&(!filter.state||F.state(o)===filter.state)&&(!filter.store||o.subOrders.some(g=>g.storeId===filter.store))&&(!filter.method||o.method===filter.method)&&(!filter.date||day(o.createdAt)===filter.date));
    return '<h1>قائمة الطلبات</h1><form id="filters" class="filters card"><label>رقم الطلب<input name="q" value="'+h(filter.q)+'"></label>'+select('state','الحالة',Object.entries(F.labels))+select('store','المتجر',stores)+select('method','طريقة الاستلام',[['pickup','استلام من المول'],['delivery','توصيل محلي']])+'<label>تاريخ الإنشاء<input type="date" name="date" value="'+h(filter.date)+'"></label><button>بحث</button><button type="button" class="light" data-action="clear">مسح الفلاتر</button></form><div class="records">'+(result.map(record).join('')||empty('لا توجد طلبات مطابقة','تظهر هنا '+(F.isServer?'طلبات الزبائن المحفوظة لمولك.':'طلبات الزبائن المحفوظة في هذا المتصفح.')+''))+'</div>';
  }
  function picker(list){
    return '<label class="picker">الطلب الرئيسي<select id="choose">'+option('','اختر طلباً',selected)+list.map(o=>option(o.id,o.id+' · '+F.labels[F.state(o)],selected)).join('')+'</select></label>';
  }
  function action(type,text,disabled=false){if(F.isServer&&['pickup','dispatch','confirm'].includes(type)&&!client.state.abilities.includes('order.deliver'))disabled=true;return '<button data-action="'+type+'" '+(disabled?'disabled':'')+'>'+text+'</button>';}
  let qrLibrary, refreshingIncoming=false, incomingRefreshQueued=false;
  function loadQrLibrary(){
    if(window.VendorQR)return Promise.resolve();
    if(!qrLibrary)qrLibrary=new Promise((resolve,reject)=>{
      const script=document.createElement('script');script.src='/vendor/qr.js';
      script.onload=()=>window.VendorQR?resolve():reject(Error('تعذّر تحميل بطاقة QR.'));
      script.onerror=()=>{qrLibrary=null;script.remove();reject(Error('تعذّر تحميل بطاقة QR. أعد المحاولة.'));};document.head.append(script);
    });
    return qrLibrary;
  }
  async function refreshIncoming(announce=false){
    if(!client?.state.authenticated)return;
    if(refreshingIncoming){if(announce)incomingRefreshQueued=true;return;}
    refreshingIncoming=true;
    try{
      await F.refresh();
      if(!document.querySelector('.incoming-qr-dialog[open]'))render();
      if(announce)toast('تم تحديث البطاقات الواردة من المتاجر.');
    }finally{
      refreshingIncoming=false;
      if(incomingRefreshQueued){incomingRefreshQueued=false;refreshIncoming(true).catch(error=>toast(error.message,true));}
    }
  }
  function incomingCards(o){
    if(!F.isServer)return '';
    if(!o)return '<section class="card collection-inbox"><h2>بطاقات التجميع الواردة من المتاجر</h2><p>اختر الطلب الرئيسي لتظهر فروع المتاجر وبطاقاتها.</p></section>';
    const received=new Set((o.fulfillment?.scans||[]).map(scan=>scan.id));
    return '<section class="card collection-inbox"><h2>بطاقات التجميع الواردة من المتاجر</h2><p>تصل البطاقة هنا عندما يصدرها التاجر. عند وصول الطرد، افتح بطاقته وطابق المنتجات ثم أكّد الاستلام.</p><div class="collection-branches">'+o.subOrders.map(g=>{
      const done=received.has(g.id)||o.status>=4;
      const label=done?'تم استلام هذا الفرع':g.collectionCodeReady?'وصلت بطاقة QR من التاجر':g.status===3?'بانتظار إصدار بطاقة QR من التاجر':'التاجر يجهّز هذا الفرع';
      return '<article class="collection-branch" data-order="'+h(o.id)+'"><strong>'+h(g.storeName||g.storeId)+'</strong><bdi>'+h(g.id)+'</bdi><p>'+label+'</p>'+(g.collectionCodeReady&&!done&&client.state.abilities.includes('suborder.scan')?'<button type="button" data-action="incoming-qr" data-branch="'+h(g.id)+'">عرض QR الوارد واستلام الفرع</button>':'')+'</article>';
    }).join('')+'</div></section>';
  }
  async function showIncomingQr(id,branchId){
    if(!F.isServer||document.querySelector('dialog[open]'))return;
    const o=client.state.orders.find(row=>row.id===id),g=o?.subOrders.find(row=>row.id===branchId);
    if(!g)throw Error('الفرع غير متاح. حدّث الوارد.');
    const result=await client.request('/fulfillment/orders/'+encodeURIComponent(id)+'/branches/'+encodeURIComponent(branchId)+'/collection-code');
    await loadQrLibrary();
    if(document.querySelector('dialog[open]'))return;
    const qr=new window.VendorQR(-1,0);qr.addData(result.code);qr.make();
    const dialog=document.createElement('dialog');dialog.className='incoming-qr-dialog';
    dialog.innerHTML='<h2>بطاقة التجميع الواردة</h2><h3>'+h(g.storeName||g.storeId)+'</h3><bdi>'+h(branchId)+'</bdi><canvas aria-label="رمز QR الوارد من المتجر"></canvas><h3>محتويات الفرع</h3><ul>'+g.items.map(item=>'<li>'+h(item.name)+' × '+num(item.quantity)+'</li>').join('')+'</ul><p>عرض البطاقة لا يسجّل استلام الطرد.</p><label class="incoming-confirm"><input type="checkbox"> استلمت طرد هذا المتجر فعليًا وطابقت محتوياته.</label><div class="actions"><button type="button" data-receive disabled>تأكيد استلام الفرع</button><button type="button" class="light" data-close>رجوع</button></div><p data-card-error role="alert"></p>';
    const canvas=dialog.querySelector('canvas'),n=qr.getModuleCount(),scale=8;
    canvas.width=canvas.height=(n+8)*scale;const context=canvas.getContext('2d');context.fillStyle='#fff';context.fillRect(0,0,canvas.width,canvas.height);context.fillStyle='#151110';
    for(let row=0;row<n;row++)for(let col=0;col<n;col++)if(qr.isDark(row,col))context.fillRect((col+4)*scale,(row+4)*scale,scale,scale);
    const checkbox=dialog.querySelector('input'),receive=dialog.querySelector('[data-receive]');
    checkbox.onchange=()=>{receive.disabled=!checkbox.checked;};
    receive.onclick=async()=>{
      if(!checkbox.checked)return;receive.disabled=true;checkbox.disabled=true;
      try{if(await operate(id,'scan',result.code,false))dialog.close();}
      finally{if(dialog.isConnected){checkbox.disabled=false;receive.disabled=!checkbox.checked;}}
    };
    dialog.querySelector('[data-close]').onclick=()=>dialog.close();
    dialog.addEventListener('close',()=>{canvas.width=canvas.height=0;dialog.remove();},{once:true});
    document.body.append(dialog);dialog.showModal();
  }
  function scanner(o){
    const summary=o?'<section class="card collection-progress"><h2>تقدّم استلام الفروع</h2>'+progress(o)+'<div class="actions">'+button('assembly',o.id,'فتح الطرد')+'</div></section>':'';
    return '<div class="sectionhead"><h1>استلام فروع المتاجر</h1>'+(F.isServer?action('refresh-incoming','تحديث الوارد'):'')+'</div>'+picker(rows.filter(r=>r.status<4&&!F.problem(r)||r.id===selected))+summary+incomingCards(o);
  }
  function progress(o){
    if(F.problem(o))return '<p>تحتاج بيانات الطلب إلى مراجعة.</p>';
    const n=o.fulfillment?.scans.length??(o.status>=4?o.subOrders.length:0);
    return '<div class="progress"><strong>تم استلام '+num(n)+' من '+num(o.subOrders.length)+' فروع</strong><progress value="'+n+'" max="'+o.subOrders.length+'"></progress></div>';
  }
  function assembly(o){
    let content=empty('اختر طلباً لعرض طرده','يعرض كل فرع منتجات التاجر وكمياتها وحالة استلامها.');
    if(o?.cancelled){return '<h1>تجميع الطرود</h1>'+picker(rows)+empty('هذا الطلب ملغى','أعيدت الكميات المحجوزة؛ لا يمكن متابعة التجميع.');}
    if(o&&!F.problem(o)){
      const scans=o.fulfillment?.scans||[];
      const cards=o.subOrders.map(g=>'<article class="record"><strong>'+h(g.storeName||g.storeId)+'</strong><p><bdi>'+h(g.id)+'</bdi></p><span class="badge">'+(scans.some(s=>s.id===g.id)||o.status>=4?'تم الاستلام':g.status===3?'جاهز للمسح':'بانتظار تجهيز التاجر')+'</span><ul>'+g.items.map(i=>'<li>'+h(i.name)+' × '+num(i.quantity)+'</li>').join('')+'</ul></article>');
      content='<section class="card"><div class="sectionhead"><h2>محتويات الطرد</h2>'+badge(o)+'</div>'+progress(o)+'<div class="actions">'+(o.status<4?button('scanner',o.id,'استلام فرع')+action('pack','تأكيد اكتمال الطرد',scans.length!==o.subOrders.length):button(o.method,o.id,'متابعة '+method(o)))+'</div></section><div class="records">'+cards.join('')+'</div>';
    }else if(o)content=empty('تحتاج بيانات الطلب إلى مراجعة');
    return '<h1>تجميع الطرود</h1>'+picker(rows)+content;
  }
  function handoff(){
    const delivery=tab==='delivery', list=rows.filter(o=>!o.cancelled&&o.status!==7&&o.method===tab&&o.status>=4&&!F.problem(o));
    const focus=list.filter(o=>!selected||o.id===selected);
    return '<h1>'+tabs[tab]+'</h1>'+picker(list)+'<div class="records">'+(focus.map(o=>{
      const c=o.customer||{}, events=o.fulfillment?.events||[];
      return '<section class="card" data-order="'+h(o.id)+'"><div class="sectionhead"><bdi>'+h(o.id)+'</bdi>'+badge(o)+'</div><p>'+h(c.name||'زبون')+'</p>'+(delivery?'<p>'+h([c.city,c.area,c.address,c.phone].filter(Boolean).join(' · ')||'لا تتوفر بيانات توصيل')+'</p>':'<p>نقطة التجميع المركزية · '+h(mallName())+'</p>')+'<ol class="timeline">'+events.map(e=>'<li>'+eventLabels[e.type]+'<small>'+h(date(e.at))+'</small></li>').join('')+'</ol>'+ (o.status===4?action(delivery?'dispatch':'pickup',delivery?'إخراج الطرد للتوصيل':'إعلان الجاهزية للاستلام'):o.status===5?action('confirm','تأكيد التسليم للزبون'):'<strong>'+(F.isServer?'تم التسليم والتحصيل ✓':'تم التسليم ✓')+'</strong>')+'</section>';
    }).join('')||empty('لا توجد طرود في هذه القائمة','تظهر الطرود هنا بعد تأكيد اكتمال التجميع.'))+'</div>';
  }
  function events(){
    const list=rows.flatMap(o=>timeline(o).map(e=>({...e,id:o.id}))).sort((a,b)=>(b.at||'').localeCompare(a.at||''));
    return '<h1>سجل الإشعارات</h1>'+((window.NexoraNotices?.state.items.length)?'<section class="card">'+NexoraNotices.html()+'</section>':'')+'<section class="card">'+(list.length?'<ol class="timeline">'+list.map(e=>'<li><strong>'+h(e.text)+'</strong> <a href="'+h(link('assembly',e.id))+'"><bdi>'+h(e.id)+'</bdi></a><small>'+h(e.at?date(e.at):'من حالة التاجر الحالية')+'</small></li>').join('')+'</ol>':empty('لا توجد إشعارات تشغيلية بعد'))+'</section>';
  }
  window.addEventListener('portal:notices-changed',()=>{if(tab==='events')render();else if(client?.state.authenticated)refreshIncoming().catch(error=>toast(error.message,true));});
  function render(){
    if(client?!client.state.authenticated:!sessionStorage.getItem(F.session)){login();return;}
    const [route,params]=location.hash.slice(1).split('?');
    tab=Object.hasOwn(tabs,route)?route:'home';selected=new URLSearchParams(params).get('id')||'';
    try{
      rows=F.read();const o=rows.find(r=>r.id===selected);
      shell(({home,orders,scanner:()=>scanner(o),assembly:()=>assembly(o),pickup:handoff,delivery:handoff,events}[tab])());
    }catch(e){shell('<h1>مراجعة سجل الطلبات</h1>'+empty(e.message,'احتُفظ بالبيانات المحلية.'));}
  }
  async function operate(id,type,raw,manual){
    try{
      const o=await F.change(id,type,raw,manual);render();
      const msg=F.isServer?F.lastMessage():type==='scan'?'تم التحقق من استلام الفرع في مركز التجميع':eventLabels[type];
      toast('✓ '+msg);
      if(type==='pack'){const el=document.createElement('div');el.className='packed-seal';el.setAttribute('role','status');el.innerHTML=artwork()+'<strong>اكتمل تجميع الطرد ✓</strong>';document.querySelector('.page').prepend(el);setTimeout(()=>el.remove(),2600);}
      return true;
    }catch(e){if(F.isServer)render();toast(e.message,true);const cardError=document.querySelector('.incoming-qr-dialog [data-card-error]');if(cardError)cardError.textContent=e.message;return false;}
  }
  app.addEventListener('submit',async e=>{
    e.preventDefault();const form=e.target,d=new FormData(form);
    if(form.id==='login'&&client){const b=form.querySelector('button[type=submit]');b.disabled=true;try{const result=await client.request('/auth/fulfillment/login','POST',{email:String(d.get('officer')).trim(),password:String(d.get('credential'))},false);if(!result.two_factor_required)client.changed();client.go(result.two_factor_required?'/fulfillment/two-factor-challenge.html':result.redirect_url);}catch(error){const box=app.querySelector('#fulfillment-login-error');box.hidden=false;box.textContent=error.message;}finally{form.elements.credential.value='';b.disabled=false;}return;}
    if(form.id==='login'){
      const name=String(d.get('officer')||'').trim();
      const credential=String(d.get('credential')||'');
      const error=document.querySelector('#fulfillment-login-error');
      if(!name || credential!=='demo'){
        if(error){error.hidden=false;error.textContent='اسم الموظف مطلوب، ورمز الدخول التجريبي هو demo.';}
        return;
      }
      sessionStorage.setItem(F.session,name.slice(0,60));
      render();
    }
    if(form.id==='filters'){Object.assign(filter,Object.fromEntries(d));render();}
  });
  app.addEventListener('change',e=>{
    if(e.target.id==='fulfillment-show-credential'){
      const input=app.querySelector('#fulfillment-credential');
      if(input)input.type=e.target.checked?'text':'password';
    }
    if(e.target.id==='choose')location.hash=link(tab,e.target.value);
    if(e.target.id==='period'){days=Number(e.target.value);render();}
  });
  app.addEventListener('click',e=>{
    const b=e.target.closest('[data-action],[data-filter]');if(!b)return;
    if(b.dataset.filter){Object.keys(filter).forEach(k=>filter[k]='');filter.state=b.dataset.filter;return;}
    const a=b.dataset.action,id=b.closest('[data-order]')?.dataset.order||selected;
    if(a==='logout'){if(client){client.logout().catch(e=>toast(e.message,true));return;}sessionStorage.removeItem(F.session);render();}
    if(a==='clear'){Object.keys(filter).forEach(k=>filter[k]='');render();}
    if(a==='refresh-incoming')refreshIncoming(true).catch(error=>toast(error.message,true));
    if(a==='incoming-qr'){b.disabled=true;showIncomingQr(id,b.dataset.branch).catch(error=>toast(error.message,true)).finally(()=>{if(b.isConnected)b.disabled=false;});}
    if(['pack','pickup','dispatch'].includes(a))operate(id,a);
    if(a==='confirm'&&client){
      const order=rows.find(o=>o.id===id);if(!order||order.status!==5)return;
      const d=document.createElement('dialog');d.innerHTML='<h2>تأكيد تسليم الطرد</h2><p>تحقق من هوية المستلم ورقم الطلب <bdi>'+h(id)+'</bdi>. المبلغ المطلوب '+money(order.total)+'.</p><form id="delivery-confirm"><label>اسم المستلم الفعلي<input name="receiver_name" required minlength="2" maxlength="100" autocomplete="off"></label><label>المبلغ المحصّل بالدولار<input name="cash_received" type="number" required min="0.01" step="0.01" inputmode="decimal"></label><label>تأكيد التحقق والتحصيل<select name="confirmed" required><option value="">اختر التأكيد بعد التحقق</option><option value="1">تحققت من المستلم واستلمت المبلغ كاملًا</option></select></label><button type="submit">تأكيد التسليم والتحصيل</button> <button type="button" class="light" data-dismiss>رجوع</button></form>';
      d.querySelector('[data-dismiss]').onclick=()=>d.close();d.querySelector('form').onsubmit=async event=>{event.preventDefault();event.stopPropagation();const f=event.currentTarget;if(!f.reportValidity())return;const values=Object.fromEntries(new FormData(f));d.close();await operate(id,'deliver',{version:order.version,receiver_name:values.receiver_name.trim(),cash_received:values.cash_received,confirmed:f.elements.confirmed.value==='1'});};
      d.addEventListener('close',()=>d.remove());document.body.append(d);d.showModal();return;
    }
    if(a==='confirm'){
      const d=document.createElement('dialog');d.innerHTML='<h2>تأكيد تسليم الطرد</h2><p>تحقّق من هوية المستلم ورقم الطلب <bdi>'+h(id)+'</bdi> قبل التأكيد.</p><button value="yes">تأكيد التسليم</button> <button value="no" class="light">رجوع</button>';
      d.addEventListener('click',e=>{if(e.target.value)d.close(e.target.value);});d.addEventListener('close',()=>{d.remove();if(d.returnValue==='yes')operate(id,'deliver');});document.body.append(d);d.showModal();
    }
  });
  addEventListener('hashchange',render);
  addEventListener('storage',e=>{
    if(F.isServer)return;
    if(e.key!==F.key && e.key!==null)return;
    render();
  });
  render();
  addEventListener('focus',()=>{if(client?.state.authenticated)refreshIncoming().catch(error=>toast(error.message,true));});
})();
