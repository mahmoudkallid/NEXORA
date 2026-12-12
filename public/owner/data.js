/* Mall records come from Laravel. The other registers remain prototypes for later integration. */
(() => {
  'use strict';
  const key='nexora.phase8.owner.v1',session='nexora.phase8.owner-session';
  const covers=['mall-hero.jpg','mall-statistics-atrium.jpg','mall-discovery.jpg','about-nexora-mall-art.jpg'];
  const remote=window.NexoraOwnerClient?.state.authenticated===true;
  let serverMalls=remote?structuredClone(NexoraOwnerClient.state.malls):[];
  let mallChannel;
  if(remote)try{mallChannel=new BroadcastChannel('nexora.owner.malls');mallChannel.onmessage=()=>window.dispatchEvent(new Event('nexora:malls-changed'));}catch{}
  const allowed=ability=>!remote||NexoraOwnerClient.state.abilities.includes(ability);
  const statuses=['active','paused','archived'];
  const defaults={name:'NEXORA',logo:'',contact:'',showPaused:false,alerts:true,order:'name'};
  const blank=()=>({version:1,revision:0,malls:{},customers:{},settings:{...defaults}});
  const object=v=>v!==null&&typeof v==='object'&&!Array.isArray(v);
  const allowedId=id=>typeof id==='string' && /^[\w-]{1,100}$/.test(id) && !['__proto__','constructor','prototype'].includes(id);
  const own=(map,k)=>Object.hasOwn(map,k)?map[k]:undefined;
  const string=(v,n)=>typeof v==='string' && v.length<=n;
  const image=v=>covers.includes(v)||(/^data:image\/(?:jpeg|png|webp);base64,[A-Za-z0-9+/]+=*$/.test(v)&&v.length<800000);
  const validDate=d=>typeof d==='string'&&Number.isFinite(Date.parse(d));
  const invalid=()=>Error('تعذّرت قراءة السجل المحلي. احتُفظ بنسخته السابقة.');
  function validate(d){
    if(!object(d)||d.version!==1||!Number.isSafeInteger(d.revision)||!object(d.customers)||!object(d.malls)||!object(d.settings))throw invalid();
    for(const [id,m] of Object.entries(d.malls)){
      if(!allowedId(id)||!object(m)||!string(m.name,100)||!m.name.trim()||!string(m.city,100)||!m.city.trim()||!string(m.description,600)||!image(m.image)||!statuses.includes(m.state)||!(validDate(m.createdAt)||(id==='alhamra'&&m.createdAt===null)))throw invalid();
    }
    for(const [id,status] of Object.entries(d.customers))if(!allowedId(id)||!['active','blocked','archived'].includes(status))throw invalid();
    const s=d.settings;
    if(!string(s.name,80)||!s.name.trim()||!string(s.contact,180)||!(s.logo===''||image(s.logo))||typeof s.alerts!=='boolean'||typeof s.showPaused!=='boolean'||!['name','activity'].includes(s.order))throw invalid();
    return d;
  }
  function load(){
    if(remote)return structuredClone(NexoraOwnerClient.state.snapshot.d);
    const raw=localStorage.getItem(key);
    if(raw===null)return blank();
    try{const d=JSON.parse(raw);if(remote&&object(d))d.malls={};return validate(d);}catch{throw invalid();}
  }
  function profiles(){
    let values;try{values=JSON.parse(localStorage.getItem('nexora.phase4.profiles')||'[]');}catch{throw invalid();}
    if(!Array.isArray(values)||values.some(p=>!p||!allowedId(p.id)||typeof p.name!=='string'||!Array.isArray(p.addresses)))throw invalid();
    return Array.from(new Map(values.map(p=>[p.id,p])).values());
  }
  function readSnapshot(){
    if(remote)return {...structuredClone(NexoraOwnerClient.state.snapshot),malls:structuredClone(serverMalls)};
    const d=load(),admin=MallAdminData.load(),stores=MallAdminData.directory(admin);
    const original={id:'alhamra',name:admin.settings.name,city:NexoraMallData.mall.city,description:'المول المرتبط بكتالوج نيكسورا وبوابات التجار والتجميع.',image:covers[0],state:'active',createdAt:null};
    const malls=new Map([[original.id,original]]);
    for(const [id,fields] of Object.entries(d.malls))malls.set(id,{...fields,id});
    const customers=profiles().map(p=>({...p,state:own(d.customers,p.id)||'active'}));
    const orders=VendorOrders.read(),ids=new Set();
    for(const o of orders){
      if(ids.has(o.id)||!Number.isFinite(o.total)||o.total<0)throw invalid();
      ids.add(o.id);
    }
    return {d,malls:remote?structuredClone(serverMalls):[...malls.values()],customers,stores,orders};
  }
  function snapshot(){
    try{return readSnapshot();}
    catch(error){
      if(!remote)throw error;
      // Broken demo registers must not block real mall or manager management.
      // Keep their stored bytes intact; use an empty prototype snapshot in memory.
      let d;try{d=load();}catch{d=blank();}
      return {d,malls:structuredClone(serverMalls),customers:[],stores:[],orders:[]};
    }
  }
  async function write(revision,apply){
    if(remote)throw Error('هذه العملية تحتاج مسار الحفظ الخادمي المخصص.');
    const commit=()=>{
      if(sessionStorage.getItem(session)!=='demo')throw Error('أعد الدخول إلى بوابة المالك.');
      const s=snapshot();
      if(s.d.revision!==revision)throw Error('تغيّرت البيانات في تبويب آخر. أغلق النافذة ثم أعد المحاولة.');
      apply(s.d,s);s.d.revision++;validate(s.d);
      try{localStorage.setItem(key,JSON.stringify(s.d));}catch{throw Error('تعذّر الحفظ. جرّب صورة أصغر أو تحقق من مساحة التخزين.');}
    };
    return navigator.locks?navigator.locks.request(key,commit):commit();
  }
  async function mall(rev,id,fields){
    if(remote){
      const data=new FormData();
      // for(const field of ['name','city','description','state','cover'])data.set(field,fields[field]);
      for(const field of ['name','city','description','state'])data.set(field,fields[field]);
      if(fields.file?.size)data.set('cover_file',fields.file);
      const prior=serverMalls.find(m=>m.id===id);
      if(id&&!prior)throw Error('المول غير موجود. أعد تحميل القائمة.');
      if(id){data.set('version',String(rev));data.set('_method','PUT');}
      return saveMall('/owner/malls'+(id?'/'+prior.recordId:''),'POST',data);
    }
    return write(rev,(d,s)=>{
      const prior=s.malls.find(m=>m.id===id);
      if(id&&!prior)throw invalid();
      const target=id||crypto.randomUUID?.()||Array.from(crypto.getRandomValues(new Uint32Array(4)),v=>v.toString(16)).join('-');
      const name=fields.name.trim(),city=fields.city.trim();
      if(s.malls.some(m=>m.id!==target && m.name.trim()===name && m.city.trim()===city))throw Error('مول بنفس الاسم والمدينة مسجل مسبقاً.');
      d.malls[target]={name,city,image:fields.image,description:fields.description.trim(),state:fields.state,createdAt:prior?prior.createdAt:new Date().toISOString()};
    });
  }
  function state(revision,kind,id,value){
    if(remote&&kind==='customer')return NexoraOwnerClient.request('/owner/customers/'+encodeURIComponent(id)+'/state','PATCH',{version:revision,state:value},false).then(result=>{const rows=NexoraOwnerClient.state.snapshot.customers,index=rows.findIndex(c=>c.id===String(id));if(index>=0)rows[index]=result.customer;return result.customer;});
    if(remote&&kind==='mall'){
      const mall=serverMalls.find(m=>m.id===id);
      if(!mall)throw Error('المول غير موجود. أعد تحميل القائمة.');
      const path='/owner/malls/'+mall.recordId;
      return value==='archived'?saveMall(path,'DELETE',{version:revision}):saveMall(path+'/state','PATCH',{version:revision,state:value});
    }
    return write(revision,(d,s)=>{
      if(kind==='mall'){
        const m=s.malls.find(item=>item.id===id);if(!m)throw invalid();
        const {id:ignored,...data}=m;d.malls[id]={...data,state:value};
      }else if(kind==='customer'&&s.customers.some(c=>c.id===id))d.customers[id]=value;
      else throw invalid();
    });
  }
  const settings=async(revision,fields)=>{if(remote){const payload=new FormData();for(const key of ['name','contact','order'])payload.set(key,fields[key]);for(const key of ['showPaused','alerts','removeLogo'])payload.set(key,fields[key]?'1':'0');if(fields.file?.size)payload.set('logo_file',fields.file);payload.set('version',String(revision));payload.set('_method','PUT');const result=await NexoraOwnerClient.request('/owner/platform/settings','POST',payload,false);NexoraOwnerClient.state.snapshot=result.snapshot;return;}return write(revision,d=>{d.settings={...fields};});};
  async function refreshMalls(){
    if(remote){const result=await NexoraOwnerClient.request('/owner/snapshot');NexoraOwnerClient.state.snapshot=result.snapshot;serverMalls=result.snapshot.malls;}
  }
  async function saveMall(path,method,data){
    let result;
    try{result=await NexoraOwnerClient.request(path,method,data);}
    catch(error){if(error.status===409)await refreshMalls();throw error;}
    const index=serverMalls.findIndex(m=>m.id===result.mall.id);
    if(index===-1)serverMalls.push(result.mall);else serverMalls[index]=result.mall;
    serverMalls.sort((a,b)=>a.name.localeCompare(b.name,'ar'));
    mallChannel?.postMessage('changed');
    return result.mall;
  }
  async function purgePreview(id){
    const mall=serverMalls.find(m=>m.id===id);
    if(!remote||!mall||mall.state!=='archived')throw Error('الحذف النهائي متاح للمولات الموجودة في المحذوفات فقط.');
    return NexoraOwnerClient.request('/owner/malls/'+mall.recordId+'/purge-preview');
  }
  async function purgeMall(id,version){
    const mall=serverMalls.find(m=>m.id===id);
    if(!remote||!mall||mall.state!=='archived')throw Error('المول غير موجود في المحذوفات.');
    await NexoraOwnerClient.request('/owner/malls/'+mall.recordId+'/purge','DELETE',{version,confirm:true},false);
    await refreshMalls();mallChannel?.postMessage('changed');
  }
  const mallOf=o=>o.mallId||'alhamra'; // All legacy Phase 4 checkouts were placed at Al-Hamra.
  const storeMall=s=>s.mallId||'alhamra';
  window.PlatformOwner={key,session,covers,validDate,load,snapshot,mall,state,settings,mallOf,storeMall,allowed,refreshMalls,purgePreview,purgeMall};
})();
