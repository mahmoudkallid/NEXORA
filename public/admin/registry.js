/* Shared administrative records. Commercial order and vendor data stay in their original stores. */
(() => {
  'use strict';
  if(window.NexoraPublicState)return;
  const key='nexora.phase6.mall.v1', session='nexora.phase6.admin-session';
  const live=window.NexoraAdminClient?.state.authenticated===true;
  const mall=window.NexoraMallData, bases=mall.stores.slice(), levels=mall.floors.slice();
  const initial=()=>({version:1,revision:0,stores:{},floors:{},contracts:{},reviews:{},defaults:[],accounts:[],settings:{name:mall.mall.name,contact:'',review:false,alerts:true,low:3}});
  const obj=x=>x!==null&&typeof x==='object'&&!Array.isArray(x);
  const str=x=>typeof x==='string'&&x.length<=2000;
  const validId=x=>typeof x==='string'&&/^[a-zA-Z0-9-]{1,80}$/.test(x);
  const percent=x=>Number.isFinite(x)&&x>=0&&x<=100;
  const hasDate=x=>typeof x==='string'&&/^\d{4}-\d{2}-\d{2}$/.test(x)&&Number.isFinite(Date.parse(x));
  const own=(map,id)=>Object.hasOwn(map,id)?map[id]:undefined;
  const error=()=>Error('تعذّرت قراءة سجل الإدارة. احتُفظ بالبيانات المخزنة دون استبدالها.');
  function validate(d){
    if(!obj(d)||d.version!==1||!Number.isInteger(d.revision)||!['stores','floors','contracts','reviews','settings'].every(k=>obj(d[k]))||!Array.isArray(d.defaults)||!Array.isArray(d.accounts))throw error();
    if(!str(d.settings.name)||!str(d.settings.contact)||!Number.isInteger(d.settings.low)||d.settings.low<0||typeof d.settings.review!=='boolean'||typeof d.settings.alerts!=='boolean')throw error();
    for(const [id,f] of Object.entries(d.floors))if(!validId(id)||!obj(f)||!str(f.name)||!Number.isInteger(f.capacity)||f.capacity<0)throw error();
    for(const [id,s] of Object.entries(d.stores)){
      if(!validId(id)||!obj(s)||!str(s.name)||!str(s.description)||!str(s.unit)||!mall.categories.some(c=>c.id===s.category)||![...levels.map(f=>f.id),...Object.keys(d.floors)].includes(s.floor)||!['active','paused','pending'].includes(s.state))throw error();
    }
    for(const [id,c] of Object.entries(d.contracts)){
      if(!validId(id)||!obj(c)||!validId(c.storeId)||!Array.isArray(c.history)||!c.history.length||!c.history.every(h=>obj(h)&&Number.isFinite(h.at)&&hasDate(h.start)&&hasDate(h.end)&&h.end>=h.start&&percent(h.rate)&&str(h.note)&&typeof h.paused==='boolean'))throw error();
    }
    for(const r of Object.values(d.reviews))if(!obj(r)||!str(r.signature)||!str(r.reason)||!['approved','rejected','stopped'].includes(r.state))throw error();
    if(!d.defaults.every(r=>obj(r)&&Number.isFinite(r.at)&&percent(r.rate))||!d.accounts.every(a=>obj(a)&&validId(a.id)&&str(a.name)&&['customer','vendor','admin','officer'].includes(a.role)))throw error();
    return d;
  }
  function load(){if(live)return structuredClone(NexoraAdminClient.state.data.d);try{const v=localStorage.getItem(key);return v===null?initial():validate(JSON.parse(v));}catch{throw error();}}
  let data;try{data=load();}catch{data=initial();}
  async function save(revision,edit){
    if(live)throw Error('ربط هذه العملية بالخادم سيُنجز ضمن مرحلة العقود والعمليات القادمة.');
    const commit=()=>{
      if(!sessionStorage.getItem(session))throw Error('افتح جلسة مدير تجريبية أولاً.');
      const d=load();if(d.revision!==revision)throw Error('تغيّرت البيانات في تبويب آخر. حدّث الصفحة ثم أعد التعديل.');
      edit(d);d.revision++;validate(d);
      try{localStorage.setItem(key,JSON.stringify(d));}catch{throw Error('تعذّر الحفظ. تحقق من مساحة المتصفح وإعدادات التخزين.');}
    };
    return navigator.locks?navigator.locks.request(key,commit):commit();
  }
  const localDay=t=>{const d=new Date(t);return [d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');};
  const signature=o=>JSON.stringify([o.productId,o.type,o.value,o.start,o.end]);
  const review=(id,o,d=data)=>{
    const r=own(d.reviews,id+'/'+o.id);
    if(r){if(r.state!=='approved')return r.state;return r.signature===signature(o)?'approved':'pending';}
    return d.settings.review?'pending':'open';
  };
  function effective(id,at,vendorRates=[],d=data){
    if(live)return Number(NexoraAdminClient.state.data.currentRates?.[id]??0);
    const day=localDay(at),terms=Object.values(d.contracts).filter(c=>c.storeId===id)
      .map(c=>c.history.filter(h=>h.at<=at).at(-1)).filter(h=>h&&!h.paused&&h.start<=day&&h.end>=day).sort((a,b)=>b.at-a.at);
    if(terms.length)return terms[0].rate;
    const vendor=[...vendorRates].reverse().find(r=>r.from<=at);
    return vendor?.percent??d.defaults.filter(r=>r.at<=at).at(-1)?.rate??5;
  }
  function identity(seed,a,local){
    const out={};
    for(const k of ['name','category','description']){
      const value=local[k];
      out[k]=a&&(!str(value)||value===(a.vendorBaseline?.[k]??''))?a[k]:(str(value)&&value)||a?.[k]||seed[k];
    }
    return out;
  }
  function directory(d){
    if(live)return structuredClone(NexoraAdminClient.state.data.stores);
    return [...new Set([...bases.map(s=>s.id),...Object.keys(d.stores)])].map(id=>{
      const orig=bases.find(s=>s.id===id),a=own(d.stores,id);
      let local={};try{local=JSON.parse(localStorage.getItem('nexora.phase5.store.'+id))?.settings||{};}catch{}
      const category=mall.categories.find(c=>c.id===(a?.category||local.category||orig?.category))||mall.categories[0];
      const img=category.image;
      const seed=orig||{id,mapId:null,english:'NEXORA',floor:'GF',featured:99,monogram:'NX',status:'open',image:img,gallery:[img],products:[],location:'موقع إداري تجريبي',eyebrow:'NEXORA',headline:'اختيارات المتجر',intro:'اكتشف التشكيلة.',tone:'#761c35'};
      return {...seed,...identity(seed,a,local),
        floor:a?.floor||seed.floor,unit:a?.unit??seed.unit,adminState:a?.state||'active'};
    });
  }
  const floors=live?structuredClone(NexoraAdminClient.state.data.floors||[]):[...new Set([...levels.map(f=>f.id),...Object.keys(data.floors)])].map(id=>({id,short:id,...levels.find(f=>f.id===id),...own(data.floors,id)}));
  const all=directory(data),admin=typeof document!=='undefined'&&document.documentElement.dataset.mallAdmin==='true';
  if(!live){
    mall.stores=admin?all:all.filter(s=>s.adminState==='active');mall.floors=floors;
    mall.mall.name=data.settings.name;mall.offers=mall.offers.filter(o=>mall.stores.some(s=>s.id===o.storeId));
  }
  window.MallAdminData={key,session,load,save,directory,resolveIdentity:(seed,local)=>identity(seed,own(data.stores,seed.id),local),effective,signature,review,localDay,floors,own};
  if(typeof window.addEventListener==='function'&&typeof location!=='undefined')window.addEventListener('storage',e=>{if(e.key===key&&!admin)location.reload();});
})();
