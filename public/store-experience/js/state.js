/* Local demo state, deliberately independent of legacy state keys. */
(() => {
  'use strict';
  const C=window.NexoraCatalog;
  if(window.NexoraShopping){installServerState(C,window.NexoraShopping);return;}
  const CART=C.isDemo===false?'nexora.catalog.cart.v1':'nexora.phase3.cart.v1', FAV=C.isDemo===false?'nexora.catalog.favorites.v1':'nexora.phase3.favorites.v1';
  let writable=true, memory=new Map();
  function read(key){try{return JSON.parse(localStorage.getItem(key)||'null');}catch(_){return memory.get(key)||null;}}
  function write(key,value){memory.set(key,value);try{localStorage.setItem(key,JSON.stringify(value));}catch(_){writable=false;}}
  const keyOf=(id,color,size)=>JSON.stringify([id,color||null,size||null]);
  function valid(p,color,size){return p && (p.colors.length ? p.colors.some(c=>c.id===color) : color===null) && (p.sizes.length ? p.sizes.includes(size) : size===null);}
  function stock(p,color,size){if(C.isDemo===false&&!valid(p,color,size))return 0;return p?.variantStock?.[`${color||''}|${size||''}`] ?? p?.stock ?? 0;}
  function sanitize(value){
    const result=[];
    if(value?.version!==1 || !Array.isArray(value.items))return result;
    for(const raw of value.items.slice(0,300)){
      if(!raw || typeof raw!=='object')continue;
      const p=C.getProduct(raw.productId), color=raw.color??null, size=raw.size??null;
      if(!valid(p,color,size)||!Number.isInteger(raw.quantity)||raw.quantity<1)continue;
      const max=stock(p,color,size); if(!max)continue;
      const key=keyOf(p.id,color,size), old=result.find(i=>i.key===key);
      if(old)old.quantity=Math.min(max,old.quantity+raw.quantity);
      else result.push({key,productId:p.id,storeId:p.storeId,color,size,quantity:Math.min(max,raw.quantity)});
    } return result;
  }
  let cart=sanitize(read(CART));
  const cleanFav=(v)=>new Set(Array.isArray(v)?v.filter(id=>typeof id==='string' && C.getProduct(id)):[]);
  let favorites=cleanFav(read(FAV));
  function emit(){window.dispatchEvent(new CustomEvent('nx:state'));}
  function persist(){write(CART,{version:1,items:cart});emit();}
  const snapshot=()=>cart.map(i=>({...i}));
  window.NexoraState={
    cart:snapshot, storedCart:()=>sanitize(read(CART)), favorites:()=>[...favorites], isFavorite:id=>favorites.has(id), isPersistent:()=>writable,
    count:()=>cart.reduce((n,i)=>n+i.quantity,0), total:()=>cart.reduce((n,i)=>n+C.getProduct(i.productId).price*i.quantity,0),
    available:stock, keyOf,
    toggleFavorite(id){if(!C.getProduct(id))return;favorites.has(id)?favorites.delete(id):favorites.add(id);write(FAV,[...favorites]);emit();return favorites.has(id);},
    add(id,color,size,quantity){
      const p=C.getProduct(id);
      if(!valid(p,color,size))return {ok:false,message:'اختر المقاس واللون المتاحين أولاً.'};
      if(!Number.isInteger(quantity)||quantity<1)return {ok:false,message:'أدخل كمية صحيحة أكبر من صفر.'};
      const max=stock(p,color,size), key=keyOf(id,color,size), old=cart.find(i=>i.key===key);
      if(quantity+(old?.quantity||0)>max)return {ok:false,message:`المتاح التجريبي لهذه المواصفات ${max} قطع، وفي السلة ${old?.quantity||0}.`};
      if(old)old.quantity+=quantity;else cart.push({key,productId:id,storeId:p.storeId,color,size,quantity});
      persist();return {ok:true,message:writable?'أُضيف إلى سلتك التجريبية.':'أُضيف مؤقتاً؛ المتصفح يمنع الحفظ بعد الإغلاق.'};
    },
    update(key,quantity){
      const row=cart.find(i=>i.key===key);if(!row)return false;
      const p=C.getProduct(row.productId);
      if(!Number.isInteger(quantity)||quantity<1||quantity>stock(p,row.color,row.size))return false;
      row.quantity=quantity;persist();return true;
    },
    remove(key){cart=cart.filter(i=>i.key!==key);persist();},
    clear(){cart=[];persist();}
  };
  window.addEventListener('storage',e=>{if(e.key===CART||e.key===FAV||e.key===null){cart=sanitize(read(CART));favorites=cleanFav(read(FAV));emit();}});

  function installServerState(catalog,state){
    let queue=Promise.resolve(),lastMessage='',channel;
    const stamp='nexora.shopping.changed',receiptKey='nexora.catalog.import.v1';
    const enqueue=fn=>{const result=queue.then(fn);queue=result.catch(()=>{});return result;};
    const scoped=(fn,failure)=>{const context=state.context;return enqueue(()=>{if(context!==state.context){lastMessage='تغيّرت جلسة الحساب. راجع الاختيارات ثم أعد المحاولة.';return typeof failure==='function'?failure():failure;}return fn();});};
    const keyOf=(id,color,size)=>JSON.stringify([id,color||null,size||null]);
    const emit=()=>window.dispatchEvent(new CustomEvent('nx:state'));
    function announce(text){
      if(!text)return;
      const show=()=>{
        if(window.NexoraUI?.toast)NexoraUI.toast(text);
        else if(typeof window.showToast==='function')window.showToast(text);
        else {const box=document.getElementById('message');if(box){box.textContent=text;box.hidden=false;}}
      };
      if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',show,{once:true});else show();
    }
    function apply(next){
      for(const id of next.unavailable||[]){const p=catalog.getProduct(id);if(p){p.stock=0;p.state='unavailable';}}
      for(const product of next.products){const previous=catalog.getProduct(product.id);if(previous)Object.assign(previous,product);else catalog.products.push(product);}
      for(const store of next.stores){const previous=catalog.getStore(store.id);if(previous)Object.assign(previous,store);else catalog.stores.push(store);}
      Object.assign(state,next);emit();
      if(next.notices.length)announce(next.notices.join(' '));
    }
    async function send(url,method='GET',data){
      let response;
      try{response=await fetch(url,{method,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json',...(data?{'Content-Type':'application/json','X-CSRF-TOKEN':state.csrfToken}:{})},...(data?{body:JSON.stringify(data)}:{})});}
      catch{throw Error('تعذّر الاتصال بالخادم. اختياراتك المحفوظة لم تُستبدل؛ أعد المحاولة بعد عودة الاتصال.');}
      let result;try{result=await response.json();}catch{throw Error('تعذّر قراءة رد الخادم. حدّث الصفحة للتحقق من آخر حالة محفوظة.');}
      if(result.state)apply(result.state);
      if(!response.ok){const error=Error((response.status===419?'تغيّرت جلسة الدخول. راجع اختياراتك المحدّثة ثم أعد المحاولة.':null)||Object.values(result.errors||{}).flat()[0]||(response.status===404?'لم يعد المنتج أو الاختيار متاحًا.':result.message)||'تعذّر حفظ الاختيار.');error.status=response.status;error.applied=!!result.state;throw error;}
      return result;
    }
    function notify(){channel?.postMessage('changed');try{localStorage.setItem(stamp,crypto.randomUUID());}catch{}}
    async function perform(url,method,data){
      try{const result=await send(url,method,{...data,context:state.context,version:state.version});lastMessage=result.message||'';notify();return {ok:true,message:lastMessage};}
      catch(error){
        if(!error.applied){try{await send('/customer/shopping-state');}catch{}}
        if(error.status===404&&data?.product_id){const p=catalog.getProduct(String(data.product_id));if(p){p.stock=0;p.state='unavailable';emit();}}lastMessage=error.message;return {ok:false,message:lastMessage};
      }
    }
    const available=(p,color,size)=>{
      if(!p||p.state==='unavailable'||(p.colors.length?!p.colors.some(c=>c.id===color):color!==null)||(p.sizes.length?!p.sizes.includes(size):size!==null))return 0;
      return p.variantStock?.[`${color||''}|${size||''}`]??p.stock;
    };
    const copy=()=>state.items.map(i=>({...i}));
    const api={
      isServer:true,cart:copy,storedCart:copy,favorites:()=>state.favorites.slice(),isFavorite:id=>state.favorites.includes(id),
      checkpoint:()=>({context:state.context,version:state.version}),
      isPersistent:()=>true,isAccount:()=>state.customer,count:()=>state.count,total:()=>Number(state.total),available,keyOf,lastMessage:()=>lastMessage,
      refresh:()=>enqueue(async()=>{try{await send('/customer/shopping-state');return true;}catch(error){lastMessage=error.message;return false;}}),
      add:(id,color,size,quantity)=>scoped(()=>perform('/customer/cart/items','POST',{product_id:Number(id),color,size,quantity}),()=>({ok:false,message:lastMessage})),
      update:(key,quantity)=>scoped(async()=>{const row=state.items.find(i=>i.key===key);if(!row){lastMessage='تغيّرت السلة. راجع الاختيارات المحدّثة.';return false;}return (await perform('/customer/cart/items/'+row.id,'PATCH',{quantity})).ok;},false),
      remove:key=>scoped(async()=>{const row=state.items.find(i=>i.key===key);if(!row)return false;return (await perform('/customer/cart/items/'+row.id,'DELETE',{})).ok;},false),
      clear:()=>scoped(async()=> (await perform('/customer/cart/items','DELETE',{})).ok,false),
      toggleFavorite:id=>scoped(async()=>{const save=!state.favorites.includes(id);const result=await perform('/customer/favorites/'+encodeURIComponent(id),save?'PUT':'DELETE',{});return result.ok?state.favorites.includes(id):null;},null)
    };
    async function importLegacy(){
      let oldCart,oldFavorites,receipt;
      try{oldCart=JSON.parse(localStorage.getItem('nexora.catalog.cart.v1')||'null');}catch{}
      try{oldFavorites=JSON.parse(localStorage.getItem('nexora.catalog.favorites.v1')||'null');}catch{}
      const items=(oldCart?.version===1&&Array.isArray(oldCart.items)?oldCart.items:[]).slice(0,300).filter(i=>i&&/^\d+$/.test(i.productId)&&Number.isInteger(i.quantity)&&i.quantity>0&&i.quantity<=100000&&(i.color==null||typeof i.color==='string'&&i.color.length<=50)&&(i.size==null||typeof i.size==='string'&&i.size.length<=50)).map(i=>({product_id:Number(i.productId),color:i.color??null,size:i.size??null,quantity:i.quantity}));
      const favorites=[...new Set((Array.isArray(oldFavorites)?oldFavorites:[]).filter(id=>typeof id==='string'&&/^\d+$/.test(id)).map(Number))].slice(0,300);
      if(!items.length&&!favorites.length)return;
      try{receipt=JSON.parse(localStorage.getItem(receiptKey)||'null');}catch{}
      if(receipt?.done)return;
      if(!receipt||typeof receipt.token!=='string'||!/^[-a-f0-9]{36}$/i.test(receipt.token))receipt={token:crypto.randomUUID(),done:false};
      // Persist the one-time identity before sending. If storage is blocked, never risk a duplicate import.
      try{localStorage.setItem(receiptKey,JSON.stringify(receipt));}catch{announce('تعذّر نقل اختياراتك السابقة تلقائيًا. ما زالت محفوظة في المتصفح.');return;}
      const result=await perform('/customer/shopping/import','POST',{token:receipt.token,items,favorites});
      if(result.ok){receipt.done=true;try{localStorage.setItem(receiptKey,JSON.stringify(receipt));}catch{}announce(result.message);}
      else announce(result.message);
    }
    window.NexoraState=api;
    apply(state); // Hydrate cart/favorite products independently of the visible catalog page.
    api.ready=enqueue(importLegacy);
    try{channel=new BroadcastChannel('nexora.shopping');channel.onmessage=()=>api.refresh();}catch{}
    window.addEventListener('storage',e=>{if(e.key===stamp)api.refresh();});
    window.addEventListener('focus',()=>api.refresh());
    document.addEventListener('visibilitychange',()=>{if(!document.hidden)api.refresh();});
    window.addEventListener('pageshow',e=>{if(e.persisted)api.refresh();});

  }
})();
