(() => {
  'use strict';
  const key='nexora.phase4.orders',session='nexora.phase5.vendor-session';
  const status=['طلب جديد','قيد التجهيز','تم تجهيز المنتجات','جاهز للتجميع','تم تجميع الطلب','قيد الاستلام أو التوصيل','تم التسليم','ملغي'];
  function current(){if(window.NexoraVendorClient)return NexoraVendorClient.state.authenticated?NexoraVendorClient.state.store.id:null;return sessionStorage.getItem(session);}
  function login(id){if(window.NexoraVendorClient)throw Error('سجّل الدخول بحساب التاجر أولًا.');if(!VendorData.original.getStore(id))throw Error('اختر متجراً معتمداً.');sessionStorage.setItem(session,id);}
  function read(){
    if(window.NexoraVendorClient)return NexoraVendorClient.state.orders||[];
    const broken=()=>Error('سجل الطلبات المحلي غير قابل للقراءة. لم تُعدّل أي بيانات.');
    let orders;try{orders=JSON.parse(localStorage.getItem(key)||'[]');}catch{throw broken();}
    const level=n=>Number.isInteger(n)&&n>=0&&n<=6;
    if(!Array.isArray(orders)||!orders.every(o=>o&&(o.version===undefined||o.version===1)&&typeof o.id==='string'&&level(o.status)&&Number.isFinite(Date.parse(o.createdAt))&&Array.isArray(o.subOrders)&&o.subOrders.length&&o.subOrders.every(g=>g&&g.parentId===o.id&&typeof g.id==='string'&&typeof g.storeId==='string'&&level(g.status)&&Number.isFinite(g.total)&&g.total>=0&&Array.isArray(g.items)&&g.items.every(i=>i&&i.storeId===g.storeId&&typeof i.name==='string'&&Number.isInteger(i.quantity)&&i.quantity>0&&Number.isFinite(i.price)))))throw broken();
    return orders;
  }
  function rows(store=current()){
    if(store!==current())throw Error('جلسة متجر مختلفة.');
    if(window.NexoraVendorClient)return read().filter(g=>g.storeId===String(store)).slice().sort((a,b)=>b.createdAt.localeCompare(a.createdAt));
    return read().flatMap(o=>o.subOrders.filter(g=>g.storeId===store).map(g=>({...g,createdAt:o.createdAt,method:o.method,delivered:o.status===6||g.status===6,customer:o.customer?.name||'زائر'}))).sort((a,b)=>b.createdAt.localeCompare(a.createdAt));
  }
  async function advance(parent,id,next){
    if(window.NexoraVendorClient){const g=rows().find(g=>g.id===id&&g.parentId===parent);if(!g)throw Error('طلب غير متاح.');try{const result=await NexoraVendorClient.request('/user/sub-orders/'+encodeURIComponent(id)+'/advance','PATCH',{version:g.version,next},false);NexoraVendorClient.state.orders=result.orders;}catch(error){await refresh().catch(()=>{});throw error;}return;}
    const store=current();
    const commit=()=>{
      const all=read(),o=all.find(o=>o.id===parent),g=o?.subOrders.find(g=>g.id===id&&g.storeId===store);
      if(!g||!store||current()!==store||o.status>=4||g.status>=3||next!==g.status+1)throw Error('تعذّر الانتقال إلى هذه الحالة. حدّث تفاصيل الطلب.');
      g.status=next;o.status=Math.max(o.status,Math.min(...o.subOrders.map(g=>g.status)));
      try{localStorage.setItem(key,JSON.stringify(all));}catch{throw Error('تعذّر حفظ حالة الطلب في هذا المتصفح.');}
    };
    return navigator.locks?navigator.locks.request('nexora.phase4.checkout',commit):commit();
  }
  async function refresh(){if(!window.NexoraVendorClient)return;const result=await NexoraVendorClient.request('/user/sub-orders');NexoraVendorClient.state.orders=result.orders;window.dispatchEvent(new Event('vendor:refresh'));}
  function rateAt(rates,date,store=current()){if(window.NexoraVendorClient)return Number(NexoraVendorClient.state.wallet?.rate??0);if(window.MallAdminData)return MallAdminData.effective(store,typeof date==="number"?date:Date.parse(date),rates);return [...rates].reverse().find(r=>r.from<=(typeof date==="number"?date:Date.parse(date)))?.percent??5;}
  function wallet(rows,rates,range={}){
    if(window.NexoraVendorClient){
      const source=NexoraVendorClient.state.wallet;if(!source)return {gross:0,pending:0,commission:0,net:0,entries:[],payouts:[]};
      const day=value=>{const d=new Date(value);return [d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');},matches=value=>(!range.from||day(value)>=range.from)&&(!range.to||day(value)<=range.to);
      const result={gross:0,pending:0,commission:0,net:Number(source.available),entries:[],payouts:source.payouts.filter(p=>matches(p.paidAt))};
      for(const r of source.orders.filter(r=>matches(r.createdAt))){const gross=Math.round(Number(r.total)*100),e=r.earning;result.gross+=gross;if(!e)result.pending+=gross;else result.commission+=Math.round(Number(e.commission)*100);result.entries.push({id:r.id,createdAt:r.createdAt,total:Number(r.total),percent:Number(r.percent),commission:e?Number(e.commission):0,net:e?Number(e.net):0,delivered:!!e});}
      for(const key of ['gross','pending','commission'])result[key]/=100;return result;
    }

    const result={gross:0,pending:0,commission:0,net:0,entries:[]};
    for(const r of rows){
      if(r.cancelled||r.status===7)continue;
      const gross=Math.round(Number(r.total)*100),percent=rateAt(rates,r.createdAt,r.storeId),fee=Math.round(gross*percent/100);
      result.gross+=gross;
      if(window.NexoraVendorClient){result.pending+=gross;continue;}
      if(r.delivered){result.commission+=fee;result.net+=gross-fee;}else result.pending+=gross;
      result.entries.push({...r,percent,commission:r.delivered?fee/100:0,net:r.delivered?(gross-fee)/100:0});
    }
    for(const k of ['gross','pending','commission','net'])result[k]/=100;
    return result;
  }
  function payload(g){if(window.NexoraVendorClient)throw Error('استخدم رمز التجميع الموثق الصادر من الخادم.');if(g.storeId!==current()||g.status<3)throw Error('يصدر الرمز بعد جاهزية الطلب للتجميع.');
    return JSON.stringify({version:1,parentId:g.parentId,subOrderId:g.id,storeId:g.storeId});}
  window.VendorOrders={refresh,read,current,login,logout:()=>sessionStorage.removeItem(session),rows,advance,status,wallet,rateAt,payload};
})();
