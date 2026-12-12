<link rel="preload" href="/fonts/cairo/cairo-subset-0.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/fonts/cairo/cairo-subset-2.woff2" as="font" type="font/woff2" crossorigin>
<script>
window.NexoraLocale = {{ Illuminate\Support\Js::from([
    'locale' => app()->getLocale(),
    'strings' => app()->getLocale() === 'en' ? json_decode(file_get_contents(lang_path('en.json')), true) : new stdClass,
    'csrf' => csrf_token(),
]) }};
</script>
<script defer src="/localization.js"></script>
