(() => {
  'use strict';
  const D=PlatformOwner,V=OwnerViews,A=OwnerAnalytics,{h,btn,input,select,badge}=V;
  const app=document.querySelector('#app'),dialog=document.querySelector('#dialog'),sheet=document.querySelector('#sheet'),toast=document.querySelector('#toast');
  
const tabs={overview:'النظرة العامة',malls:'المولات',categories:'الأقسام الرئيسية',customers:'الزبائن',stores:'المتاجر',orders:'الطلبات',reports:'التقارير',settings:'الإعدادات'};


  const tabAbilities={overview:'platform.view',malls:'mall.view',categories:'platform.configure',customers:'customer.manage',stores:'platform.report',orders:'platform.report',reports:'platform.report',settings:'platform.configure'};
  const paths={overview:'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',malls:'M3 21h18 M5 21V7l7-4 7 4v14 M9 10v2m6-2v2m-6 3v2m6-2v2',customers:'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M4 21a8 8 0 0 1 16 0',stores:'M3 10h18l-2-6H5z M5 10v11h14V10 M9 21v-7h6v7',orders:'M3 7l9-5 9 5v10l-9 5-9-5z M3 7l9 5 9-5 M12 12v10',reports:'M3 3v18h18 M7 17l4-7 4 3 5-8',categories:'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',settings:'M3 6h18 M3 12h18 M3 18h18 M8 3v6m8 0v6m-7 0v6'};
  const icon=k=>'<svg aria-hidden="true" viewBox="0 0 24 24"><path d="'+paths[k]+'"/></svg>';
  const ui={mallQ:'',mallState:'current',customerQ:'',customerState:'current',period:'30',range:A.period(30)};
  let tab='overview',s,revision=0,timer,modalState,undo;
  let managerMall,managers=[];
  function show(text,previous){
    clearTimeout(timer);undo=previous;toast.replaceChildren(document.createTextNode(text));
    if(undo){const b=document.createElement('button');b.textContent='تراجع';b.dataset.act='undo';toast.append(b);}
    toast.className='visible';timer=setTimeout(()=>{toast.className='';undo=null;},7000);
  }
  function brand(name='NEXORA',logo=''){return '<a class="brand" href="../index.html" aria-label="العودة إلى رئيسية NEXORA">'+(logo?'<img alt="" src="'+V.img(logo)+'">':'<span class="monogram" aria-hidden="true">N</span>')+'<bdi data-no-localization>'+h(name)+'</bdi></a>';}
  function login(){
    // Isolated iframe: the user's authentic Neon Lamp template cannot affect the
    // established owner dashboard CSS, or any other NEXORA page.
    app.innerHTML='<main class="owner-neon-host" id="main"><iframe id="ownerNeonFrame" src="neon-login.html" title="دخول مالك منصة NEXORA — لمبة نيون تفاعلية" loading="eager" allow="autoplay"></iframe></main>';
    document.title='دخول مالك المنصة | NEXORA';
  }
  function content(){return D.allowed(tabAbilities[tab])?V[tab](s,ui):'<section class=panel>لا تملك صلاحية عرض هذا القسم.</section>';}
  function render(){
    if(!window.NexoraOwnerClient?.state.authenticated){login();return;}
    const route=location.hash.slice(1);tab=Object.hasOwn(tabs,route)?route:'overview';
    try{s=D.snapshot();revision=s.d.revision;}catch(e){app.innerHTML='<main id="main" class="panel"><h1>تعذّر تحميل البيانات</h1><p>'+h(e.message)+'</p>'+btn('retry','إعادة المحاولة')+btn('logout','خروج')+'</main>';return;}
    const v=s.d.settings;
    app.innerHTML='<div class="shell"><aside id="rail">'+brand(v.name,v.logo)+'<div class="rail-title">مساحة مالك المنصة</div><nav>'+Object.entries(tabs).filter(([key])=>D.allowed(tabAbilities[key])).map(([k,t])=>'<a href="#'+k+'" '+(tab===k?'aria-current="page"':'')+'>'+icon(k)+t+'</a>').join('')+'</nav><div class="rail-foot"><a href="../index.html">العودة للرئيسية</a>'+btn('logout','تسجيل الخروج')+'</div></aside><button class="shade" data-act="menu" aria-label="إغلاق القائمة"></button><main id="main"><header><div><button class="mobile" data-act="menu" aria-expanded="false" aria-controls="rail" aria-label="قائمة المالك">☰</button> إدارة المنصة <i>/</i> '+tabs[tab]+'</div><span class="identity">مالك المنصة <i></i></span></header><div id="page">'+content()+'</div></main></div>';
    if(tab==='settings'){
      const save=app.querySelector('#settings > button.primary');
      const actions=document.createElement('div');actions.style.cssText='display:flex;gap:7px;flex-wrap:wrap';
      save.replaceWith(actions);actions.append(save);
      const security=document.createElement('button');security.type='button';security.dataset.act='security';security.textContent='الأمان';actions.append(security);
    }
    document.body.classList.remove('open');document.title=tabs[tab]+' | إدارة NEXORA';
  }
  function modal(title,html,info={}){
    modalState={...info,revision};sheet.innerHTML='<div class="heading"><h2 id="dialogTitle">'+h(title)+'</h2><button data-act="close" aria-label="إغلاق">×</button></div>'+html+'<p class="error" role="alert"></p>';dialog.setAttribute('aria-labelledby','dialogTitle');if(!dialog.open)dialog.showModal();
  }

function editCategory(id){
  const c=id?(s.categories||[]).find(x=>String(x.id)===String(id)):null;

  if(id&&!c)throw Error('القسم غير موجود. حدّث الصفحة.');

  const order=c?Number(c.sortOrder):(s.categories||[]).length+1;

  modal(
    c?'تعديل القسم':'إضافة قسم جديد',
    '<form id="categoryForm" class="form" enctype="multipart/form-data">'+

      input('name','اسم القسم',c?.name||'','required minlength="2" maxlength="100"')+

      '<label>صورة القسم'+
        '<input type="file" name="image_file" '+
        'accept="image/jpeg,image/png,image/webp" '+
        (c?'':'required')+'>'+
      '</label>'+

      input('sort_order','ترتيب الظهور',order,
        'type="number" min="0" max="10000" required')+

      select('is_visible','حالة الظهور',[
        ['1','ظاهر للزوار'],
        ['0','مخفي عن الزوار']
      ],c?.isVisible===false?'0':'1')+

      '<div class="actions">'+
        '<button type="submit" class="primary">حفظ القسم</button>'+
        btn('close','إلغاء')+
      '</div>'+

    '</form>',
    {categoryId:c?.id}
  );
}

  function edit(m){
    const template=document.querySelector('#ownerMallForm');
    if(!template)throw Error('لا تملك صلاحية تعديل المولات.');
    modal(m?'تعديل بيانات المول':'إضافة مول',template.innerHTML,{id:m?.id,version:m?.version});
    const form=sheet.querySelector('#mallForm');
    for(const field of ['name','city','description'])form.elements[field].value=m?.[field]||'';
    form.elements.state.value=m?.state||'active';
    // if(m?.uploadedCover)form.elements.cover.add(new Option('الغلاف المرفوع','stored'));
    // form.elements.cover.value=m?.uploadedCover?'stored':m?.image||D.covers[0];
    form.elements.file.required = !m;
    form.elements._method.disabled=!m;
    if(m)form.action='/owner/malls/'+m.recordId;
  }
  async function photo(file,fallback){
    if(!file?.size)return fallback;
    if(file.size>1000000||!['image/jpeg','image/png','image/webp'].includes(file.type))throw Error('اختر صورة JPEG أو PNG أو WebP بحجم أقصى 1000 كيلوبايت.');
    const data=await new Promise((resolve,reject)=>{const reader=new FileReader();reader.onload=()=>resolve(reader.result);reader.onerror=()=>reject(Error('تعذرت قراءة الصورة.'));reader.readAsDataURL(file);});
    const im=new Image();im.src=data;try{await im.decode();}catch{throw Error('تعذّر عرض الصورة المختارة.');}return data;
  }
  function confirmState(kind,id,state){
    const item=(kind==='mall'?s.malls:s.customers).find(r=>r.id===id);if(!item)return;
    const verb={archived:'حذف',paused:'إيقاف',blocked:'حظر',active:item.state==='archived'?'استعادة':'تفعيل'}[state];
    const consequence=state==='archived'?'سيُنقل إلى المحذوفات وتبقى الطلبات التاريخية وإجمالياتها محفوظة.':state==='blocked'?'سيتوقف دخول هذا الحساب وتعديل ملفه وتأكيد مشترياته حتى إعادة تفعيله.':state==='paused'?'سيُستبعد المول من الشبكة النشطة ويبقى في قائمة الإدارة.':'سيعود إلى السجلات النشطة.';
    modal(verb+' '+item.name,'<p>'+consequence+'</p><p class="hint">'+(window.NexoraOwnerClient?.state.authenticated?'يُحفظ هذا الإجراء في قاعدة بيانات المنصة.':'يسري هذا الإجراء على التجربة المحلية.')+'</p><div class="actions">'+btn('commit',verb+' الآن','','primary')+btn('close','إلغاء')+'</div>',{kind,id,state,prior:item.state,version:item.version});
  }
  function customer(c){
    const k=V.customerFacts(c,s);
    modal(c.name,badge(c.state)+'<p><bdi>'+h(c.email||c.id)+'</bdi></p><dl><dt>تاريخ إنشاء الحساب</dt><dd>'+V.date(c.createdAt)+'</dd><dt>الطلبات وقيمتها</dt><dd>'+V.n(k.orders)+' · '+k.spend+'</dd><dt>آخر طلب مسجل</dt><dd>'+k.latest+'</dd></dl><div class="actions">'+(c.state==='archived'?btn('customer-active','استعادة',c.id):btn(c.state==='blocked'?'customer-active':'customer-blocked',c.state==='blocked'?'إلغاء الحظر':'حظر الحساب',c.id)+btn('customer-archived','حذف الحساب',c.id,'warn'))+'</div>');
  }
  function detail(m){
    modal(m.name,'<img class="detail-image" alt="" src="'+V.img(m.image)+'">'+badge(m.state)+'<p>'+h(m.city)+' · '+V.date(m.createdAt)+'</p><p>'+h(m.description)+'</p><div class="line">'+V.n(s.stores.filter(st=>D.storeMall(st)===m.id).length)+' متجر · '+V.n(s.orders.filter(o=>D.mallOf(o)===m.id).length)+' طلب رئيسي</div>'+(m.state!=='archived'&&D.allowed('mall.update')?btn('editMall','تعديل بيانات المول',m.id):'')+(m.state!=='archived'&&D.allowed('admin.manage')?' '+btn('mallManagers','مدير المول',m.id):''));
  }
  async function managerList(mall){
    managerMall=mall;
    managers=(await NexoraOwnerClient.request('/owner/malls/'+mall.recordId+'/managers')).managers;
    modal('مدراء '+mall.name,'<div class="actions">'+btn('addManager','إضافة مدير','','primary')+'</div>'+(managers.map(manager=>'<article class="row"><div><strong>'+h(manager.name)+'</strong><small><bdi>'+h(manager.email)+'</bdi></small></div>'+badge(manager.status==='active'?'active':'paused')+'<div><small>2FA · '+(manager.twoFactorEnabled?'مفعّل':'غير مفعّل')+'</small></div>'+btn('editManager','تعديل',String(manager.id))+'</article>').join('')||'<p>لا يوجد مدير مسجل لهذا المول.</p>'));
  }
  function editManager(id){
    const manager=managers.find(item=>String(item.id)===id);
    modal(manager?'تعديل حساب المدير':'إضافة مدير للمول',document.querySelector('#ownerManagerForm').innerHTML,{managerId:manager?.id,version:manager?.version});
    const form=sheet.querySelector('#managerForm');
    form.elements.name.value=manager?.name||'';form.elements.email.value=manager?.email||'';form.elements.status.value=manager?.status||'active';
    form.querySelector('#managerNewPassword').hidden=!!manager;
    form.querySelector('#managerNewPassword').style.display=manager?'none':'grid';
    form.elements.password.disabled=!!manager;form.elements.password_confirmation.disabled=!!manager;
  }
  function error(e){const el=dialog.open?sheet.querySelector('.error'):null;if(el)el.textContent=e.message;else show(e.message);}
  document.addEventListener('click',async e=>{
    const b=e.target.closest('[data-act]');if(!b)return;
    const act=b.dataset.act,id=b.dataset.id;
    try{
      if(act==='close')return dialog.close();
      if(act==='reveal'){const pin=app.querySelector('[name=pin]'),visible=pin.type==='password';pin.type=visible?'text':'password';b.textContent=visible?'إخفاء':'إظهار';b.setAttribute('aria-pressed',String(visible));return;}
      if(act==='logout'){await NexoraOwnerClient.logout();return;}
      if(act==='security'){location.assign('/owner/security.html');return;}
      if(act==='menu'){const open=document.body.classList.toggle('open');app.querySelector('.mobile').setAttribute('aria-expanded',String(open));if(open)app.querySelector('nav a').focus();return;}
      if(act==='retry'){await D.refreshMalls();return render();}

if(act==='addCategory')return editCategory();

if(act==='toggleCategory'){
  const c=(s.categories||[]).find(
    x=>String(x.id)===String(id)
  );

  if(!c||c.archived)throw Error('القسم غير موجود أو محذوف.');

  b.disabled=true;

  try{
    await NexoraOwnerClient.request(
      '/owner/categories/'+c.id,
      'PUT',
      {
        name:c.name,
        sort_order:Number(c.sortOrder),
        is_visible:c.isVisible?0:1
      }
    );

    await D.refreshMalls();
    render();

    show(c.isVisible?'تم إخفاء القسم.':'تم إظهار القسم.');
    return;
  }finally{
    b.disabled=false;
  }
}

if(act==='deleteCategory'){
  const c=(s.categories||[]).find(
    x=>String(x.id)===String(id)
  );

  if(!c||c.archived)throw Error('القسم غير موجود أو محذوف.');

  return modal(
    'تأكيد حذف القسم',
    '<p>هل تريد حذف القسم <strong>'+h(c.name)+'</strong>؟</p>'+
    '<p class="hint">لا يمكن حذف قسم مرتبط بمتاجر. يمكنك إخفاؤه بدلاً من ذلك.</p>'+
    '<div class="actions">'+
      btn('confirmDeleteCategory','نعم، حذف القسم','','warn')+
      btn('close','إلغاء')+
    '</div>',
    {categoryId:c.id}
  );
}

if(act==='confirmDeleteCategory'){
  const categoryId=modalState?.categoryId;

  if(!categoryId)throw Error('تعذّر تحديد القسم.');

  b.disabled=true;

  try{
    await NexoraOwnerClient.request(
      '/owner/categories/'+categoryId,
      'DELETE'
    );

    await D.refreshMalls();

    dialog.close();
    render();

    show('تم حذف القسم بنجاح.');
    return;
  }finally{
    b.disabled=false;
  }
}

if(act==='editCategory')return editCategory(id);

      if(act==='addMall')return edit();
      if(act==='editMall')return edit(s.malls.find(m=>m.id===id));
      if(act==='detailMall')return detail(s.malls.find(m=>m.id===id));
      if(act==='mallManagers')return await managerList(s.malls.find(m=>m.id===id));
      if(act==='addManager')return editManager();
      if(act==='editManager')return editManager(id);
      if(act==='backManagers')return await managerList(managerMall);
      if(act==='purgeMall'){
        b.disabled=true;
        const preview=await D.purgePreview(id);
        const count=preview.counts;
        modal('حذف نهائي: '+preview.mall.name,'<p>سيُحذف المول ومتاجره ومنتجاته نهائياً. لا يمكن استعادتها بعد التأكيد.</p><p>'+V.n(count.stores)+' متجر · '+V.n(count.products)+' منتج · '+V.n(count.floors)+' طابق · '+V.n(count.orders)+' طلب · '+V.n(count.earnings)+' استحقاق مالي · '+V.n(count.payouts)+' دفعة مالية</p><p>'+h(preview.message||'')+'</p><div class="actions">'+btn('commitPurgeMall','تأكيد الحذف النهائي','','warn')+btn('close','إلغاء')+'</div>',{id,version:preview.mall.version});
        b.disabled=false;return;
      }
      if(act==='commitPurgeMall'){
        if(b.disabled)return;b.disabled=true;
        await D.purgeMall(modalState.id,modalState.version);
        dialog.close();render();show('تم حذف المول ومتاجره ومنتجاته نهائياً.');return;
      }
      if(act==='detailCustomer')return customer(s.customers.find(c=>c.id===id));
      if(/^(mall|customer)-/.test(act)){const [kind,state]=act.split('-');return confirmState(kind,id,state);}
      if(act==='commit'){
        const m={...modalState};b.disabled=true;
        const saved=await D.state(window.NexoraOwnerClient?.state.authenticated?m.version:m.revision,m.kind,m.id,m.state);dialog.close();render();show('حُفظ تغيير الحالة.',{...m,revision:s.d.revision,version:saved?.version});return;
      }
      if(act==='undo'&&undo){const m=undo;await D.state(window.NexoraOwnerClient?.state.authenticated?m.version:m.revision,m.kind,m.id,m.prior);render();show('أُعيدت الحالة السابقة.');return;}
      if(act==='print')return window.print();
      if(act==='csv'){
        const url=URL.createObjectURL(new Blob([A.csv(A.report(s,ui.range),ui.range)],{type:'text/csv;charset=utf-8'}));
        const a=document.createElement('a');a.href=url;a.download='NEXORA-'+ui.range.from+'-'+ui.range.to+'.csv';a.click();setTimeout(()=>URL.revokeObjectURL(url),1500);
      }
    }catch(err){b.disabled=false;error(err);}
  });
  document.addEventListener('submit',async e=>{
    e.preventDefault();const form=e.target,f=new FormData(form),text=k=>String(f.get(k)||'').trim();
    try{
      if(form.id==='range'){
        const range={from:text('from'),to:text('to')};A.report(s,range);ui.range=range;ui.period=text('period');render();return;
      }

if(form.id==='categoryForm'){
  const save=form.querySelector('button[type="submit"]');
  if(save.disabled)return;

  save.disabled=true;

  try{
    const id=modalState?.categoryId;
    const url='/owner/categories'+(id?'/'+id:'');

    // Laravel requires POST with method spoofing for file uploads.
    if(id)f.set('_method','PUT');

    await NexoraOwnerClient.request(url,'POST',f);

    // Retrieve the updated categories from MySQL.
    await D.refreshMalls();

    dialog.close();
    render();

    show(id?'تم تعديل القسم بنجاح.':'تمت إضافة القسم بنجاح.');
    return;
  }finally{
    save.disabled=false;
  }
}

      if(form.id==='mallForm'){
        const save=form.querySelector('button.primary');if(save.disabled)return;save.disabled=true;
        try{
          // const m={...modalState},cover=text('cover'),file=f.get('file');await photo(file,cover);
          // await D.mall(m.version,m.id,{name:text('name'),city:text('city'),description:text('description'),state:text('state'),cover,file});
            const m={...modalState},file=f.get('file'),image=await photo(file,s.malls.find(x=>x.id===m.id)?.image||'');
            await D.mall(m.version,m.id,{name:text('name'),city:text('city'),description:text('description'),state:text('state'),image,file});
          dialog.close();ui.mallQ='';ui.mallState='current';render();show('حُفظت بيانات المول.');return;
        }finally{save.disabled=false;}
      }
      if(form.id==='settings'){
        const rev=Number(form.dataset.revision??revision);
        if(window.NexoraOwnerClient?.state.authenticated){const button=form.querySelector('button.primary');button.disabled=true;try{await D.settings(rev,{name:text('name'),contact:text('contact'),order:text('order'),showPaused:f.has('showPaused'),alerts:f.has('alerts'),file:f.get('logo'),removeLogo:f.has('removeLogo')});render();show('حُفظت إعدادات لوحة المالك.');}finally{button.disabled=false;}return;}
        const logo=await photo(f.get('logo'),f.has('removeLogo')?'':s.d.settings.logo);
        await D.settings(rev,{name:text('name'),contact:text('contact'),order:text('order'),logo,showPaused:f.has('showPaused'),alerts:f.has('alerts')});render();show('حُفظت إعدادات لوحة المالك.');
      }
      if(form.id==='managerForm'){
        const save=form.querySelector('button.primary');if(save.disabled)return;save.disabled=true;
        try{
          const m={...modalState},data={name:text('name'),email:text('email'),status:text('status')};
          if(m.managerId)data.version=m.version;
          else{data.password=String(f.get('password')||'');data.password_confirmation=String(f.get('password_confirmation')||'');}
          await NexoraOwnerClient.request('/owner/malls/'+managerMall.recordId+'/managers'+(m.managerId?'/'+m.managerId:''),m.managerId?'PUT':'POST',data);
          await managerList(managerMall);show('حُفظ حساب مدير المول.');
        }finally{form.elements.password.value='';form.elements.password_confirmation.value='';save.disabled=false;}
      }
    }catch(err){error(err);}
  });
  app.addEventListener('input',e=>{
    const el=e.target;
    if(el.dataset.chart){
      const field=el.dataset.chart,b=A.report(s,tab==='overview'?A.period(7):ui.range).bins[Number(el.value)];
      el.nextElementSibling.textContent=b.day+' · '+(field==='sales'?V.money(b[field]):V.n(b[field]));return;
    }
    if(el.name==='from'||el.name==='to')el.form.elements.period.value='custom';
    if(!['mallQ','customerQ','mallState','customerState'].includes(el.name))return;
    ui[el.name]=el.value;
    const holder=document.createElement('div');holder.innerHTML=content();
    const selector=tab==='malls'?'.cards':'.panel';app.querySelector(selector).replaceWith(holder.querySelector(selector));
  });
  app.addEventListener('pointermove',e=>{
    const chart=e.target.closest('.chart');
    if(!chart || e.pointerType==='touch')return;
    const probe=chart.parentElement.querySelector('[data-chart]'),box=chart.getBoundingClientRect();
    const value=Math.max(0,Math.min(Number(probe.max),Math.round((e.clientX-box.left)/box.width*Number(probe.max))));
    if(probe.value!==String(value)){
      probe.value=String(value);
      probe.dispatchEvent(new Event('input',{bubbles:true}));
    }
  });
  app.addEventListener('change',e=>{if(e.target.name==='period'&&e.target.value!=='custom'){const r=A.period(Number(e.target.value));e.target.form.elements.from.value=r.from;e.target.form.elements.to.value=r.to;}});
  window.addEventListener('hashchange',()=>{if(dialog.open)dialog.close();render();});
  async function reloadMalls(){
    if(!window.NexoraOwnerClient?.state.authenticated||dialog.open||tab==='settings')return;
    try{await D.refreshMalls();render();}catch(err){error(err);}
  }
  window.addEventListener('focus',reloadMalls);
  window.addEventListener('nexora:malls-changed',reloadMalls);
  window.addEventListener('storage',e=>{
    if(!e.key||e.key.startsWith('nexora.')){
      if(dialog.open||tab==='settings'&&app.querySelector('#settings')?.contains(document.activeElement))return;
      render();
    }
  });
  dialog.addEventListener('close',()=>{if(window.NexoraOwnerClient?.state.authenticated)render();});
  document.addEventListener('keydown',e=>{if(e.key==='Escape'&&document.body.classList.contains('open')){document.body.classList.remove('open');app.querySelector('.mobile')?.focus();}});
  render();
})();
