# cPanel Production Deployment Runbook

The earlier Phase 22.2 packaging rehearsal verified revision `da104350741bb8fdd16db5a4484e4044998fcbaf` and ZIP `news2026-da104350741b.zip`. Keep its SHA-256 sidecar with that archived build. The later editor verification is source-only. Build its release after the owner finalizes the function-removal decision, then verify the new artifact against its own committed revision and hash. During authorized staging verification, check the packaged `__Host-newsroom_session` response attributes and exercise the footer and private policy flows with synthetic content. Phase 22.1 host access and approvals remain required. [Corrected release and local evidence](TESTING.md#phase-222-completeness-audit-and-footer-corrections)

## Phase 22.1 read-only host preflight and staging acceptance

Record the owner-approved cPanel account, control-panel URL or SSH endpoint, and private staging hostname. Use the approved cPanel session or key-based SSH with the host identity verified. Keep credentials and raw account diagnostics in the approved private channel. Read-only preflight permits inspection of existing settings, limits, logs and database metadata. Obtain separate approval for upload, extraction, configuration, DNS, TLS, database writes, worker or cron changes and provider operations. [cPanel Terminal](https://docs.cpanel.net/cpanel/advanced/terminal-in-cpanel/)

| Surface | Read-only evidence and acceptance criteria |
|---|---|
| PHP and Composer | Record the domain PHP version and handler from cPanel and compare them with the resolved CLI binary, PHP version, loaded configuration and module list. Use existing authorized web diagnostics or provider evidence for effective web-SAPI settings. Capture memory, request, upload and process limits, worker timeout support and OPcache. Compare the release lock and extensions using verified patched Composer. Use `check-platform-reqs --lock --no-dev` when the lock is already available to the host account and repeat the installed-platform check after the authorized private extraction. [MultiPHP Manager](https://docs.cpanel.net/cpanel/software/multiphp-manager-for-cpanel/) · [Composer platform checks](https://getcomposer.org/doc/03-cli.md#check-platform-reqs) |
| Account capacity and Apache | Inspect account quota, free space and inodes for simultaneous releases, cache, logs and recovery. Record the configured document root, Apache rewrite and override support, and account process limits. Shortfalls and unknown mandatory capabilities block cutover. [cPanel Disk Usage](https://docs.cpanel.net/cpanel/files/disk-usage/) |
| Database | If an approved target/schema already exists, capture engine/vendor and server version, default charset/collation, schema identity and the actual grants for authorized principals. Compare the real server with the MySQL 8.4.9 baseline. MariaDB or another engine/version requires explicit compatibility evidence from a disposable replica before changes. |
| TLS, origin and storage | Inspect the approved hostname, certificate chain and expiry, canonical routing, Cloudflare origin TLS and origin access controls, scoped proxy trust, cache bypass for private responses, versioned assets, gzip and supported Brotli. Confirm outbound DNS and HTTPS capability within the allowed checks. R2 settings can be inspected where approved. Object access, checksum validation, denial testing and targeted invalidation require separately authorized provider scope. |
| Cron, queue and recovery | Read existing cron entries, cadence and logs, worker supervisor limits, shared cache locks, queue age and failed-job monitoring. Verify backup metadata and key custody available to this account. Record owner decisions for RPO, RTO, retention and off-host storage. Obtain approval before starting job runs, restoring target data or rehearsing rollback. |

Before an authorized cutover, enable a private access gate for the entire staging origin, including direct-origin paths and assets. Because the packaged template uses `APP_ENV=production`, apply staging-specific `X-Robots-Tag: noindex, nofollow` at the staging vhost or authorized edge and check the delivered header. Verify unauthenticated denial and an approved authenticated session. Keep indexing submissions and provider activation disabled. [cPanel Directory Privacy](https://docs.cpanel.net/cpanel/files/directory-privacy/) · [Staging indexing controls](https://developers.google.com/search/docs/crawling-indexing/control-what-you-share)

After the separately approved migration, compare applied migrations, tables, columns, indexes, foreign keys and orphan checks with the baseline and reconcile approved reference and existing records. Run the restricted browser acceptance on synthetic staging content. Cover English and Bengali navigation, home, news, blog and category pages, search and pagination, admin authentication and RBAC, draft through publication, private media and previews, writes and modal behavior, responsive layout, canonical metadata, XML sitemaps and RSS, consent with ads off, error/cache controls and HTTPS. Run the applicable full regression on separate disposable test data. Measure the target with bounded smoke checks under the approved scope.

Record the rollback target before cutover. Where a compatible previous release exists, exercise it against a disposable staging copy with the approved schema and verify encrypted data and media relationships. For first deployment, record how to restore the prior hosting configuration and preserve any preexisting data. A same-revision switch establishes restore and startup behavior. Prior-version rollback requires a distinct compatible revision and target evidence. [Phase 22.1 execution report](TESTING.md#phase-221-host-preflight-and-staging-acceptance)

## Phase 22 release package and staging procedure

### Build and verify the release

Run the packager on a build workstation with Git, Python 3.11 or later, supported PHP and a patched Composer PHAR. Verify the PHAR against the publisher checksum. The packager reads the specified committed Git revision, checks the committed asset fingerprints, installs the production lock without plugins or project scripts, checks PHP platform requirements and emits a deterministic ZIP with a per-file manifest and SHA-256 sidecar. The packaged `.env.example` uses closed staging defaults. Install keys, environment values, logs, database dumps, fixtures, test code, design materials and repository metadata stay outside the ZIP. [Composer downloads](https://getcomposer.org/download/)

```powershell
python scripts/package-release.py `
  --revision <full-runtime-commit> `
  --composer <verified-composer-phar> `
  --composer-sha256 <published-sha256> `
  --output storage/app/phase22/release
```

Carry the ZIP and sidecar through the approved private transfer path. Compare the archive SHA-256 on the receiving host before extracting to a new release directory. Review the embedded revision and file hashes before connecting the release to persistent configuration or a database. The release contains the compiled assets and production `vendor/`. Run `php artisan package:discover`, `config:cache`, `route:cache` and `view:cache` inside the extracted release after installing the correct environment. Compiled cache files are generated on the target because configuration and paths depend on that host.

```sh
sha256sum --check news2026-REVISION.zip.sha256
```

### Host evidence before a restricted staging deployment

| Verify on the authorized host | Evidence required |
|---|---|
| Account and access | Confirm the actual cPanel account, private staging hostname and SSH/Terminal or approved transfer path. Apply a staging access restriction before exposing the app. Keep the hosting gate in place alongside Laravel RBAC. A public `robots.txt` rule does not control access. |
| PHP and Composer | Capture the actual PHP web SAPI and absolute CLI executable. The lock requires `^8.4.1`; PHP 8.5.13 passed locally. Verify the production platform extensions plus `pdo_mysql`, cURL, OpenSSL, GD codecs, EXIF, DOM/XMLWriter and zlib, and verify worker timeout support and OPcache in the relevant SAPI. Use patched Composer for release jobs. |
| Document root, TLS and permissions | Set the staging document root to the extracted release's `public/`, verify rewrite and asset `.htaccess` overrides, and confirm directory listings are disabled. Install an unexpired certificate for the hostname and check TLS 1.2/1.3, redirect targets, session cookie attributes and the private staging restriction. Keep `.env`, `storage` and `vendor` outside the web root. Restrict the environment file, backups and private media to authorized identities. Grant the PHP identity write access to `storage/` and `bootstrap/cache/`. [cPanel Domains](https://docs.cpanel.net/cpanel/domains/domains/) · [cPanel SSL/TLS Status](https://docs.cpanel.net/cpanel/security/ssl-tls-status/) |
| MySQL | Record server version and schema identity before any write. Verify compatibility with the 8.4.9 InnoDB and utf8mb4 baseline, separate migration and runtime grants, and schema-specific backup privileges. The runtime principal needs application DML. Migration privileges are temporary and belong to a separate principal. |
| Cloudflare and effective origin | If using a proxied hostname, verify Full (strict), certificate name and chain, approved explicit reverse-proxy ranges, origin access rules and the cache key. Test private/cache exception paths for admin, API, consent, previews and error responses. The app excludes forwarded-host trust. Record how the actual origin validates the proxy before enabling trust. [Cloudflare Full (strict)](https://developers.cloudflare.com/ssl/origin-configuration/ssl-modes/full-strict/) |
| R2 and CDN | Acquire the approved endpoint and scope credentials to the intended private and public buckets. Verify that the private bucket has no public development URL or custom domain. Use an approved HTTPS custom domain for eligible public derivatives and verify type, bytes, `Cache-Control`, `CF-Cache-Status` and private denial with scoped objects. Keep R2 verification and activation off until permissions and scope are approved. [Cloudflare R2 caching](https://developers.cloudflare.com/cache/interaction-cloudflare-products/r2/) · [Cloudflare bucket access](https://developers.cloudflare.com/r2/buckets/public-buckets/) |

### MySQL migration, workers and recovery

1. Verify the target database with `SELECT DATABASE(), @@hostname, @@port, VERSION()` and compare `php artisan migrate:status` with the release roster. Review the SQL plan on a disposable database copied from the target baseline. On an empty target, Laravel can initialize the migration repository during `--pretend`, so run that planning command only on an approved isolated target. Capture the backup digest and restore evidence before migration. Perform target DDL only under the authorized maintenance plan. Switch back to the runtime database principal and regenerate release-specific Laravel caches after migration.
2. Keep the environment outside both the package and public root. Start from the packaged example, set the approved HTTPS origin and database credentials, and keep provider flags disabled. Generate a key for a new isolated environment with no encrypted records. Reuse the protected `APP_KEY` for existing environment records and keep an independently protected recoverable copy. Preserve current content and grants. Use a distinct staging database, cache namespace and host-only cookies. Keep normal staging data synthetic unless real data use is separately approved.
3. Validate a single cron schedule with the actual absolute working directory and PHP CLI path. Use `schedule:list` before enabling and verify actual `schedule:run` output, shared database locks, stale work, queue age and failure logs. Verify cPanel support for one-minute cadence and any process lifetime constraints. The local runner exercises the application commands and queue data path without configuring the host. [cPanel Cron Jobs](https://docs.cpanel.net/cpanel/advanced/cron-jobs/)

Use the verified PHP CLI path in cPanel's minute cron. Route output to a rotated log outside the web root and alert on failed ticks.

```cron
* * * * * cd /home/ACCOUNT/newsroom/current && /ABSOLUTE/PHP artisan schedule:run --no-interaction >> /home/ACCOUNT/newsroom/logs/scheduler.log 2>&1
```

| Queue connection | Queue | Worker timeout | Visibility timeout |
|---|---|---:|---:|
| `ai_database` | `ai` | 110 s | 180 s |
| `research_database` | `research` | 150 s | 210 s |
| `social_database` | `social` | 75 s | 120 s |
| `automation_database` | `automation` | 300 s | 360 s |

Use the defined connections and matching dedicated queues with `--tries=1` and the listed timeouts. Persistent supervision is preferred where the host allows it. Otherwise approve bounded, nonoverlapping batches after measuring the host limits and confirming how hard timeouts are enforced. The default `database` queue in the template also requires an explicit worker plan if it receives jobs. Pause or drain workers during a release cutover. Keep jobs, failed jobs, outbox and delivery receipts available during rollback decisions.

The backup set covers MySQL with schema, data and applicable triggers, routines and events, plus the release checksum, protected `.env` and `APP_KEY`, and approved managed objects and metadata. On the rehearsal MySQL instance, `mysqldump --single-transaction --skip-comments --order-by-primary --no-tablespaces --set-gtid-purged=OFF` was used for deterministic comparison. Before adopting production flags, confirm grants, consistency requirements, GTID strategy and host versions. Use a transactional snapshot with schema changes quiesced. Encrypt sensitive backups, keep them off-host, restrict access, record their checksums and verify the owner-approved RPO/RTO. Include a separate restore that verifies the correct key against encrypted records. Validate R2 recovery independently when actual objects are approved.

Keep release directories separate and verify the host's supported document-root switch. Map persistent environment, storage and logs into the selected release using the host-supported private layout. Keep `bootstrap/cache/` release-specific. For rollback, take the site out of service within the approved window, pause dispatch and workers, preserve logs and existing job/receipt state, and switch to the last verified compatible release with its protected environment. Rebuild caches, restart workers after checking the queue state and rerun private smoke checks. Treat database restoration as a separate owner-approved decision if the prior code cannot use the new schema or writes must be recovered. Test the authorized restore on a separate target first. Reconcile writes and already delivered external posts after the recovery point before resuming jobs. Avoid blanket cache purges, queue replay or automatic destructive retention.

### Acceptance after the authorized cutover

- Confirm the private staging gate denies unauthenticated access from outside the approved staging boundary. From an approved session, verify `/up`, `/`, `/robots.txt`, `/sitemap.xml`, `/api/v1/system/status`, static asset compression and the final HTTPS hostname. Confirm that configuration, logs and backup paths are outside the application document root.
- Verify admin sign-in with a staging account, guest redirection, secure cookie flags, denied access between roles, private response caching and error handling through the configured edge. Confirm disabled recovery and provider activation, and verify the stored publication and retention settings before resuming any worker.
- Compare the executed migration roster and database integrity with the approved starting state. Verify worker reservations, failed-job and oldest-job metrics, minute cron and duplicate dispatch behavior. Record the deployed release digest, rollback target, operator, timestamps and staging approval. Keep restricted staging in place until a separate launch decision.

[Phase 22 execution evidence](TESTING.md#phase-22-deployment-preparation-and-rehearsal) · [Consolidated dependencies](TESTING.md#u-consolidated-phase-09211-dependency-register)

## Phase 21.1 preparation and launch criteria

| Surface | Phase 22 evidence required |
|---|---|
| Toolchain and runtime | Verify identical supported PHP web and CLI versions compatible with the current `^8.4.1` lock on the actual staging account. Run `composer check-platform-reqs --no-dev` and `composer diagnose` with a verified patched Composer. Composer 2.11.3 passed Phase 21.1 tool diagnostics. The diagnosed 2.8.12 binary carries advisories and is unsuitable for release installation. [Composer downloads and checksums](https://getcomposer.org/download/) |
| PHP extensions and web limits | Check the Composer platform list, `pdo_mysql`, cURL/OpenSSL, DOM/XMLWriter, native mbstring, Fileinfo, GD JPEG/PNG/WebP, EXIF and zlib. Check AVIF if offered, OPcache web-SAPI status, `pcntl` if using worker timeouts, and actual post/upload, memory, execution and process limits. |
| MySQL and credentials | Confirm version and InnoDB/utf8mb4 compatibility against the tested 8.4.9 schema. Verify separate least-privilege runtime and migration grants, the intended target, restricted `.env`/`APP_KEY` custody and a rehearsed restore with the correct key. |
| Private staging and origin | Verify staging protection and HTTPS before adding credentials or test users. Point the document root to `public/` and restrict writable storage/cache paths, backup and log paths. Verify `APP_ENV=production`, `APP_DEBUG=false`, Secure/HttpOnly cookies and canonical Host behavior on the deployed web SAPI. |
| Cloudflare and storage | Verify strict TLS to the origin, explicit trusted proxy ranges, origin access policy, private caching bypass and Apache compression/`Vary` behavior. Before R2 activation, verify separate private/public buckets, access restrictions, managed variants, HTTPS CDN and bounded object recovery. |
| Jobs and operations | Confirm once-per-minute cron, shared cache locking across actual processes, dedicated queue supervision/visibility timeouts and failure recovery. Rehearse rollback, review RPO/RTO, verify monitored signals, log access/redaction and incident ownership. |
| Public launch and feature activation | Resolve mandatory security, accessibility, publisher, legal and owner decisions. Verify each live provider separately. A reduced launch with optional integrations disabled requires owner approval. [Release blocker matrix](TESTING.md#phase-211-final-system-acceptance) |

This table records the Phase 21.1 handover. See the [Phase 22 evidence](TESTING.md#phase-22-deployment-preparation-and-rehearsal) for the current preparation and deployment decision.

## Phase 21 handover

`composer setup` installs locked dependencies and builds public assets. Provision the environment key once per new environment and preserve it across releases. Run migrations explicitly against the verified MySQL target after confirming backup and recovery. Carry forward the host security, provider and owner gates below before public launch. [Phase 21 release decision](TESTING.md#phase-21-system-verification-and-release-gate)

## Phase 20.1 host security verification updates

In addition to the Phase 20 preflight below, deployment verification must explicitly confirm:
- **Public storage upload hardening (`P20.1-F05`):** Verify `storage/app/public/.htaccess` (`Options -Indexes` + `<FilesMatch>` deny rules for PHP/CGI/HTML/SVG scripts) is active under Apache `AllowOverride` and test direct requests to synthetic script extensions return `403`/`404` without PHP execution.
- **Edge TLS, proxy smuggling & server trace hardening (`V3.4.1`, `V4.2.1`, `V12.1.1`–`V12.2.2`, `V13.4.4`):** Confirm TLS 1.2/1.3, `Strict-Transport-Security` (`max-age>=31536000; includeSubDomains`), HTTP `TRACE` disabled (`TraceEnable off`), explicit trusted Cloudflare/proxy IP configuration matching `TrustProxies`, and strict `.env` OS file permissions (`0600`).
- **Off-host log shipping & CSP/cookie cutover (`V3.3.3`, `V16.4.3`):** Configure off-host syslog/SIEM forwarding for `storage/logs/` before go-live and evaluate switching session cookies to `__Host-` once strict HTTPS-only routing is verified.

## Phase 20 production security preflight

| Acceptance area | Required host evidence |
|---|---|
| HTTPS and origin | Cloudflare Full (strict), valid origin certificate, verified access path to the origin and explicit trusted proxy configuration. Exercise canonical-host rejection and sanitized forwarded-header behavior. Enable HSTS after HTTPS and subdomain compatibility are verified. |
| cPanel and runtime | Document root points to `public/`. Check directory indexing, runtime versions, required extensions, writable paths, provider egress and protected config/cache paths. Rebuild deployment config and route caches for the current release. Production application configuration forces debug off and session cookies to Secure and HttpOnly. |
| Private delivery and CSP | Bypass edge caching for admin, API, OAuth, preview and consent variants, including redirects and error responses. Verify the private bucket independently. Verify provider-specific CSP and frame behavior with approved scripts and media before live activation. |
| Logging and recovery | Exclude OAuth query strings and sensitive recovery paths from retained request logs. Restrict log and backup access. Verify encrypted backup storage and a full restore drill on a separate target. Confirm retention, recovery time, recovery point and incident ownership. |
| Operations | Verify shared scheduler/queue locks, failure alerting, least-privilege runtime database grants and separate migration grants. Resolve the privileged MFA decision before production security acceptance. |

The Phase 20 host evidence is pending. [Cloudflare origin TLS](https://developers.cloudflare.com/ssl/origin-configuration/ssl-modes/full-strict/) · [cPanel security controls](https://docs.cpanel.net/whm/security-center/) · [Phase 20 audit](TESTING.md#phase-20-security-audit-and-verification)

The Phase 19 release includes rebuilt public CSS/JS and their matching fingerprint manifest. Recheck navigation, form errors, the media picker and supported browser behavior on the authorized HTTPS origin. Assistive technology and physical-device findings are tracked in the acceptance report. [Phase 19 verification](TESTING.md#phase-19-responsive-and-accessibility-verification)

## Phase 18.1 static asset compression

Include `public/assets/.htaccess` in an approved Apache/cPanel release. It uses `mod_filter` and `mod_deflate` for CSS and JavaScript within that directory. Verify the virtual host permits the `FileInfo` override and that identity and gzip clients receive equivalent decoded content with `Vary: Accept-Encoding`. Repeat this through the approved CDN, including asset versions, origin cache headers and any compression already enabled at the host or edge. Verify private handling of HTML with session or consent state. Live module availability, Brotli, HTTP/2 and HTTP/3 require the deployed host. [Apache mod_deflate](https://httpd.apache.org/docs/2.4/mod/mod_deflate.html) · [Phase 18.1 validation](TESTING.md#phase-181-targeted-performance-validation)

## Phase 18 production performance readiness

Build the public assets with the pinned npm tools before deploying the repository output. Include the generated asset version configuration with those files. The PHP runtime serves the built assets directly. With authorization, compile Laravel configuration, routes and views and verify a representative public page, authenticated page, media response and discovery endpoint before completing a release. Build-time results and the local CLI OPcache configuration do not establish the live cPanel worker configuration. [Laravel deployment](https://laravel.com/docs/13.x/deployment) · [PHP OPcache](https://www.php.net/manual/en/book.opcache.php)

| Surface | Required handling and verification |
|---|---|
| Content-versioned CSS and JS, approved public media | Permit static caching only for verified public asset paths. Include the asset version query in the cache key. Set a long versioned TTL only after verifying actual host headers and a changed-asset deploy. Public derivative object metadata can use immutable URLs. [Cloudflare cache behavior](https://developers.cloudflare.com/cache/concepts/default-cache-behavior/) · [Cloudflare R2](https://developers.cloudflare.com/r2/) |
| HTML, private and personalized responses | Bypass edge caching for application HTML, admin, preview, protected media, API, OAuth and preferences. Include non-cacheable session/consent cookies, Set-Cookie responses, error views and CSP nonce responses in the validation. Keep blanket Cache Everything disabled. |
| XML discovery, RSS and robots | Respect the current origin freshness directives and language/canonical behavior. Verify withdrawals, approved corrections and policy updates immediately on the deployed path before considering a separate edge TTL. |
| Targeted invalidation | Deploy changed asset versions together with their manifest and purge affected public asset URLs only when appropriate. Keep dynamic publication and consent outside edge HTML caches. Verify a new read after each authorized change. |
| Delivery and compression | On the authorized host, compare gzip or Brotli negotiation for static CSS/JS and public XML, document compression handling and assess HTTP/2, HTTP/3, connection reuse, ETag and Last-Modified responses where supported. Preserve no-store and private rules and keep already compressed images out of redundant compression. |
| PHP worker configuration | Verify web-SAPI OPcache capacity, script count, timestamp validation, worker memory and execution limits against observed workload. Confirm deployment refresh behavior. Use an optimized Composer autoloader and separately confirm scheduler locks and worker supervision. |

The loopback PHP measurements do not verify Cloudflare cache hits, Brotli/gzip, HTTP/2 or HTTP/3, production queue persistence or field Core Web Vitals. [Isolated benchmark report](TESTING.md#phase-18-performance-optimization)

For the Phase 17.1 production handover, confirm the News XML routes return 404 if APP_URL is configured with HTTP. Verify the approved HTTPS variants through the actual cPanel and proxy configuration. For Search Console, use DNS verification for a Domain property or a supported method for the exact HTTPS URL-prefix property. The separate AdSense verification setting belongs to advertising. Property ownership, inspection and sitemap submission require authorized access. [Search Console ownership methods](https://support.google.com/webmasters/answer/9008080) · [Audit](TESTING.md#phase-171-news-discover-and-international-seo-audit)

## Phase 17 production discovery

After owner authorization, verify the exact HTTPS `APP_URL`, publisher identity, dynamic XML routes, document language links, canonical host, CDN image accessibility and indexing rules. Confirm that the deployed web root routes `/news-sitemap.xml` and its numbered `.xml` parts to Laravel. Refresh config and verify headers and XML on the public origin. Use Search Console to verify ownership, inspect representative English and Bengali URLs and submit the dedicated index when authorized. [Site ownership](https://support.google.com/webmasters/answer/9008080) · [News sitemap requirements](https://developers.google.com/search/docs/crawling-indexing/sitemaps/news-sitemap)

| Setting | Deployment behavior |
|---|---|
| `SEO_PUBLISHER_NAME` | Set to the owner-confirmed news publication identity. A blank value yields an empty News XML part and omits publisher JSON-LD. |
| `SEO_NEWS_SITEMAP_ADVERTISE` | Set to true only when the approved HTTPS site is ready to advertise its dedicated index in robots.txt. |
| `SEO_DISCOVER_LARGE_IMAGES` | Enable for production after confirming the visible image and CDN conditions. The application checks page and image eligibility before enabling the preview. |
| `SEO_CRAWLER_POLICY_APPROVED` | Keep false until explicit D10 approval. Only production with a configured HTTPS origin reads the crawler selections. |
| `SEO_BLOCKED_AI_CRAWLERS` | After D10 approval specify only explicitly selected tokens from `Google-Extended`, `GPTBot`, `OAI-SearchBot`, separated by commas. Each selected token receives a site-wide crawl directive. Unknown values are ignored. |

Traditional Google Search and News crawling use Googlebot product tokens. OAI-SearchBot supports OpenAI search discovery, GPTBot relates to potential model training, and Google-Extended covers documented Gemini training and grounding uses. User-triggered retrieval and Google Search generative controls require their own review. Robots directives are crawler preferences. Application authentication and publication rules protect private content. [Google-Extended](https://developers.google.com/crawling/docs/google-extended) · [OpenAI crawlers](https://developers.openai.com/api/docs/bots) · [Robots grouping](https://developers.google.com/crawling/docs/robots-txt/robots-txt-spec)

Record actual live crawl, indexing, Google News and Discover observations only after access is authorized. [Measurement scope](SEARCH_OPTIMIZATION.md#phase-17-google-news-and-discover-readiness)

Phase 16 measurement requires the approved HTTPS property and authorized Google Search Console and Bing Webmaster Tools access. Review the actual reports, D10 crawler and grounding choices, proxy behavior and cache boundaries. Report citations, referrals and search traffic separately. [Measurement readiness](SEARCH_OPTIMIZATION.md#phase-16-advanced-search-and-editorial-quality)

## Phase 15 production SEO verification

Set the owner-approved HTTPS origin in `APP_URL`. Set `SEO_PUBLISHER_NAME` after verifying the publisher's public identity. Confirm PHP XMLWriter and the public rewrite rules, verify dynamic robots and sitemap/RSS content on the live host, and keep staging authentication and noindex headers active. Validate Search Console ownership and submit the sitemap only after the owner authorizes live verification. [Technical SEO](SEO.md#phase-15-technical-seo)

For Phase 15.1 production acceptance, configure upstream health checks with the canonical Host and handle approved alternate hosts at the edge. Laravel rejects other production hostnames. Review the actual trusted proxy addresses and HTTPS reconstruction, retaining the forwarded-host exclusion. Confirm the HTML canonical, robots endpoint and both sitemap index and child responses on the approved HTTPS origin. The owner must verify the Search Console property with an approved method before authorizing sitemap submission. [Laravel request trust](https://laravel.com/docs/13.x/requests#configuring-trusted-proxies) · [Search Console verification](https://support.google.com/webmasters/answer/9008080)

## Phase 14.2 development schema preflight

The two approved migrations were applied locally after verifying `APP_ENV=local`, the effective loopback `news_app_dev` connection, the exact `migrate --pretend` plan and a restore on a separate MySQL instance. The post-check matched the isolated testing schema and retained all existing records. Production changes require separate authorization and host-specific validation of recovery, CSP resources, cache bypass and provider access. [Execution and recovery procedure](TESTING.md#phase-142-development-synchronization-and-handover)

## Phase 14.1 activation preflight

Keep `ADSENSE_SERVING_ENABLED`, `ADSENSE_CSP_REVIEWED` and `ADSENSE_REPORTING_ENABLED` false. The owner proposes Google Privacy & Messaging for isolated implementation, with vignettes disabled. Separately authorized live verification requires an approved publisher and origin, verified placements, approved regional consent and disclosures, verification of the CMP initialization sequence, and explicit resource origins checked on the host. Live read-only reporting requires a dedicated Google project and client with the exact registered HTTPS callback. Verify the hosting access log omits callback query parameters and the production cache store shares reporting locks across web workers. [Provider requirements](ADS_MANAGEMENT.md#phase-141-serving-and-reporting) · [CMP deployment dependency](ADS_MANAGEMENT.md#consent-and-cache)

## Phase 14 advertising preflight

Confirm PHP 8.5 DOM support and apply the additive migration on an authorized host after backup verification and before ad administration writes. Keep all four `ADS_*` environment switches false until their individual gates are approved. Verify Cloudflare bypass for consent-dependent HTML, independent origin publication of `/ads.txt`, approved Media Library/CDN delivery and regional CMP behavior. Back up advertising configuration and article review state before a schema rollback on a populated host. Phase 14.1 verifies the isolated Google serving and OAuth reporting flows. Production verification requires separate authorization. [Activation boundaries](ADS_MANAGEMENT.md#reporting-and-production-acceptance)

## Phase 13.1 social integration (2026-12-05)

Apply additive migration 000118 before serving the Phase 13.1 admin and starting social workers. Register only approved provider callbacks. Use the existing shared cache, per-minute scheduler and queue visibility configuration. Actual live permissions, costs, CDN fetch and cPanel execution require separate approval and verification. X photo upload has an additional disabled-by-default media option and requires media.write. Keep test fixture servers bound to loopback.

## Phase 13 social shared-host planning (2026-12-05)

Social production access defaults off. The environment example includes an independent live flag, explicit provider allowlist, trusted HTTPS website/CDN origins and blank app keys. Register the exact current callback paths only for authorized apps. Store secrets outside source control and verify protected APP_KEY and MySQL backup/restore. Exclude tests/Browser fixture routers from public serving.

Plan one shared-cache Laravel scheduler invocation per minute and a dedicated social worker. Verify actual cPanel/CLI PHP, pcntl/worker supervision, cURL pinned DNS and TLS, shell/cron quotas, database locks, request timeouts, log protection and backups before activation.

~~~bash
php artisan schedule:run
php artisan queue:work social_database --queue=social --once --tries=1 --timeout=75
~~~

Those commands are a production plan. Phase 13 exercised the scheduler and database --once worker in isolated MySQL using Windows and synthetic provider contracts. The social queue visibility timeout is 120 seconds. Public and queue hosting, platform credentials, live receipt tests and production start remain separately gated.

## Phase 12 current implementation (2026-12-05)

No cPanel cron, permanent worker, production deployment, resource, DNS, paid service or destructive job was activated. Existing global queue remains sync; actual .env/APP_KEY unchanged. Automation configuration defaults OFF; source/AI live flags remain false. New env example only AUTOMATION_QUEUE_CONNECTION=sync. Production queue plans must preserve per-queue timeout/visibility separation: automation300/360, AI110/180, research150/210; use a shared cache for scheduler/unique locks and supervisor/cron only after authorized host verification.

Future authorized host commands would use php artisan schedule:run once/minute and explicit queue workers for automation_database/research_database/ai_database, with their own --queue and --timeout values. Current Windows isolated execution proves command/queue integration, not cPanel cron persistence, process supervision, hard-timeout enforcement or production release readiness. Production automated publication and destructive seven-day retention require separate policy/activation acceptance; no flag or UI shortcut in this phase approves them.

Conditional Phase 12 independent implementation passes isolated QA. Phases 09–12 remain PARTIALLY COMPLETE for outstanding live/policy/production acceptance. No real API/source/image/R2 call, production automated publication, destructive retention, provisioning or Phase 13 work. **152 tests / 2564 assertions PASS**. Current readiness classifications, evidence and consolidated Phase09–12 dependency register: TESTING.md. Earlier current-status sections are historical and apply to their stated scopes.

<!-- phase12-end -->

## Phase 10 implementation status (2026-12-04)

No live requests or production deployment occurred. Credentials must be configured through authorized encrypted DB settings with the existing protected APP_KEY; blank edit preserves credentials. Keep AI_LIVE_REQUESTS_ENABLED=false until explicit provider/model/privacy/billing authorization and minimal live probes. There is no implicit environment API-key source. Do not deploy tests/Browser/ai-server.php as a production router; it is isolated QA only.

AI_QUEUE_CONNECTION=sync is the current local/default path. For approved background operation choose ai_database, then operate the native worker e.g. php artisan queue:work ai_database --queue=ai --tries=1 --timeout=110 (host PHP/path/process policy must be verified). Connection retry_after is 180 seconds, beyond the job timeout; credentials are never queued. No cron/worker was activated here. Failed/uncertain runs must be inspected before an explicit new request; automatic HTTP/job retries/fallback are off.

For the Claude SSO tab, register the exact application URL plus `/admin/ai/connections/claude/callback` with an approved Claude OAuth app and enable offline access for linked billing. Set `AI_CLAUDE_OAUTH_CLIENT_ID`, `AI_CLAUDE_OAUTH_USER_PROFILE_ID` and `AI_CLAUDE_OAUTH_ASSERTION_FILE`. Keep the rotating host assertion in a readable private file outside the public directory. After the provider setup and billing approval, `AI_CLAUDE_OAUTH_ENABLED=true` enables the link action when the shared AI live-request gate also allows it. A disconnect always clears local credentials. If remote revocation is unconfirmed, manage the approval in Claude Console.

Set `AI_LOCAL_OLLAMA_ENABLED=true` for the application host's `http://127.0.0.1:11434/v1` service, or set `AI_APPROVED_CUSTOM_ENDPOINT` to the exact HTTPS base URL of a public OpenAI-compatible endpoint. Both start disabled and use the same live-request gate. Approve the upstream endpoint, model and billing before enabling either path.

Verify actual cPanel PHP >=8.4.1 for the current lock, cURL/DNS/cURL resolve support, OpenSSL/outbound TLS, MySQL, encrypted data/key recovery, max request/memory time and worker lifecycle. Live R2/custom domain and AI image/provider scope remain pending. Account privacy, quotas/models/costs and remote operations require actual owner configuration; no credits/account upgrade was purchased. Phase 22 retains full production deployment.

Acceptance: PARTIALLY COMPLETE pending authorized live provider/model tests and deferred image/R2 prerequisites. Current A–Q report: TESTING.md. Earlier sections are historical.

<!-- phase10-end -->

## Phase 09 implementation status (2026-12-04)

Phase 09 is implemented locally; live R2/CDN and cPanel acceptance remain pending. Production deployment is Phase 22. Do not copy the isolated Browser media-server.php router into the public document root. Do not run QA fixtures against development/production databases.

Required environment names (no actual values committed): R2_ACCOUNT_ID, R2_ACCESS_KEY_ID, R2_SECRET_ACCESS_KEY, R2_BUCKET (private), R2_PUBLIC_BUCKET (separate), R2_REGION=auto, R2_ENDPOINT (actual account/jurisdiction endpoint), R2_PUBLIC_URL (approved HTTPS custom domain), R2_USE_PATH_STYLE_ENDPOINT=false, R2_PRIVATE_BUCKET_CONFIRMED=false, R2_VERIFICATION_ENABLED=false. The application's default filesystem stays unchanged. Current real .env has no configured R2 namespace; no live connection operation was attempted.

Owner actions: approve existing isolated private/public buckets or authorize provisioning separately; supply bucket-scoped S3 object credentials with least required permissions; confirm private bucket public access is disabled; configure/verify the public custom domain, TLS and cache policy. Do not enable paid resources/DNS changes through this runbook without approval. Set private confirmation only after inspecting account access. Enable verification only for the authorized environment; use /admin/media/storage Test Connection to create/read/SHA256-check/delete only fresh connection-tests UUID objects in both buckets. Inspect actual status/time/operation results and confirm cleanup. This proves S3 operations, not global CDN access. Separately request an approved public image over its custom domain and record HTTP status, Content-Type, Cache-Control, CF-Cache-Status and repeat behavior; verify private draft access is denied. Disable verification afterward if desired.

Deploy composer.lock dependencies; require Fileinfo, GD with actual JPEG/PNG/WebP and optional AVIF codecs, EXIF for orientation, cURL/OpenSSL and outbound HTTPS. Verify PHP/SAPI upload/post/memory/execution limits and private temp/recovery directory permissions. Local CLI reports 20M upload, 32M post, 512M memory, unlimited CLI time; application maximum remains 2048 KiB/8M pixels/160 MiB processing budget. These values do not establish cPanel behavior. Apply the additive migration after backup; config:cache on the host; do not cache testing configuration. Validate credentials never enter logs/screenshots. Keep recovery reports private and review known cleanup findings; never run a blanket bucket cleanup. Retention D09 and urgent provider cache-purge procedures need owner approval.

The locked symfony/filesystem 8.2.0 dependency requires PHP >=8.4.1 (verified from composer.lock); provision a compatible production PHP version and run check-platform-reqs on cPanel. Laravel-level version support alone does not satisfy this lock.

Current acceptance: PARTIALLY COMPLETE until actual owner-approved R2/private-public/CDN verification. Evidence and pending matrix: TESTING.md, Phase 09 A–Q report. Earlier phase records below are historical.

Status: host not inspected; deployment conditional. Do not deploy or change DNS without owner authorization. Verify actual cPanel access and server constraints first.

## Preflight
- Domain/subdomain, SSL, cPanel document root support, SSH/Terminal or approved deployment alternative, compatible PHP web and CLI at the current `^8.4.1` lock floor, required extensions, verified patched Composer, database engine/version/permissions, disk/memory/CPU, outbound HTTPS to APIs and R2, cron and process lifetime.
- Approved database engine/credentials, R2 bucket and custom media domain, AI/social/ad credentials, publisher/legal details, staging environment, backup destination and restore rehearsal. Confirm queue worker mechanism and host limits. Do not assume VPS privileges, Redis or Supervisor.

## Deployment sequence (adapt paths after inspection)
1. Record release revision, backup DB and necessary files/config securely, verify backup restoration in staging. Prepare rollback plan, maintenance window and owner approval.
2. Upload versioned Laravel release and built minified frontend assets. Document root must point to `<app>/public`; if host cannot isolate public root securely, stop. Do not expose .env or copy private app directories into public_html indiscriminately.
3. Install locked production dependencies: `composer install --no-dev --prefer-dist --optimize-autoloader`; verify with `composer check-platform-reqs`. Use host-supported PHP binary. Build assets locally if production build tools unavailable.
4. Create production .env outside public root. Set APP_ENV=production, APP_DEBUG=false, APP_URL=https://approved-domain, protected APP_KEY, approved DB/cache/session/queue, R2 configuration and secret references. Generate key only for new install; never replace existing key casually. Set least-privilege writable storage/cache paths, no 777. Use config files for env access.
5. Verify connectivity; review pending migrations and backup; run `php artisan migrate --force` only after approval. Use safe forward migrations and compatibility plan. Never run migrate:fresh on production.
6. Run supported optimization commands (`php artisan config:cache`, `route:cache`, `view:cache` or `optimize` as compatible), verify route/config results. Restart workers after release; verify queue and scheduler.
7. Configure domain DNS, Cloudflare SSL Full (strict) after valid origin certificate, CDN and cache bypass rules. R2 custom domain for public media; no production r2.dev dependency. Validate HTTPS redirects, cache headers and private paths.
8. Set cron using actual PHP and app paths, e.g. `* * * * * cd /absolute/app && /absolute/php artisan schedule:run` (example only). Confirm host supports minute cadence. Use persistent worker if supported; otherwise controlled nonoverlapping bounded queue batches with measured backlog and timeout < retry_after. Never launch unlimited cron workers. Monitor scheduler timestamps, failed jobs and queue lag.
9. Smoke test public pages, admin auth/editor, DB, media, cache, sitemap, policies, scheduler and approved test integrations. Do not activate live AI/social/ads before explicit approval and permissions. Verify backups and operational monitoring. Search Console/sitemaps and provider activation require owner account access.

## Rollback and operations
If critical failure, pause publication/dispatch, preserve logs and outbox/delivery state, restore prior compatible release and config, restart workers and purge affected public cache. Database rollback must follow migration-specific plan; restore only with owner approval and awareness of new data loss; avoid replaying already delivered posts. Run smoke tests again. Define backup schedule, retention, restore drills, alert channels and RPO/RTO with owner (pending). Monitor errors, disk, DB, queue backlog, failed jobs, cron, API quota, media and crawl issues. Do not claim zero downtime or deployment success without actual evidence.

## References
https://laravel.com/docs/13.x/deployment
https://laravel.com/docs/13.x/scheduling
https://laravel.com/docs/13.x/queues
https://developers.cloudflare.com/r2/buckets/public-buckets/
https://docs.cpanel.net/

## Phase 01 production compatibility status (2026-12-04)
- **cPanel host verification (`D03`):** **NOT VERIFIED**. Phase 01 used an earlier PHP compatibility target. The current production lock requires PHP `^8.4.1`. Verify actual web/CLI PHP, extensions, patched Composer, the database engine, outbound HTTPS and cron and worker limits on the approved host.
- **Asset deployability note:** Phase 01 serves pinned minified Bootstrap `5.3.9` and jQuery `3.8.0` from `public/assets/vendor/` with minimal CSS/JS in `public/assets/`, avoiding any Node.js runtime requirement on cPanel production.

## Phase 02 database deployment compatibility notes (2026-12-04)
- Phase 02 used `InnoDB`, `utf8mb4`, `utf8mb4_unicode_ci` and conservative indexed key lengths. Phase 22 verified the current schema on MySQL 8.4.9. Verify the actual engine and the complete migration set before approving another version or MariaDB.
- Before production DDL, verify the backup and restoration and review `php artisan migrate --pretend` against a disposable copy. Run `php artisan migrate --force` only against the verified production target under explicit authorization. Keep `migrate:fresh` and `db:wipe` out of production procedures. MySQL DDL performs implicit commits, so inspect the actual migration state after an interruption.

## Phase 04 production authentication & session deployment dependencies (2026-12-04)
- Set `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, and `APP_DEBUG=false` over HTTPS on cPanel production (local HTTP dev keeps `SESSION_SECURE_COOKIE=` empty).
- Configure Cloudflare cache bypass rules for `/admin*` (alongside server `Cache-Control: no-store, no-cache, must-revalidate, private`), verify `TrustProxies` before trusting reverse-proxy IP headers for `admin-login` throttling, and provision the production `owner` via CLI `php artisan app:provision-admin`. Keep `AUTH_ADMIN_RECOVERY_ENABLED=false` until verified production SMTP transport (`D03`) is configured.
