<meta name="csrf-token" content="{{ csrf_token() }}">
<script>
window.NexoraOwnerState = {{ Illuminate\Support\Js::from([
    'mode' => $ownerMode,
    'authenticated' => $ownerMode === 'dashboard',
    'user' => isset($owner) ? $owner->only(['id', 'name', 'email']) : null,
    'status' => session('status'),
    'malls' => $ownerMalls ?? [],
    'snapshot' => $ownerSnapshot ?? null,
    'abilities' => isset($owner) ? collect(['platform.view', 'platform.configure', 'platform.report', 'customer.manage', 'mall.view', 'mall.create', 'mall.update', 'admin.manage'])->filter(fn ($ability) => Illuminate\Support\Facades\Gate::allows($ability))->values() : [],
]) }};
</script>
<script defer src="/owner/client.js"></script>
