(() => {
  'use strict';
  const D=PlatformOwner;
  const date=d=>{const t=new Date(d);return [t.getFullYear(),String(t.getMonth()+1).padStart(2,'0'),String(t.getDate()).padStart(2,'0')].join('-');};
  function period(n){const t=new Date(),from=new Date(t);from.setDate(t.getDate()-n+1);return {from:date(from),to:date(t)};}
  function report(s,range){
    const first=new Date(range.from+'T12:00:00'),last=new Date(range.to+'T12:00:00');
    if(!Number.isFinite(+first)||!Number.isFinite(+last)||first>last||last-first>366*86400000)throw Error('اختر فترة صحيحة لا تتجاوز سنة.');
    const bins=new Map();
    for(let t=new Date(first);t<=last;t.setDate(t.getDate()+1))bins.set(date(t),{day:date(t),orders:0,sales:0,malls:0,customers:0});
    const comparisons=new Map(s.malls.map(m=>[m.id,{id:m.id,name:m.name,state:m.state,stores:s.stores.filter(st=>D.storeMall(st)===m.id).length,orders:0,sales:0,done:0}]));
    const orders=s.orders.filter(o=>o.status!==7&&!o.cancelled&&bins.has(date(o.createdAt)));
    for(const o of orders){
      const b=bins.get(date(o.createdAt)),id=D.mallOf(o),value=Math.round(o.total*100);
      if(!comparisons.has(id))comparisons.set(id,{id,name:id,state:'unknown',stores:0,orders:0,sales:0,done:0});
      const m=comparisons.get(id);m.orders++;m.sales+=value;m.done+=Number(o.status===6);b.orders++;b.sales+=value;
    }
    for(const [records,field] of [[s.customers,'customers'],[s.malls,'malls']])for(const r of records){
      if(D.validDate(r.createdAt)){const b=bins.get(date(r.createdAt));if(b)b[field]++;}
    }
    return {bins:[...bins.values()],malls:[...comparisons.values()].sort((a,b)=>b.orders-a.orders||b.sales-a.sales||a.name.localeCompare(b.name,'ar')),orders};
  }
  function csv(result,range){
    const cell=v=>{const t=String(v);return '"'+(/^[\s]*[=+@-]/.test(t)?"'":'') .concat(t.replaceAll('"','""'))+'"';};
    const rows=[['من','إلى','المول','الحالة','متاجر مسجلة حالياً','طلبات الفترة','مكتملة','إجمالي قيمة الطلبات USD'],...result.malls.map(m=>[range.from,range.to,m.name,({active:'نشط',paused:'موقوف',archived:'محذوف'})[m.state]||'غير مسجل',m.stores,m.orders,m.done,(m.sales/100).toFixed(2)])];
    return '\uFEFF'+rows.map((r,index)=>r.map((value,column)=>cell(index===0||column===3?(window.NexoraTranslation?.text(String(value))??value):value)).join(',')).join('\r\n');
  }
  window.OwnerAnalytics={report,csv,period,date};
})();
