# Local loading performance — 2026-12-01

Work was applied to the final checkout `Nexora/Nexora`, served at `http://127.0.0.1:8000`. Runtime remains local XAMPP MySQL (`nexora`). No user records, credentials, PHP global configuration or `.env` were changed.

## Confirmed causes and fixes

- Home GSAP/MorphSVG and mall VanillaTilt were fetched from external CDNs. Mall offer CSS imported an unused Google Poppins font. These active pages now use pinned local animation distributions and local Cairo; shared Arabic and Latin Cairo subsets are preloaded. Third-party notices and source hashes are in `public/vendor/animations`. Offline browser checks confirmed both pages work without external network access.
- Category photos used `no-store`, forcing complete downloads on every refresh. The existing private route now validates current visibility/existence before private ETag revalidation. Hidden/deleted categories still return 404, even with a matching ETag; replacement invalidates the old ETag. Public assets receive conditional cache headers through the development router. Edited CSS/JS are revalidated rather than held for a day; fonts/static art/pinned libraries use a one-day cache. Private media still goes through Laravel.
- The existing Venom shopping effect synchronously waited for WebGL shaders and rendered while offscreen. Shader linking now waits asynchronously using KHR parallel compilation where supported; the existing usable button is painted before GPU initialization. Rendering pauses when the button is outside the viewport or the document is hidden. Shader bodies, effect parameters and navigation are preserved.
- A follow-up CPU profile found a separate 2.18-second GPU-to-CPU readback in the tiny icon mask's `getImageData`. The mask now requests a CPU-backed 2D context (`willReadFrequently`) with the same dimensions, alpha threshold and distance-field algorithm. The following profile no longer showed that expensive readback. Native hover still raised the animated button at both widths.
- The active PHP 8.4.27 development server had no OPcache. An isolated comparison with the same executable and its matching OPcache DLL reduced four page requests from 218–264ms to 77–113ms, and eleven category image requests from 2071ms to 602ms. The verified project listener on port 8000 was restarted with those per-process settings. Code timestamps are checked on every request; development edits remain visible.

## Browser measurements

Native Chrome, 1365px, localhost. Cold clears browser cache; warm retains it. Each case waits 2.5 seconds, scrolls to the categories, then observes another 9.5 seconds. Measurements are individual runs, not guarantees. Load events do not include every lazy image; all 11 home images and all 22 mall category image elements were separately verified loaded by the end of observation. The table was captured after the server/asset changes; the additional icon-readback fix was verified subsequently by CPU profile and native interaction checks.

| Page / browser cache | TTFB ms before → after | DOM ready ms before → after | Load event ms before → after | Transferred bytes before → after |
| --- | ---: | ---: | ---: | ---: |
| home / cold | 337 → 184 | 11016 → 1091 | 11018 → 1092 | 6,066,650 → 6,120,678 |
| home / warm | 280 → 86 | 1018 → 317 | 5133 → 1409 | 5,150,823 → 170,569 |
| mall / cold | 268 → 104 | 840 → 224 | 3345 → 817 | 3,142,893 → 3,878,963 |
| mall / warm | 245 → 89 | 512 → 163 | 4632 → 1406 | 1,673,413 → 62,885 |

Both measured pages made zero external network requests after the changes. Cold image payload size was not reduced by this work: the improvement is scheduling, avoiding external waits, private revalidation, public caching and faster PHP execution. Warm home transfer fell from 5.15MB to 0.17MB; warm mall from 1.67MB to 0.063MB.

GPU context creation still has a hardware/driver-dependent startup cost; retaining the full WebGL effect does not guarantee zero long tasks. The asynchronous path avoids the original synchronous shader wait, and the CPU mask fix removes the separately measured readback stall. There is no claim of a thousand-user load test or timing coverage of every authenticated write. The existing bounded catalog results and lazy loading remain in place.

## Validation

- 34 focused Laravel tests, 238 assertions passed: CategoryPhotoCacheTest, PublicCatalogTest, StoreCardImagesTest, TranslationTest. Isolated test data only; the user-facing database remains MySQL.
- PHP syntax checks on changed controller/router/Blade files and JS syntax checks passed.
- Native Chrome at 1365px and 390px: local Cairo loaded, category images decoded, no horizontal overflow or JavaScript exceptions. Local GSAP/MorphSVG and mall VanillaTilt loaded. Final home checks confirmed actual WebGL readiness and hover lift about 0.98 at both widths, with internet requests blocked.
- Actual HTTP checks: local font, pinned GSAP, styles.css and a published category photo returned 200 initially and 304 with zero body for matching ETags. The category route remains `no-cache, private`.
- `tools/serve-fast.ps1` was started on a temporary port, returned HTTP 200 without PHP startup/load errors, then its temporary process tree was stopped. The normal listener on 8000 remained running.
- Source geometry comparison cannot be completed on this laptop: `docs/foundation/frontend-baseline.json` references the old `C:/Users/MAHMOUD/...` source folder. Native current-page checks are not a claim of source pixel parity.

