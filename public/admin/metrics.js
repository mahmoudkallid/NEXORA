(() => {
  'use strict';
  const M=window.MallAdminData,V=window.VendorData,L=window.VendorOrders;
  const states=['طلب جديد','قيد التجهيز','تم تجهيز المنتجات','جاهز للتجميع','تم التجميع','استلام أو توصيل','مكتمل','ملغي'];
  function snapshot(){
    if(window.NexoraAdminClient?.state.authenticated)return structuredClone(NexoraAdminClient.state.data);
    const d=M.load(),stores=M.directory(d),orders=L.read(),goods=[],offers=[],vendors={};
    for(const s of stores){
      const v=V.load(s.id);vendors[s.id]=v;
      goods.push(...V.inventory(s.id,v));
      for(const o of Object.values(v.offers)){
        const decision=M.review(s.id,o,d),timing=!o.enabled?'paused':Date.now()<o.start?'upcoming':Date.now()>=o.end?'ended':'active';
        offers.push({...o,storeId:s.id,decision,timing});
      }
    }
    return {d,stores,orders,goods,offers,vendors};
  }
  function matches(o,f){
    const day=M.localDay(Date.parse(o.createdAt));
    return (!f.q||[o.id,...o.subOrders.map(g=>g.id)].some(id=>id.toLowerCase().includes(f.q.toLowerCase())))&&
      (!f.store||o.subOrders.some(g=>g.storeId===f.store))&&(!f.status||o.status===Number(f.status))&&
      (!f.from||day>=f.from)&&(!f.to||day<=f.to);
  }
  function finance(s,f={}){
    if(window.NexoraAdminClient?.state.authenticated)return serverFinance(s,f);

    const byStore=new Map(),days=new Map(),orders=s.orders.filter(o=>!o.cancelled&&o.status!==7&&matches(o,f));
    const sum={gross:0,commission:0,pending:0,eligible:0,net:0};
    for(const o of orders)for(const g of o.subOrders){
      if(f.store&&g.storeId!==f.store)continue;
      const cents=Math.round(g.total*100),delivered=o.status===6||g.status===6,settled=!window.NexoraAdminClient?.state.authenticated&&delivered;
      const rate=window.NexoraAdminClient?.state.authenticated?0:M.effective(g.storeId,Date.parse(o.createdAt),s.vendors[g.storeId]?.rates||[],s.d);
      const fee=settled?Math.round(cents*rate/100):0;
      const part={gross:cents,commission:fee,pending:settled?0:cents,eligible:settled?cents:0,net:settled?cents-fee:0};
      const r=byStore.get(g.storeId)||{id:g.storeId,name:s.stores.find(st=>st.id===g.storeId)?.name||g.storeName,count:0,complete:0,gross:0,commission:0,pending:0,eligible:0,net:0};
      for(const k of Object.keys(sum)){sum[k]+=part[k];r[k]+=part[k];}
      r.count++;if(delivered)r.complete++;byStore.set(r.id,r);
      const day=M.localDay(Date.parse(o.createdAt));days.set(day,(days.get(day)||0)+cents);
    }
    return {sum,rows:[...byStore.values()].sort((a,b)=>b.gross-a.gross),days,orders};
  }
  function serverFinance(s,f){
    const sum={gross:0,commission:0,pending:0,eligible:0,net:0},rows=[],days=new Map(),parents=new Map();
    const cents=value=>Math.round(Number(value)*100);
    for(const wallet of Object.values(s.finance?.wallets||{})){
      if(f.store&&wallet.storeId!==f.store)continue;
      const row={id:wallet.storeId,name:wallet.name,count:0,complete:0,gross:0,commission:0,pending:0,eligible:0,net:0};
      for(const o of wallet.orders){const day=M.localDay(Date.parse(o.createdAt));if((f.from&&day<f.from)||(f.to&&day>f.to)||(f.status&&String(o.status)!==f.status)||(f.q&&![o.id,o.parentId].some(id=>id.toLowerCase().includes(f.q.toLowerCase()))))continue;
        const gross=cents(o.total),earning=o.earning;row.count++;if(o.status===6)row.complete++;
        row.gross+=gross;row.pending+=earning?0:gross;row.eligible+=earning?gross:0;row.commission+=earning?cents(earning.commission):0;row.net+=earning?cents(earning.net):0;
        days.set(day,(days.get(day)||0)+gross);if(!parents.has(o.parentId))parents.set(o.parentId,{id:o.parentId,status:o.parentStatus??o.status,createdAt:o.createdAt,subOrders:[]});parents.get(o.parentId).subOrders.push({id:o.id,storeId:wallet.storeId,status:o.status});
      }
      if(row.count){for(const key of Object.keys(sum))sum[key]+=row[key];rows.push(row);}
    }
    return {sum,rows:rows.sort((a,b)=>b.gross-a.gross),days,orders:[...parents.values()]};
  }
  function contractState(c,day=M.localDay(Date.now())){
    const h=c.history.at(-1);if(h.paused)return 'paused';if(h.end<day)return 'ended';if(h.start>day)return 'upcoming';
    return Date.parse(h.end)-Date.parse(day)<=30*864e5?'soon':'active';
  }
  function events(s){
    if(window.NexoraNotices)return NexoraNotices.state.items.map(n=>({title:n.title,info:n.message,page:n.destination.split('#')[1]||'events',unread:n.unread}));
    const list=[];
    for(const o of s.orders)if([0,3].includes(o.status))list.push({page:'orders',title:states[o.status],info:o.id});
    for(const st of s.stores)if(st.adminState==='pending')list.push({page:'stores',title:'انضمام متجر بانتظار الموافقة',info:st.name});
    for(const o of s.offers)if(['pending','open'].includes(o.decision)&&o.enabled&&o.timing!=='ended')list.push({page:'promotions',title:'عرض ينتظر المراجعة',info:s.goods.find(p=>p.id===o.productId)?.name||o.productId});
    for(const p of s.goods)if(p.state==='active'&&p.stock<=s.d.settings.low)list.push({page:'promotions',title:'مخزون منخفض',info:p.name+' · '+p.stock});
    for(const c of Object.values(s.d.contracts))if(['ended','soon'].includes(contractState(c)))list.push({page:'contracts',title:contractState(c)==='ended'?'انتهى العقد':'يقترب انتهاء العقد',info:c.id});
    return list;
  }
  function csvCell(x){const raw=String(x??'');return '"'+(/^\s*[=+@\-\t\r\n]/.test(raw)?"'":'')+raw.replaceAll('"','""')+'"';}
  window.AdminMetrics={snapshot,states,matches,finance,events,contractState,csvCell};
})();
