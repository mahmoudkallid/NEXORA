/* Phase 7 writes the checkout record under the same lock used by checkout and vendors. */
(() => {
  'use strict';
  let lastMessage='';
  const key = 'nexora.phase4.orders';
  const session = 'nexora.phase7.officer';
  const labels = {
    waiting:'بانتظار التجار', ready:'جاهز للتجميع', assembling:'قيد التجميع', packed:'طرد مكتمل',
    pickup:'جاهز للاستلام', dispatch:'خرج للتوصيل', delivered:'تم التسليم', cancelled:'ملغي', review:'يتطلب مراجعة'
  };
  const fail = message => { throw new Error(message); };
  const validTime = value => typeof value === 'string' && Number.isFinite(Date.parse(value));
  function problem(order) {
    if (!['pickup','delivery'].includes(order.method) || !Number.isFinite(Number(order.total)) ||
        new Set(order.subOrders.map(g=>g.id)).size !== order.subOrders.length ||
        new Set(order.subOrders.map(g=>g.storeId)).size !== order.subOrders.length) return true;
    const f = order.fulfillment;
    if (f === undefined) return false; // Historic orders can already be at stage 4, 5 or 6.
    if (!f || f.version !== 1 || !Array.isArray(f.scans) || !Array.isArray(f.events)) return true;
    const seen = new Set();
    for (const s of f.scans) {
      if (!s || !validTime(s.at) || seen.has(s.id) || !order.subOrders.some(g=>g.id===s.id && g.storeId===s.store && g.status>=3)) return true;
      seen.add(s.id);
    }
    return f.events.some(e=>!e || !validTime(e.at) || !['pack','pickup','dispatch','deliver','cancel'].includes(e.type));
  }
  function state(o) {
    if(o.cancelled||o.status===7)return 'cancelled';
    if (problem(o)) return 'review';
    if (o.status===6) return 'delivered';
    if (o.status===5) return o.method==='pickup'?'pickup':'dispatch';
    if (o.status===4) return 'packed';
    if (o.fulfillment?.scans.length) return 'assembling';
    return o.subOrders.some(g=>g.status===3)?'ready':'waiting';
  }
  function parseScan(raw,order,manual) {
    const value=String(raw).trim();
    if (manual) {
      const group=order.subOrders.find(g=>g.id===value);
      if (group) return {version:1,parentId:order.id,subOrderId:group.id,storeId:group.storeId};
    }
    let qr;
    try { qr=JSON.parse(value); } catch { fail('محتوى غير صالح. الصق نص QR أو معرّف الطلب الفرعي كاملاً.'); }
    if (!qr || qr.version!==1 || !['parentId','subOrderId','storeId'].every(k=>typeof qr[k]==='string' && qr[k])) fail('صيغة الرمز غير متوافقة مع رمز التاجر.');
    return qr;
  }
  async function change(id,action,raw='',manual=false) {
    if(window.NexoraFulfillmentClient){
      if(!['scan','pack','pickup','dispatch','deliver'].includes(action))fail('إجراء غير متاح.');
      const client=NexoraFulfillmentClient,row=client.state.orders.find(o=>o.id===id);if(!row)fail('الطلب غير متاح. حدّث القائمة.');
      const route=action==='scan'?'scan':action==='pack'?'assemble':action==='deliver'?'deliver':'handoff';const payload={version:action==='deliver'&&raw?.version?raw.version:row.version,...(action==='scan'?{code:String(raw).trim()}:action==='deliver'?{receiver_name:raw.receiver_name,cash_received:raw.cash_received,confirmed:raw.confirmed}:action==='pack'?{}:{action})};
      try{const result=await client.request('/fulfillment/orders/'+encodeURIComponent(id)+'/'+route,'POST',payload,false);client.state.orders=result.orders;lastMessage=result.message;return result.orders.find(o=>o.id===id);}
      catch(error){if(error.status===419)await client.request('/auth/csrf').catch(()=>{});await refresh().catch(()=>{});throw error;}
    }

    function commit() {
      const officer=sessionStorage.getItem(session);
      if (!officer) fail('سجّل دخول الموظف أولاً.');
      const all=VendorOrders.read(), matches=all.filter(o=>o.id===id);
      if (matches.length!==1) fail('تعذّر تحديد الطلب الرئيسي.');
      const o=matches[0];
      if (problem(o)) fail('راجع بيانات هذا الطلب قبل متابعة الإجراء.');
      const at=new Date().toISOString(), f=o.fulfillment || {version:1,scans:[],events:[]};
      if (action==='scan') {
        const qr=parseScan(raw,o,manual);
        if (qr.parentId!==id) fail('الرمز يخصّ طلباً رئيسياً آخر.');
        const g=o.subOrders.find(g=>g.id===qr.subOrderId && g.storeId===qr.storeId);
        if (!g) fail('معرّف المتجر أو الطلب الفرعي غير مطابق.');
        if (f.scans.some(s=>s.id===g.id)) fail('سبق استلام هذا الطلب الفرعي.');
        if (g.status!==3 || o.status>=4) fail('هذا الفرع غير متاح للاستلام. تحقّق من جاهزية التاجر.');
        f.scans.push({id:g.id,store:g.storeId,at,officer});
      } else {
        let next;
        if (action==='pack' && o.status<4 && o.subOrders.every(g=>g.status===3) && f.scans.length===o.subOrders.length) next=4;
        if (action==='pickup' && o.status===4 && o.method==='pickup') next=5;
        if (action==='dispatch' && o.status===4 && o.method==='delivery') next=5;
        if (action==='deliver' && o.status===5) next=6;
        if (!next) fail('الإجراء غير متاح في المرحلة الحالية.');
        o.status=next;
        o.subOrders.forEach(g=>{g.status=next;});
        f.events.push({type:action,at,officer});
      }
      o.fulfillment=f;
      try { localStorage.setItem(key,JSON.stringify(all)); } catch { fail('تعذّر حفظ العملية. تحقق من مساحة التخزين ثم أعد المحاولة.'); }
      return o;
    }
    return navigator.locks?navigator.locks.request('nexora.phase4.checkout',commit):commit();
  }
  async function refresh(){if(!window.NexoraFulfillmentClient)return;const result=await NexoraFulfillmentClient.request('/fulfillment/orders');NexoraFulfillmentClient.state.orders=result.orders;}
  const read=()=>window.NexoraFulfillmentClient?NexoraFulfillmentClient.state.orders:VendorOrders.read();
  window.Fulfillment={isServer:!!window.NexoraFulfillmentClient,lastMessage:()=>lastMessage,refresh,read,session,key,labels,problem,state,change};
})();
