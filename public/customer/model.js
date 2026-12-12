'use strict';
const Catalog = window.NexoraCatalog, Cart = window.NexoraState;
const namespace = Catalog.isDemo===false?'nexora.catalog.customer.':'nexora.phase4.';
function saved(name, fallback, storage = localStorage) {
  let raw;try{raw=storage.getItem(namespace + name);}catch{return fallback;}
  if (!raw) return fallback;
  try { return JSON.parse(raw) ?? fallback; } catch { return fallback; }
}
function save(name, value, storage = localStorage) {
  try{storage.setItem(namespace + name, JSON.stringify(value));}catch{if(Catalog.isDemo!==false)throw Error('تعذّر حفظ البيانات المحلية.');}
}
function list(name) {
  const data = saved(name, []);
  return Array.isArray(data) ? data.filter(x => x && typeof x.id === 'string') : [];
}
// Laravel's rendered session supplies identity; local demo sessions are ignored.
const profile = () => {
  const user = window.NexoraCustomerClient?.state.user;
  return user ? {...user, id: 'user:' + user.id, addresses: user.addresses || []} : null;
};
const owner = () => profile()?.id || 'guest';
function requireActiveAccount() {
  if (!profile()) {
    const error = new Error('سجّل دخولك إلى حسابك أولًا.');
    error.name = 'AccountRestriction';
    throw error;
  }
}
const uid = () => crypto.randomUUID?.() || Array.from(crypto.getRandomValues(new Uint32Array(4)), n => n.toString(16)).join('-');
function snapshot() {
  const stores = new Map();
  for (const row of Cart.cart()) {
    const p = Catalog.getProduct(row.productId), color = p.colors.find(c => c.id === row.color);
    const store=Catalog.getStore(p.storeId);
    if (!stores.has(p.storeId)) stores.set(p.storeId, {storeId:p.storeId, storeName:store.name, mallId:store.mallId, mallName:store.mallName, items:[], total:0, discount:0});
    const group = stores.get(p.storeId);
    group.items.push({...row, name:p.name, image:color?.image || p.image, colorName:color?.name, price:p.price, max:Cart.available(p,row.color,row.size)});
    group.total = Math.round((group.total + (Cart.isServer?Number(row.lineTotal):row.quantity*p.price))*100)/100;
    group.discount += row.quantity * Math.max(0,(p.oldPrice || p.price) - p.price);
  }
  return [...stores.values()];
}
function totals(groups, method) {
  const itemsTotal = groups.reduce((n,s) => n+s.total,0);
  const discount = groups.reduce((n,s) => n+s.discount,0);
  const mall=window.NexoraPublicState?.malls?.find(m=>String(m.id)===String(groups[0]?.mallId));
  const delivery = method === 'delivery' ? (Cart.isServer?Number(mall?.deliveryFee??1):3) : 0;
  return {itemsTotal, discount, delivery, total:itemsTotal+delivery};
}
function historyForCustomer() {
  if(Catalog.isDemo===false)return window.NexoraOrders?.orders||[];
  return list('orders').filter(o => o.owner === owner() && Array.isArray(o.subOrders) &&
    o.subOrders.every(g => g && Array.isArray(g.items) && g.items.every(i=>i && typeof i.name==='string')) && Number.isFinite(o.total));
}
const methodName = method => method === 'delivery' ? 'توصيل محلي' : 'استلام من المول';
const stages = method => ['تم إنشاء الطلب','بانتظار تجهيز المتاجر','تم تجهيز المنتجات','جاهز للتجميع','تم تجميع الطلب', method==='delivery'?'خرج للتوصيل':'جاهز للاستلام','تم التسليم','ملغي'];
async function placeOrder(draft, reviewed) {
  if(Catalog.isDemo===false){requireActiveAccount();return window.NexoraOrderClient.place(draft,reviewed);}
  function commit() {
    requireActiveAccount();
    const rawOrders=localStorage.getItem(namespace+'orders');
    const previous=rawOrders===null?[]:JSON.parse(rawOrders);
    if(!Array.isArray(previous)||previous.some(o=>!o||typeof o.id!=='string'||(o.version!==undefined&&o.version!==1)))throw Error('تعذّر تحديث سجل الطلبات المحفوظ.');
    const prior = historyForCustomer().find(o=>o.token===draft.token);
    if (prior) return prior;
    const persisted = Cart.storedCart();
    if (!persisted.length || JSON.stringify(persisted)!==JSON.stringify(Cart.cart()) || reviewed!==JSON.stringify(snapshot()))
      throw Error('تغيّرت محتويات السلة. ارجع إلى السلة وراجع المنتجات مجدداً.');
    const groups = snapshot(), id = 'NX-' + uid().slice(0,13).toUpperCase();
    const order = {id, version:1, token:draft.token, owner:owner(), createdAt:new Date().toISOString(), status:0,
      customer:{name:draft.name,phone:draft.phone,city:draft.city,area:draft.area,address:draft.method==='delivery'?draft.address:'',notes:draft.notes},
      method:draft.method, ...totals(groups,draft.method),
      subOrders:groups.map((group,i)=>({...group,id:id+'-'+(i+1),parentId:id,status:0}))};
    save('orders',[order,...previous]);
    Cart.clear();
    return order;
  }
  return navigator.locks ? navigator.locks.request(namespace+'checkout',commit) : commit();
}
