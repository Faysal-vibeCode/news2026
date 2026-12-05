# Performance & Global Delivery

Phase 21 repeated the matched mobile Apache/Chromium benchmark and verified five static gzip assets and bounded loopback concurrency. Current cold LCP medians ranged from 832 to 1,024 ms across the five benchmark routes. Production capacity and field metrics remain pending. [Phase 21 measurements](TESTING.md#browser-performance-and-recovery-evidence)

Phase 19 measures its accessibility changes on the existing Phase 18.1 mobile profile and Apache gzip path. Paint and interaction measurements reflect synthetic browser sessions. [Performance regression evidence](TESTING.md#phase-19-responsive-and-accessibility-verification)

## Phase 18.1 corrective validation

The matched benchmark compares the actual pre-Phase 18 and Phase 18 commits using isolated revision copies and the same MySQL corpus. SQL tracing runs separately from the uninstrumented workload. The browser report records blocking stylesheet timing, heading or image LCP and a separate interaction observation window. [Phase 18.1 measurements](TESTING.md#phase-181-targeted-performance-validation) · [LCP breakdown](https://web.dev/articles/optimize-lcp) · [Interaction to Next Paint](https://web.dev/articles/inp)

The repository adds negotiated gzip for CSS and JavaScript under `public/assets`. The decoded assets keep the same content and order. An authorized edge can serve its negotiated encoding for the same versioned asset. [Origin and CDN verification](DEPLOYMENT.md#phase-181-static-asset-compression)

## Phase 18 optimization scope and evidence

Phase 18 keeps the approved layout and uses a populated isolated MySQL newsroom. The baseline and retest use the same fixture records, routes, browser versions, cache scenarios and local network profiles. Browser navigation metrics, bounded interaction observations and production field performance are distinct. [Acceptance and measurements](TESTING.md#phase-18-performance-optimization)

Homepage sections keep their existing ordering and limits and share one Eloquent eager-loading pass. A request uses one active-locale snapshot across rendering and discovery. Shared branding media is fetched in one projection, and the search query reuses its verified translation join for both eligibility and relevance. Actual MySQL plans show the existing publication and locale keys. No production-scale archive search or index benefit is assumed. [Backend and benchmark evidence](TESTING.md#phase-18-performance-optimization)

Public CSS and JavaScript use minified generated output and content-query fingerprints. Versioned URLs retain the existing filenames for deployment compatibility. The vendor files and system font stack stay in place. Image resource hints match the responsive layout, keep lead photos eager and preserve native lazy loading for secondary cards. [Frontend rendering contract](FRONTEND.md)

The production goals are LCP within 2.5 seconds, INP within 200 ms and CLS at most 0.1 at the 75th percentile of available field data. TTFB is diagnostic. The Chrome lab long-task measure is limited to the observation window, and Event Timing samples describe tested interactions. [Web Vitals](https://web.dev/articles/vitals) · [LCP](https://web.dev/articles/optimize-lcp) · [INP](https://web.dev/articles/optimize-inp) · [CLS](https://web.dev/articles/optimize-cls) · [Lighthouse blocking-time definition](https://developer.chrome.com/docs/lighthouse/performance/lighthouse-total-blocking-time)

For authorized production monitoring, compare p50 and p95 request latency by route family and inspect errors, worker/process memory, queue age and scheduler overlap. Sample slow queries privately with approved MySQL tools. Treat an origin response as CDN evidence only when it includes the actual cache status on the approved URL. Field sampling, production profiling and third-party measurement require separate approval. [Deployment checklist](DEPLOYMENT.md#phase-18-production-performance-readiness)

Phase 17.1 kept the existing image pipeline and layouts. The audit exercised mobile readability and the 1,200 × 675 image gate locally. Live CDN delivery, physical devices and field Core Web Vitals remain Phase 18 or production verification work. [Browser and image evidence](TESTING.md#phase-171-news-discover-and-international-seo-audit)

Phase 16 uses the existing MySQL, Blade and asset pipeline. The browser report compares matched cold-navigation samples. Production latency and field INP remain pending Phase 18 verification. [Measured evidence](TESTING.md#phase-16-advanced-search-and-editorial-quality)

## Phase 14.1 AdSense lab comparison

The existing Direct Banner benchmark remains the comparison baseline. The isolated Google loader verifies one script load per document, duplicate initialization protection and blocked-resource resilience with local fixtures. Ads OFF and denied consent exclude provider initialization. Production CDN behavior, field INP and live provider performance require separate validation. [Phase 14.1 test evidence](TESTING.md#phase-141-adsense-and-reporting-execution-report)

## Phase 14 advertising measurements

Eligible placements reserve responsive space and lazy-load managed creatives. Ads-off and consent-declined responses avoid ad assets. A failed creative loses its click target while keeping the surrounding layout stable. Local Chromium samples compare master-off, consented direct, declined and inert Google fixtures on homepage, category and article. Use [the recorded sample results](TESTING.md#phase-14-advertising-execution-report) for local regression and [Web Vitals guidance](https://web.dev/articles/vitals) for separate field acceptance.

## Phase 13.1 social integration (2026-12-05)

Facebook discovery fetches at most five pages of 25 records. Worker media preparation yields to the scheduler between stages and retains the provider identifier to avoid repeated uploads. Each preparation step counts toward daily limits. Public article rendering uses the existing CMS path, independently of provider processing.

## Phase 13 social distribution (2026-12-05)

Social HTTP is performed by dedicated queue workers. Publication commits first, with a small post-commit enqueue and scheduled recovery for missed dispatch. Due and interrupted deliveries have indexed status/time lookups, bounded scheduler batches, per-destination single-flight and owner-configured daily and concurrent caps. Browser/worker fixtures do not establish production throughput or remote latency.

## Phase 10 implementation status (2026-12-04)

One bounded text request generates copy/headline/summary/metadata; no redundant secondary-model calls or image calls. No automatic retries/fallback. Input is bounded to 32KB at the controller, eight excerpts up to 3000 characters, output limits 256–8000, response body 256KiB and timeout 5–90s/connect 5s. Models first-page discovery is bounded to 200 IDs. Provider request count, estimated input/output token reservations and concurrent queue state are enforced under a row lock. Reservations include mandatory prompt/schema overhead but cannot cap unreported reasoning/provider charges; real billing must also be constrained at the provider. Measured local deterministic timings are not live vendor latency or world performance.

Acceptance: PARTIALLY COMPLETE pending authorized live provider/model tests and deferred image/R2 prerequisites. Current A–Q report: TESTING.md. Earlier sections are historical.

<!-- phase10-end -->

## Phase 09 implementation status (2026-12-04)

Managed public pages build URLs/srcsets from database manifests; an automated test prohibits storage API reads during presentation. Images retain intrinsic dimensions, contextual sizes and lazy secondary loading; hero images are eager/high priority. Native GD generates unique widths up to 160/320/640/960/1280 with no upscaling or cropping. JPEG quality 85, WebP 82, AVIF 60; modern outputs are retained only when smaller than the same-size compatible fallback. PNG retains alpha. Replacement creates immutable URLs with public max-age=31536000, immutable; private streams use no-store.

Actual synthetic-input bytes, dimensions, processing time and PHP peak allocation are recorded in storage/app/phase09/optimization.json and the TESTING report. Local Chromium navigation/image metrics are lab observations only. GD/native allocations can differ from PHP-reported memory; no worldwide CDN/LCP guarantee is inferred. Upload verification downloads each new object, so cost includes write, metadata and verification reads; public rendering does not repeat those API calls. Old versions/private derivatives remain retained pending D09, with an explicit storage-cost tradeoff. Connection probes are opt-in, tiny and scoped; no billing service or image transformation product was activated.

Current acceptance: PARTIALLY COMPLETE until actual owner-approved R2/private-public/CDN verification. Evidence and pending matrix: TESTING.md, Phase 09 A–Q report. Earlier phase records below are historical.

## Phase 08 CMS cost and cache consistency (2026-12-04)
CMS lists paginate (articles/categories 15, pages 20, revision history 10); searches bind parameters, escape LIKE wildcards and allowlist sorting. Article lists eager-load translations/category/author/current revision, including private working-title search. No polling, external editor, production Node process or dependency was added. Public article/category/page lists continue to read current database state without full-page caching, so staged content is isolated and withdrawal/archive is immediately excluded. Page publication invalidates locale-scoped public configuration after commit; Phase 07 settings cache behavior remains tested. Phase 18 must invalidate article/home/category/search/page fragments per locale when adding such caches, including correction and withdrawal; previews/admin must remain private. No new Lighthouse score, field Core Web Vitals, global latency or production performance claim is made.

Target near-instant perceived navigation, not physically impossible 0ms full load. Numbers below are proposed targets, never claimed measured results. Real-world network, host, ads and content affect outcomes.

| Metric | Proposed target / method |
|---|---|
| LCP | <= 2.5s at 75th percentile field data |
| INP | <= 200ms at 75th percentile field data |
| CLS | <= 0.1 at 75th percentile field data |
| Cached TTFB | aim <= 200ms in a defined test location/network; not global SLA |
| Lighthouse | aim performance >=95, SEO 100 under recorded conditions; lab target only |

## Optimization plan
- Blade SSR, cache appropriate public view/data fragments; avoid N+1, paginate, index and measure queries. Use config/route/view caching in compatible production environment.
- Cloudflare CDN for eligible public responses and versioned static files; R2 custom domain for approved public media. Do not cache drafts, sessions, admin, personalized/consent-specific content. Explicit cache keys include locale and relevant variant; invalidate on publish, update, policy/page/nav changes and unpublish. Verify stale content and cache purge behavior.
- Compress and resize images; use WebP/AVIF when supported, srcset/sizes, width/height; prioritize only LCP asset, lazy load below fold. Use optimized thumbnails, no large originals in card grids. Keep private media private.
- Minify CSS/jQuery, avoid duplicate libraries, defer noncritical JS, minimize critical render-blocking assets and third-party code; use font-display and only necessary fonts. Brotli/Gzip, HTTP/2 or HTTP/3 where host/CDN supports. Selective prefetch only if measured beneficial.
- Keep ads nonblocking and stable; background AI/social jobs must not hold open public requests. Bound job concurrency to hosting resources.

## Measurement and debugging
Record cold/warm cache, device, viewport, network, geography, URL, revision, ad state, run count (at least 3 lab runs per representative template where available), median and range. Test home, category, article, search, legal page and admin editing. Capture waterfall, long tasks, LCP element, CLS sources, query counts, response codes, cache headers. Use field data only when sufficient actual traffic exists; lab tests cannot prove field INP. Identify root bottleneck, fix and rerun comparable measurements. Report failures and trade-offs honestly. Reference: https://developers.google.com/search/docs/appearance/core-web-vitals

## Phase 03 caching & query-bound controls (2026-12-04)
- `SiteConfigurationService` caches public non-sensitive configuration (`site_config:{locale}:public`), active locales, and enabled navigation per locale with immediate invalidation on write (`upsertSetting` / `forgetPublicCache`).
- `PublicContentResolverService` bounds list pagination between `1` and `50` items (`min(max(..., 1), 50)`) and applies explicit `with(...)` eager loading (`category`, `media`, translations) to prevent N+1 queries on published listings.
- Full-page response caching, asset/image pipelines, and baseline multi-run Core Web Vitals lab benchmarks are scheduled for Phases 05–18.

## Phase 06 local lab baseline (2026-12-04)
Environment: Windows, PHP 8.5.13, `php artisan serve` at `http://127.0.0.1:8000`, MySQL 8.4.9 on `127.0.0.1:3307`, Edge 158, cache store `file` on the dev server and `array` under PHPUnit. One populated homepage navigation at 1440 before the final CSS cap: TTFB 82ms, DOMContentLoaded 108ms, load 109ms, encoded body 22461 bytes, 7 resources, layout-shift score 0. Kernel query log for that populated `/`: 38 queries, 34.27ms, batched eager loads per section. Empty `/` after fixture cleanup: HTTP 200, 3907 bytes. Earlier empty kernel log: 12 queries, 8.02ms. Lighthouse is not installed. These numbers are one local lab sample, not a 75th-percentile field result and not a Lighthouse score. Phase 18 remains the performance phase. The public settings cache key `site_config:{locale}:public` still invalidates on public setting writes. Full-page HTML caching is not enabled.

## Phase 07 admin cost (2026-12-04)
No new Composer package and no permanent Node server. Admin JavaScript only disables the submit button on `form[data-single-submit]` after the first submit. Navigation lists paginate 15 rows with allowlisted search, group, status, and sort. Dashboard recent articles are limited to eight and eager-load translations. Settings reads do not load every configuration group onto the public page beyond the existing public cache. `AdminDashboardTest` checks that a warmed public page shows a new hero heading after save without `cache:clear`. Lighthouse was not run. The Phase 06 timings above were not remeasured.
