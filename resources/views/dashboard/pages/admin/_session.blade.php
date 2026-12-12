<meta name="csrf-token" content="{{ csrf_token() }}">
<script>
window.NexoraAdminState = {{ Illuminate\Support\Js::from([
    'mode' => $adminMode,
    'authenticated' => $adminMode === 'dashboard',
    'user' => isset($manager) ? $manager->only(['id', 'name', 'email']) : null,
    'mall' => isset($mall) ? $mall->only(['id', 'slug', 'name', 'city']) : null,
    'abilities' => isset($manager) ? $manager->allowedAbilities() : [],
    'data' => $adminData ?? null,
    'status' => session('status'),
]) }};
</script>
<script defer src="/admin/client.js"></script>
