<meta name="csrf-token" content="{{ csrf_token() }}">
<script>
window.NexoraCustomer = {{ Illuminate\Support\Js::from([
    'user' => isset($customer) ? $customer->only(['id', 'name', 'email', 'phone', 'city', 'area', 'addresses']) : null,
    'two_factor_enabled' => isset($customer) && $customer->hasEnabledTwoFactorAuthentication(),
    'status' => session('status'),
]) }};
</script>
<script defer src="/customer/client.js"></script>
