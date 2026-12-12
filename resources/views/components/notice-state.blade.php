@props(['portal'])
@php($noticeEndpoints = ['admin' => '/admin/dashboard/notices', 'vendor' => '/user/notices', 'customer' => '/customer/notices', 'fulfillment' => '/fulfillment/notices', 'owner' => '/owner/notices'])
<script>window.NexoraNoticeState={{ Illuminate\Support\Js::from(['portal' => $portal, 'endpoint' => $noticeEndpoints[$portal]]) }};</script>
<script defer src="/notices.js"></script>
