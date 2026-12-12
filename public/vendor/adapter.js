/* Overlay the original fixtures in memory. The persisted catalog stays untouched. */
(() => {
  'use strict';
  if(window.NexoraPublicState)return;
  const live=window.NexoraVendorClient?.state.authenticated===true;
  const original = live?{...window.NexoraCatalog,stores:[NexoraVendorClient.state.store],products:NexoraVendorClient.state.products,getProduct:id=>NexoraVendorClient.state.products.find(p=>p.id===id),getStore:id=>String(id)===NexoraVendorClient.state.store.id?NexoraVendorClient.state.store:undefined,forStore:id=>String(id)===NexoraVendorClient.state.store.id?NexoraVendorClient.state.products:[]}:window.NexoraCatalog;
  const prefix = 'nexora.phase5.store.';
  const base = new Map(original.products.map(p => [p.id,p]));
  const empty = () => ({version:1,revision:0,products:{},offers:{},settings:{},rates:[]});
  const record = x => x && typeof x==='object' && !Array.isArray(x);
  const idOK = id => typeof id==='string' && /^[a-z\d-]{1,90}$/i.test(id);
  const textOK = s => typeof s==='string' && s.length<=2000;
  const number = x => Number.isFinite(x) && x>=0 && x<=10000000;
  const qty = x => number(x) && Number.isInteger(x);
  const imageOK = s => typeof s==='string' && (/^\.\.\/(assets|store-experience\/assets|mall\/parallax-shoes)\/[\w.-]+$/.test(s)||/^parallax-shoes\/[\w.-]+$/.test(s)||/^data:image\/(jpeg|png|webp);base64,[a-zA-Z0-9+/=]+$/.test(s));
  const err = () => Error('تعذّرت قراءة بيانات المتجر المحلية. احتُفظ بالنسخة المخزنة دون تعديل.');
  function validate(d,store){
    if(!record(d)||d.version!==1||!qty(d.revision)||!record(d.products)||!record(d.offers)||!record(d.settings)||!Array.isArray(d.rates))throw err();
    for(const [id,p] of Object.entries(d.products)){
      if(!idOK(id)||!record(p)||p.id!==id||p.storeId!==store||(base.has(id)&&base.get(id).storeId!==store)||(!base.has(id)&&!id.startsWith('v-'+store+'-')))throw err();
      if(![p.name,p.description,p.category].every(textOK)||!p.name.trim()||!p.category.trim()||!number(p.price)||!qty(p.stock)||!imageOK(p.image)||!['active','paused','deleted'].includes(p.state))throw err();
      if(!Array.isArray(p.colors)||!p.colors.every(c=>record(c)&&idOK(c.id)&&textOK(c.name)&&/^#[\da-f]{6}$/i.test(c.hex))||!Array.isArray(p.sizes)||!p.sizes.every(textOK)||!record(p.variantStock)||!Object.values(p.variantStock).every(qty))throw err();
    }
    for(const [id,o] of Object.entries(d.offers)){
      if(!idOK(id)||!record(o)||o.id!==id||!idOK(o.productId)||!['percent','fixed'].includes(o.type)||!number(o.value)||o.value<=0||(o.type==='percent'&&o.value>100)||!Number.isFinite(o.start)||!Number.isFinite(o.end)||o.end<=o.start||typeof o.enabled!=='boolean')throw err();
    }
    for(const [k,v] of Object.entries(d.settings)){
      if(['logo','hero'].includes(k)?!imageOK(v):!['name','description','category','contact','hours','compact'].includes(k)||!textOK(v))throw err();
    }
    if(!d.rates.every(r=>record(r)&&Number.isFinite(r.from)&&number(r.percent)&&r.percent<=100))throw err();
    return d;
  }
  function load(store){
    if(live){if(!original.getStore(store))throw err();return {...empty(),revision:NexoraVendorClient.state.store.version,settings:structuredClone(NexoraVendorClient.state.store),offers:structuredClone(NexoraVendorClient.state.offers||{})};}
    if(!original.getStore(store))throw err();
    try {const raw=localStorage.getItem(prefix+store);return raw===null?empty():validate(JSON.parse(raw),store);}catch{throw err();}
  }
  function write(store,edit,revision){
    if(live)throw Error('حفظ العروض وإعدادات المتجر سيُربط بالخادم في المراحل القادمة.');
    const change=()=>{
      const d=load(store);
      if(revision!==undefined&&d.revision!==revision)throw Error('تغيّرت بيانات المتجر. أعد فتح النموذج قبل الحفظ.');
      edit(d);d.revision++;validate(d,store);
      try{localStorage.setItem(prefix+store,JSON.stringify(d));}catch{throw Error('تعذّر الحفظ. تحقّق من مساحة المتصفح أو استخدم صورة أصغر.');}
    };
    return navigator.locks?navigator.locks.request(prefix+store,change):Promise.resolve().then(change);
  }
  const round = n => Math.round((n+Number.EPSILON)*100)/100;
  const offerState=(o,time=Date.now(),id=sessionStorage.getItem('nexora.phase5.vendor-session'))=>{
    if(live){if(['pending','rejected','stopped','invalid'].includes(o.state))return o.state;return !o.enabled?'paused':time<o.start?'upcoming':time>=o.end?'ended':'active';}
    const review=window.MallAdminData?.review(id,o);
    if(['pending','rejected','stopped'].includes(review))return review;
    return !o.enabled?'paused':time<o.start?'upcoming':time>=o.end?'ended':'active';};
  function amount(price,o){return round(Math.max(0,o.type==='percent'?price*(1-o.value/100):price-o.value));}
  function inventory(store,d=load(store)){
    if(live){if(!original.getStore(store))throw err();return structuredClone(NexoraVendorClient.state.products);}
    const ids=new Set([...original.forStore(store).map(p=>p.id),...Object.keys(d.products)]);
    return [...ids].map(id=>{
      const old=base.get(id), patch=d.products[id];
      const p={currency:'USD',details:[],sizeLabel:'المقاس',badge:'',createdAt:new Date(0).toISOString(),isDemo:true,state:'active',...old,...patch};
      if(patch){
        // Catalog-only fields must always come from the trusted fixture.
        p.gallery=old?.gallery;p.createdAt=old?.createdAt||'1970-01-01';p.details=old?.details||[];
        p.sizeLabel=old?.sizeLabel||'المقاس';p.badge=old?.badge||'';p.oldPrice=old?.oldPrice||null;
        p.colors=p.colors.map(c=>({...old?.colors.find(i=>i.id===c.id),id:c.id,name:c.name,hex:c.hex}));
        if(!old||p.image!==old.image){p.gallery=[{src:p.image,label:'صورة المنتج'}];p.colors=p.colors.map(({id,name,hex})=>({id,name,hex}));}
      }
      p.basePrice=p.price;
      const discounts=Object.values(d.offers).filter(o=>o.productId===id&&offerState(o,Date.now(),store)==='active').map(o=>amount(p.price,o));
      if(discounts.length){p.price=Math.min(...discounts,p.price);p.oldPrice=p.basePrice;}
      else if(patch&&p.price!==old?.price)p.oldPrice=null;
      p.onSale=p.oldPrice>p.price;p.discount=p.onSale?Math.round((1-p.price/p.oldPrice)*100):0;
      return p;
    }).filter(p=>p.state!=='deleted');
  }
  function settings(s,d){if(live)return {...s,...d.settings};return {...s,...d.settings,...(window.MallAdminData?MallAdminData.resolveIdentity(s,d.settings):{})};}
  const products=[],stores=[];let expires=Infinity;
  for(const store of original.stores){
    let d;
    try{d=load(store.id);}catch{d=empty();}
    products.push(...inventory(store.id,d).filter(p=>p.state==='active'));
    stores.push(settings(store,d));
    for(const o of Object.values(d.offers))if(o.enabled)for(const date of [o.start,o.end])if(date>Date.now())expires=Math.min(expires,date);
  }
  window.NexoraCatalog={...original,products,stores,getProduct:id=>products.find(p=>p.id===id),getStore:id=>stores.find(s=>s.id===id),forStore:id=>products.filter(p=>p.storeId===id)};
  window.VendorData={original,load,write,inventory,settings,offerState,amount,round,prefix,imageOK};
  if(typeof location!=='undefined'){
    const vendor=location.pathname.includes('/vendor/');
    function refresh(){
      if(vendor||document.documentElement.dataset.mallAdmin==='true')window.dispatchEvent(new Event('vendor:refresh'));
      else location.reload();
    }
    window.addEventListener('storage',e=>{if(e.key?.startsWith(prefix))refresh();});
    window.addEventListener('pageshow',e=>{if(e.persisted)location.reload();});
    if(expires<Infinity)setTimeout(()=>location.reload(),Math.min(2147483647,Math.max(100,expires-Date.now()+50)));
  }
})();
