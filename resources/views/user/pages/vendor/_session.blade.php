<meta name="csrf-token" content="{{ csrf_token() }}">
<script>
window.NexoraVendorState = {{ Illuminate\Support\Js::from([
    'mode' => $vendorMode,
    'authenticated' => $vendorMode === 'dashboard',
    'user' => isset($vendor) ? $vendor->only(['id', 'name', 'email']) : null,
    'abilities' => isset($vendor) ? $vendor->allowedAbilities() : [],
    'store' => $vendorStore ?? null,
    'products' => $vendorProducts ?? [],
    'orders' => $vendorOrders ?? [],
    'offers' => $vendorOffers ?? new \stdClass,
    'wallet' => $vendorWallet ?? null,
    'status' => session('status'),
]) }};
</script>
<script defer src="/vendor/client.js"></script>
