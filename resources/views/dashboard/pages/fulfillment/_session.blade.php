<meta name="csrf-token" content="{{ csrf_token() }}">
@php
 $fulfillmentState=['mode'=>$fulfillmentMode??'login','authenticated'=>($fulfillmentMode??'')==='dashboard','user'=>isset($officer)?['id'=>$officer->id,'name'=>$officer->name,'email'=>$officer->email]:null,'mall'=>isset($officer)?['id'=>(string)$officer->mall_id,'name'=>$officer->mall->name]:null,'abilities'=>isset($officer)?$officer->allowedAbilities():[],'orders'=>$fulfillmentOrders??[],'status'=>session('status')];
@endphp
<script id="nexora-fulfillment-data" type="application/json">@json($fulfillmentState)</script>
<script>window.NexoraFulfillmentState=JSON.parse(document.getElementById('nexora-fulfillment-data').textContent);</script>
<script defer src="/fulfillment/client.js"></script>
