/* SQL checkout uses a server quote and one idempotency token per checkout draft. */
(() => {
 'use strict';
 const client=window.NexoraCustomerClient;
 async function write(url,data){
  try{return await client.request(url,'POST',data,false);}
  catch(error){
   if(error.status===419)await client.request('/auth/csrf').catch(()=>{});
   await window.NexoraState.refresh();
   throw error;
  }
 }
 async function recover(token){
  try{return (await client.request('/customer/purchases/by-token/'+encodeURIComponent(token))).order;}
  catch(error){if(error.status===404)return null;throw error;}
 }
 async function quote(mall,method){
  const cart=window.NexoraState;
  await cart.ready;
  return (await write('/customer/checkout/quote',{...cart.checkpoint(),mall_id:Number(mall),method})).quote;
 }
 async function place(draft,review){
  const existing=await recover(draft.token);
  if(existing)return existing;
  if(!review?.token)throw Error('راجع الطلب قبل التأكيد.');
  const fields=Object.fromEntries(['name','phone','city','area','address','notes','method','token'].map(k=>[k,draft[k]]));
  const result=await write('/customer/purchases',{...fields,quote:review.token});
  // Only the selected mall was removed by the server; preserve the remaining cart.
  await window.NexoraState.refresh();
  return result.order;
 }
 window.NexoraOrderClient={quote,place,recover};
})();