## Future local startup

Keep MySQL running in XAMPP. From this final project folder, when no server is already listening on 8000:

```powershell
powershell -ExecutionPolicy Bypass -File .	ools\serve-fast.ps1
```

The helper discovers PHP from PATH and loads its own matching OPcache DLL when available. It changes only that PHP process and uses the existing Laravel router. `php artisan serve` still works, but does not automatically enable CLI OPcache. The current server is already running on 8000 with the faster settings.

Before-change source backups are under `.cache/performance/original`. Browser profiles, traces and raw audit logs in `.cache/performance` are diagnostic scratch, not runtime dependencies. Do not remove private translation model/runtime files or alter business data to reproduce a performance measurement.


## Follow-up image and animation optimization (2026-12-01)

Mahmoud requested a further improvement after confirming the first round felt much faster. The home hero, shared mall atrium art and weather cloud graphic now have prebuilt WebP derivatives. The original art is retained unchanged, verified by SHA-256. Browser srcset/sizes chooses suitable image sizes; the atrium keeps the original JPEG as the largest high-density candidate. Quality is 94 for photographic derivatives, and the resized transparent cloud uses lossless WebP. This preserves subject, crop, layout and styling, not pixel-identical lossy photo encoding.

The three original files total 2,963,595 bytes. The desktop candidates selected at 1365px total 712,300 bytes (76% smaller); the smallest mobile candidates total 301,650 bytes. Actual selection depends on device density and existing browser cache. In the complete cold home run, observed transfer fell from the first round's 6,120,678 bytes to 3,870,372 bytes (about 37%); this is a byte reduction, not a promise of 37% less wall-clock time. All eleven category images were loaded. Remaining private uploads are served through their existing protected routes without rewriting user records or files.

The lightning heading previously updated and drew continuously while below the viewport. Its animation now pauses outside an IntersectionObserver margin or in a hidden document, then resumes the same state on return. The small offscreen bitmap uses a CPU-backed read context to avoid GPU readback waits. Drawing parameters and visible effect styling remain unchanged. Native samples at 1365px and 390px confirmed drawing while visible, zero draws in the settled offscreen observation, and resumed drawing on return.

Native comparison temporarily switched only the relevant image URLs between original and optimized inside the same fully loaded test page, holding content/font/state constant. Four page/viewport cases (home/mall, 1365/390) showed no geometry differences beyond 0.5px, no horizontal overflow or JavaScript exceptions. Hero and weather screenshots were also inspected. The IDE Problems tool is unavailable in this environment; JS syntax checks and actual browser checks were used. This is not a comparison to the missing old-laptop frontend folder or whole-site pixel parity.

The initial fixed-time audit encountered variable server load and did not finish all requests; those numbers were excluded. The follow-up waited for requests/category images to finish. The cold home load event was 623ms in that run, but warm home was slower during GPU startup. No uniform timing improvement or removal of all graphics startup cost is claimed. The reliable gains are lower image transfer/decode size and removal of offscreen heading work. Raw summaries, geometry and animation observations are recorded in round2-verification.json.

Derivatives are runtime assets under public/assets/optimized, generated by `node tools/optimize-public-assets.mjs` using the already installed Sharp build dependency. PHP does not start Node or convert images during page requests. The manifest records source/output dimensions, byte sizes and hashes. Do not delete these derivatives as diagnostic cache. Prior source backups for this round are under .cache/performance/round2-original. No server restart or new terminal command is needed to use these updates.


## Scratch cleanup (2026-12-10)

At Mahmoud's request, disposable .cache files, old test browser fixtures, local debug scripts, intermediate screenshots and source-edit backups were deleted. Older references above to .cache backups describe historical measurements; those backups are no longer present. Durable performance results remain under docs/performance, and supported reusable checks/build tools remain under tools. Production code, original and optimized images, private user media, translation models and dependencies were verified unchanged. Generated scratch may be recreated by a later test run. See docs/maintenance/generated-files-cleanup-2026-12-10.json.
