# System Architecture

Phase 21.1 binds existing CMS edit forms to the locale that loaded their fields. The published article presenter maps the saved AI draft marker to the article-language disclosure and preserves explicit public disclosures. Revision fingerprints, source checks, human approval and the existing models and storage remain the authoritative workflow. [Phase 21.1 acceptance](TESTING.md#phase-211-final-system-acceptance)

Phase 19 keeps public and administration navigation in the existing Blade shells. The public menu uses Bootstrap Collapse and a CSS fallback for scripting-disabled rendering. The media picker keeps its Bootstrap modal and validates the source frame and selected field on same-origin messages. [Complete journeys and boundaries](TESTING.md#phase-19-responsive-and-accessibility-verification)

Phase 18.1 keeps the locale-generation cache boundary. A committed configuration change discards the marker. The next read atomically creates a fresh generation on the supported file and database stores. An absent or evicted marker cannot resolve to a fixed default bundle. [Cache verification](TESTING.md#phase-181-targeted-performance-validation)

Phase 18 shares an active-locale snapshot within each request and batches homepage relationship hydration across bounded sections. Cached public settings and navigation use locale-specific generations that rotate after committed changes. Time-sensitive publication and ad eligibility remain live checks. [Performance evidence](TESTING.md#phase-18-performance-optimization)

Phase 17.1 reuses CMS slug validation before News XML and HTML alternate links expose persisted paths. The locale resolver supplies a single effective default. Production News XML requires the configured HTTPS origin. No schema or service dependency is required. [Audit evidence](TESTING.md#phase-171-news-discover-and-international-seo-audit)

Phase 17 reuses the public article-eligibility and canonical URL rules in the dedicated News XML index and bounded parts. `LocalizedAlternates` uses persisted article/category relationships and excludes unapproved variants. The layout renders the resulting absolute links in the existing document head. The same code uses MySQL, existing Blade templates and the approved deployment stack. [News and international discovery](SEO.md#phase-17-news-and-international-discovery)

Phase 16 reuses the public eligibility resolver for ranked MySQL search, verified SSR citations and internal link checks. Editorial quality warnings are computed on the authorized working revision separately from stored factual assessment and approval. [Architecture and evidence](SEARCH_OPTIMIZATION.md#phase-16-advanced-search-and-editorial-quality)

## Phase 15 SEO architecture

`PublicUrl` centralizes the configured origin, locale query, canonical override validation and pagination URLs. The discovery controller reads public editorial state and emits XML in bounded groups. Renderer and discovery share URL rules and publication eligibility. Stored redirects are checked against the live public destination before response. No schema change or indexing service is required. [Technical SEO](SEO.md#phase-15-technical-seo)

Phase 15.1 verifies the configured production host before routing, resolves language-switch destinations through the existing public CMS lookups, and applies a shared significant-correction date rule in HTML and XML. [Audit corrections](SEO.md#phase-151-audit-corrections)

## Phase 14.1 AdSense boundaries

The existing ad candidate pipeline supplies either an isolated fixture or a reviewed Google display template. The serving contract binds the verified publisher, HTTPS site, placements, consent decision and nonce-based CSP. The reporting service shares existing Laravel authentication, cache locks and audit logging, with a separate Google OAuth transport and durable reporting tables. [Serving and reporting design](ADS_MANAGEMENT.md#phase-141-serving-and-reporting)

## Phase 14 advertising boundary

AdSettings reads private configuration. AdRegistry accepts only reviewed provider, placement and format combinations. AdDelivery resolves one request's eligible templates and uses managed image presentation. Editorial review binds ad eligibility to an article fingerprint independently of publishing authority. Public rendering has no dependency on AI, publication-event dispatch, social OAuth or the scheduler. [Advertising interfaces](ADS_MANAGEMENT.md)

## Phase 13.1 social integration (2026-12-05)

Phase 13.1 registers four additional providers through the existing OAuth and distribution services. The delivery row retains an optional validated media ID and preparation state. A queue claim executes one stage and appends its attempt before the next stage becomes due. Each stage independently rechecks the approved revision, destination authority, event watermark and payload fingerprint.

## Phase 13 social distribution (2026-12-05)

The CMS first-publication transaction writes the existing unique event and schedules its consumer after commit. Social distribution independently creates one delivery per authorized destination and claims sends in MySQL. The scheduler recovers committed events and due deliveries. Exact approval, revision and public visibility are checked again before remote I/O. See [social distribution](SOCIAL_AUTOMATION.md#lifecycle).

## Phase 12.2 targeted hardening (2026-12-05)

Editorial duplicate lookup uses keyed MySQL ranges across saved translation history. It compares a ranked shortlist using local event concepts, place and entity clues, known dates and source identity. Each lookup is capped at 24 hits per term, 72 terms per article, 96 shortlisted translations and 20 displayed articles. CMS commits index updates with published or draft material. Pending revisions use their exact revision content against saved candidates. There are no provider or infrastructure dependencies.

## Phase 12.1 corrective scope (2026-12-05)

The existing automation pipeline adds primary review, distinct secondary review and a human adjudication pause. Existing evidence fingerprints and provider budgets bind each child operation. One additional approved-source retrieval can attach new evidence. The CMS checks exact content, duplicate candidates, human claim findings and risk endorsement before its existing publication transaction.

## Phase 12 current implementation (2026-12-05)

Private versioned Setting automation.control → master/mode/category/language/source/provider/timezone/limits → news:automation-tick → unique ID-only AdvanceAutomationRun → existing research/AI jobs → human review pause → existing draft CMS. Settings exclude provider credentials. Master OFF stops new stages; queued linked child jobs check master/scope before execution. Already in-flight remote requests may complete. Re-enabling the unchanged scope requires explicit resume; material scope changes require a new run. Daily identity uses configured timezone/local calendar date + category/language + configuration fingerprint; missed days are not backfilled. UTC daily caps include failed/cancelled reservations.

Approved article jobs reuse ArticleCmsService and publication_events; retention uses a separate read-only proposal/review service, never a second publishing/deletion implementation. Automation and retention FKs restrict removal of linked editorial records. Known completed AI outcomes can be explicitly reconciled without another provider request; uncertain/processing/failed outcomes cannot be automatically retried. Operational history records transitions, safe reasons and times.

Conditional Phase 12 independent implementation passes isolated QA. Phases 09–12 remain PARTIALLY COMPLETE for outstanding live/policy/production acceptance. No real API/source/image/R2 call, production automated publication, destructive retention, provisioning or Phase 13 work. **152 tests / 2564 assertions PASS**. Current readiness classifications, evidence and consolidated Phase09–12 dependency register: TESTING.md. Earlier current-status sections are historical and apply to their stated scopes.

<!-- phase12-end -->

## Phase 11 current implementation (2026-12-04)

Admin ai.manage → source approval/RBAC/typed validators → exact-host SourceUrl + public-IP validation/pinned TLS SourceTransport → bounded RSS2/Atom FeedParser → ResearchRequest/ResearchEvidence → human ResearchClaim + claim/evidence relationships → deterministic ResearchService readiness → optional existing-engine advisory review → existing evidence-grounded AI draft/CMS. DiscoveryRegistry isolates discovery from AI analysis and is currently feed-only. DuplicateDetector compares normalized headline identity against the latest 500 CMS translations; source evidence compares URL/title/excerpt hashes. Matches are candidates/guards, not semantic identity certification.

DiscoverResearch carries only the request ID. Actor row and ordered source row locks serialize reservations; each source permits 20 research reservations per UTC day, including failed/cancelled requests, with at most four sources per request and one active request per actor. Job tries=1, timeout150; optional research_database queue retry_after210 and after_commit true. Each execution atomically claims queued state, rechecks source approvals, commits evidence as one unit, and records a safe failure if any source fails. Fully killed/stalled processing requires operator reconciliation; no permanent worker was started.

Owner-authorized independent Phase 11 implementation passes isolated QA; live AI/model/search/image/R2/cPanel requirements remain pending. Phase 09 and Phase 10 remain PARTIALLY COMPLETE. No paid request, provider-native web search, production publication, provisioning or Phase 12 work. Full regression: **135 tests / 2404 assertions PASS**. Current implementation/live/production classifications and consolidated dependency register: TESTING.md, Phase 11 report. Earlier phase sections are historical.

<!-- phase11-end -->

## Phase 10 implementation status (2026-12-04)

Authenticated ai.manage forms -> typed validation -> encrypted existing AiProvider -> fixed official-endpoint ProviderRegistry -> provider-specific ProviderAdapter mapping -> bounded AiTransport -> EditorialOutput schema/source validation -> existing AiRun history -> separately confirmed ArticleCmsService unpublished draft. Provider settings and runs reuse existing tables; one additive migration, no new entity table. GenerateAiRun carries only a run ID, resolves fresh credentials and permissions, and executes at most once using row-locked state.

Owner explicitly approved OpenAI, Anthropic, Gemini, xAI and Perplexity text/configuration work while live Phase 09 R2/CDN remains pending. Additional “etc” providers/custom endpoints require named provider/endpoint approval. No live/paid API call or AI-image/R2 operation was authorized or executed. Live gate remains false; tests are clearly labeled isolated.

Acceptance: PARTIALLY COMPLETE pending authorized live provider/model tests and deferred image/R2 prerequisites. Current A–Q report: TESTING.md. Earlier sections are historical.

<!-- phase10-end -->

## Phase 09 implementation status (2026-12-04)

Authorized upload -> FormRequest/RBAC -> bounded native GD decode/orientation/re-encode -> MediaObjectStorage verified write -> transactional Media metadata/audit -> explicit rights-cleared public release -> CMS association -> PublicMediaPresenter/picture. MediaImageProcessor, MediaLibraryService, MediaUsageService, R2FilesystemFactory and R2ConnectionService separate processing, lifecycle, references and transport.

Dedicated r2/private and r2_public/public disks use Laravel's supported S3 driver through a small R2 extension that removes unsupported ACL commands. Separate owner-approved buckets are required; no bucket/DNS/billing resource was provisioned. R2 credentials are absent, so live transport/CDN acceptance remains pending. Temporary untrusted input never enters public/. Only sanitized private masters/variants are retained; raw uploads are not archived. Immutable UUID/version keys preserve previous objects on replacement. MySQL and object storage cannot share a transaction: compensation handles known new keys, durable private recovery reports retain failed cleanup, and deletion marks state before removing verified objects.

Current acceptance: PARTIALLY COMPLETE until actual owner-approved R2/private-public/CDN verification. Evidence and pending matrix: TESTING.md, Phase 09 A–Q report. Earlier phase records below are historical.

## Current Phase 08 CMS write path (2026-12-04)
The new `ArticleCmsController`, `CategoryCmsController` and `PageCmsController` use Form Requests under `Admin/Cms`, existing Gates/Policies and `ArticleCmsService`, `CategoryCmsService`, `PageCmsService`. Services transact writes and audit records. Row locks plus the submitted current revision reject stale editorial actions with 409. Article/page working copies use the existing revision JSON; published translation rows remain unchanged until authorized publication. Publication atomically applies the reviewed copy and inserts the first unique `publication_events` row. Corrections preserve the original publication time and do not enqueue a second initial distribution event. There are no external social calls. Public queries read live translation rows; previews read the stored working revision and use private/noindex responses. No schema, dependency or production infrastructure change. See `TESTING.md` for the Phase 08 report.

## Logical architecture (proposed)
```mermaid
flowchart TD
  U[Public browsers] --> C[Cloudflare CDN / TLS]
  C --> W[Laravel public routes / Blade]
  A[Authorized admin] --> M[Admin routes / Blade]
  W --> S[Application services]
  M --> S
  S --> DB[(Relational database - proposed MySQL)]
  S --> R[Cloudflare R2 media]
  S --> K[Application cache]
  S --> O[Transactional publication outbox]
  O --> Q[Queue workers]
  Q --> P[Official social APIs]
  Q --> I[AI provider and source retrieval]
  H[cPanel cron / scheduler] --> Q
  H --> O
```
Cloudflare edge caching applies only to eligible public GET responses; never cache admin, drafts, previews, personalized content or responses with private state. R2 serves approved public media through a configured custom domain; drafts/private assets must remain private. App, worker, DB and credentials remain server-side.

## Component responsibilities
- Public rendering: article/list/page view models, localization, canonical metadata, responsive templates.
- Admin: validated content/configuration forms, previews, publication, delivery status; no arbitrary executable code.
- Editorial service: source evidence, duplicate checks, state machine, corrections and audit history.
- AI adapter: provider-specific requests and structured output; no direct authority to publish.
- Publication service: validate eligibility, persist revision and publication record, insert outbox event atomically; invalidate affected public caches.
- Distribution service: fan-out by eligible channel and publication event; independently persist attempts and reconcile ambiguous results.
- Media service: validate, process, store and reference media; prevent destructive deletion of in-use assets.
- Scheduler: daily generation based on approved schedule, due publication, outbox recovery, bounded retries; queue worker runs separately when hosting allows.

## Publication sequence
1. Admin/AI creates draft; sources and media rights are recorded. Verification must pass.
2. Publish or scheduled job acquires appropriate lock; validates current revision; writes article status, timestamps and unique outbox event in one transaction.
3. After commit, outbox dispatcher enqueues independent channel jobs. Recovery scans undispatched events. Never share drafts or rolled-back articles.
4. Public caches are invalidated with retry; public URL is accessible before social dispatch. A cache failure is visible and recoverable.
5. Each channel job uses deduplication key, credentials, supported format and provider result. Save remote ID and status; reconcile timeouts rather than blindly re-posting.

## Boundaries and deployment
Single Laravel application is preferred; no microservices or new infrastructure by default. Proposed modules under app/Services, app/Jobs, app/Models, app/Policies and resources/views; use conventional Laravel directories. Admin route namespace and public route names remain centralized. See DATABASE, API, SECURITY and DEPLOYMENT. Hosting constraints may require cron-driven queue batches rather than persistent workers, subject to measured capacity and approval.

## Phase 02 implemented foundation (2026-12-04)
- **Database engine & isolation:** MySQL `8.4.9` (`InnoDB`, `utf8mb4`, `utf8mb4_unicode_ci`, unsigned `BIGINT` PKs) verified on isolated dev (`news_app_dev`) and test (`news_app_test`) schemas.
- **Domain foundation implemented:** `app/Enums/*` (9 lifecycle/status enums), `app/Models/*` (28 Eloquent models matching 29 application tables + 8 Laravel framework tables), `app/Support/SchemaRules.php`, `database/migrations/2026_12_04_000100_*`–`000110_*`, factories, and `FoundationReferenceSeeder`.

## Phase 03 implemented core backend architecture (2026-12-04)
- **Thin controllers & domain services:** `FoundationHomeController`, `Api\SystemStatusController`, `LocaleResolverService`, `AuditLogService` (recursive secret/token redaction), `SiteConfigurationService` (strict public-vs-operational separation, atomic transactions, targeted `site_config:{locale}:public` cache invalidation), and `PublicContentResolverService` (published-only queries, bounded pagination `1`–`50`).
- **Support, middleware & exception boundaries:** `InputSanitizer`, `ApiResponse` (`success`/`message`/`data|errors`/`request_id`), `ReservedRoutes`, `DomainConflictException` (`409`), global `AssignRequestCorrelationId` + `AttachSecurityHeaders`, `PreventPrivateResponseCaching` (`api` & `no.cache` alias), `EnsureLocaleContext` (`locale.context`), and unified JSON exception rendering (`401`/`403`/`404`/`405`/`409`/`422`/`429`/`500`/`503`) in `bootstrap/app.php`. Final public/admin UI and CMS CRUD routes remain deferred to Phases 05–14.

## Phase 04 implemented authentication & RBAC architecture (2026-12-04)
- **Session authentication & routes:** `routes/admin.php` registers guest/login (`GET/POST /admin/login`), CSRF-protected logout (`POST /admin/logout`), provisional shell (`GET /admin`), password update (`GET/PUT /admin/security/password`), read-only RBAC status (`GET /admin/security/permissions`, `can:settings.manage`), and config-gated recovery (`AUTH_ADMIN_RECOVERY_ENABLED=false` while `D03` SMTP unconfigured). Uses `SESSION_DRIVER=database`, `AuthenticateSession` password pinning, and `EnsureActiveAdminAccess` DB-fresh active/eligibility re-checks.
- **RBAC Gates, Policies & Services:** `AppServiceProvider` defines `access-admin`, `admin.dashboard`, 8 direct DB permission gates, and domain traceability gates plus `UserPolicy`, `ArticlePolicy`, `PagePolicy`, and `SettingPolicy` with global inactive-user denial (`Gate::before`). `AdminAccessControlService` adds transactional last-owner lock protection (`lockForUpdate()`), `AdminAuthService` handles constant-timebox login, dual-key throttling, and `logoutOtherDevices`, and `app:provision-admin` provisions initial `owner` accounts without default passwords.

## Phase 06 public rendering architecture (2026-12-04)
- **Request path:** `routes/web.php` → `locale.context` + `public.site` (`SharePublicSite`) → a `Public\*` controller → `PublicContentResolverService` / `SiteConfigurationService` → Blade under `resources/views/frontend/`. Search also uses `throttle:search`.
- **Presentation:** `PublicSitePresenter`, `PublicNavigation`, `PublicArticlePresenter`, and `PublicMediaPresenter` build the view arrays. Blade does not run listing queries. `Article::scopePubliclyVisible` is the public filter. `scopePublished()` is unchanged from Phase 03.
- **Separation:** readers do not authenticate. `/admin` remains the session shell. `FoundationHomeController` is retired; the foundation layout still supplies the shared asset tags.

## Phase 07 admin write path (2026-12-04)
`routes/admin.php` keeps the Phase 04 guest, logout, password, and permissions routes. Inside `auth` + `authenticate.session` + `admin.active` + `can:settings.manage`, website settings are HTML form routes on `WebsiteSettingsController`. The controller delegates to `AdminWebsiteSettingsService`, which writes `Setting` and `NavigationItem` inside transactions and calls `SiteConfigurationService` so only `site_config:{locale}:public` is forgotten. `AppServiceProvider` still observes `NavigationItem` and also exposes `seo.manage` as an alias of `settings.manage`. Homepage section order is fixed in `PublicContentResolverService::homeChrome`; settings can change visibility, titles, hero copy, and search labels only. No second settings table was added. News, category, and page command screens remain Phase 08.

## Phase 20.1 hardened security pipeline (2026-12-05)
`bootstrap/app.php` enforces an explicit middleware priority ordering placing `PreventPrivateResponseCaching` before `StartSession` and placing `EnsureActiveAdminAccess` and `Authorize` ahead of `SubstituteBindings`, logs CR/LF-sanitized `Authorization denied.` warnings on HTTP 403 rejections, and expands `$exceptions->dontFlash(...)` together with `AuditLogService` redaction keys. `AttachSecurityHeaders` adds a global baseline `Content-Security-Policy` with `frame-ancestors 'self'` and enforces `no-store`/`noindex` across `>= 400` responses, while `AdSenseTransport` and `RedirectTarget` enforce strict TLS/proxy/1 MiB body and scheme/port/userinfo origin checks.
