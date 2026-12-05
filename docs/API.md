# API & Integration Contracts

The current status endpoint is available to same-origin browsers and retains its public-data-only response, rate limit and private no-store policy. Laravel CORS grants no cross-origin API access. Cross-origin browser clients require a reviewed explicit allowlist. [Phase 20 verification](TESTING.md#phase-20-security-audit-and-verification)

## Phase 14.1 AdSense reporting routes

`/admin/ads/reporting` exposes the authorized report list. CSRF-protected POSTs start authorization, select the account, synchronize and disconnect. The session-bound GET callback consumes the OAuth attempt once. Google endpoints are fixed and use the `adsense.readonly` scope. Public serving has separate gates. [Authorization and report semantics](ADS_MANAGEMENT.md#phase-141-serving-and-reporting)

## Phase 14 advertising routes

Session and CSRF protected `/admin/ads` routes cover inventory, controls, preview, archive, eligibility review and history under `ads.manage`. `GET/POST /advertising-preferences` reads and saves this browser's first-party preference. `GET /ads.txt` returns a single plain-text authorized record or an empty 404. AdSense reporting has no connected live route. [Provider contracts](ADS_MANAGEMENT.md)

## Phase 13.1 social integration (2026-12-05)

Existing authenticated social connection and callback routes now cover Instagram, LinkedIn, Threads and Pinterest. The eligible destination list can include a LinkedIn member ID or a Pinterest board ID. The X media path uses an independently enabled media.write grant. Official provider endpoints and receipt requirements are listed in [social automation](SOCIAL_AUTOMATION.md#provider-capabilities-and-authorization).

## Phase 13 social distribution (2026-12-05)

The authenticated Blade administration exposes GET /admin/social, /admin/social/settings and /admin/social/deliveries with a delivery detail route. PUT settings and POST connection, confirmation, Telegram verification, account actions and delivery actions require CSRF. Meta and X GET callbacks use one-use state and the same authenticated actor/session. Mutations use existing throttle/no-store/RBAC controls and sanitized responses. Provider endpoints and scopes are listed in [social distribution](SOCIAL_AUTOMATION.md#provider-capabilities-and-authorization).

## Phase 12.1 corrective scope (2026-12-05)

Admin routes: GET /admin/articles/{article}/validation and POST /admin/articles/{article}/validation/{analyze|assess|risk|advisory}. Research adds POST /admin/research/{research}/corrective/{extract|adjudicate|additional|attach|context}. Session, CSRF, throttles, confirmation, applicable revision/version and permissions are enforced. Risk endorsement also requires publication authority. No public API added.

## Phase 12 current implementation (2026-12-05)

Private /admin/automation routes (11 definitions; version/confirm required on applicable writes):

| Method/path | Contract |
|---|---|
| GET /settings; PUT /settings | Read/save private bounded configuration, optimistic version; settings.manage on save |
| POST /stop | Dedicated master OFF, independent of category/source validity |
| POST /start | UUID/category/language-scoped draft-only reservation |
| POST /tick | Scan due configured work; no bypass of master, budgets, live or publication gates |
| GET / | Paginated state-filtered history |
| GET /{automation} | Status, exact provenance links and actual operational history |
| POST /{automation}/{action} | advance, resume, cancel, reconcile; queued/in-flight/uncertain-state guards |
| GET /retention | Read-only anchor scenario preview; settings.manage |
| POST /retention/classify | Explicit exact-revision full-generation origin assessment |
| POST /retention/{case}/hold | Record a protected deletion review as POLICY HOLD; never deletes |

Normal HTML/JSON validation/authorization/state-conflict handling is retained. There is no public automation control API or destructive retention endpoint. News/CMS/public endpoints remain the existing verified paths.

Conditional Phase 12 independent implementation passes isolated QA. Phases 09–12 remain PARTIALLY COMPLETE for outstanding live/policy/production acceptance. No real API/source/image/R2 call, production automated publication, destructive retention, provisioning or Phase 13 work. **152 tests / 2564 assertions PASS**. Current readiness classifications, evidence and consolidated Phase09–12 dependency register: TESTING.md. Earlier current-status sections are historical and apply to their stated scopes.

<!-- phase12-end -->

## Phase 11 current implementation (2026-12-04)

All Phase 11 routes are private authenticated/no-cache admin routes, require active administrative access and ai.manage; writes require CSRF plus existing throttles. No new public research API exists.

| Method / admin path | Behavior |
|---|---|
| GET /research/sources, /research/sources/create | Paginated registry / approval form |
| POST /research/sources | Explicit source approval; no retrieval |
| GET /research/sources/{source}/edit; PUT /research/sources/{source} | Immutable feed identity, optimistic versioned approval update/disable |
| GET /research, /research/create | Status-filtered history / request form |
| POST /research | Reserve token/source quota and dispatch ID-only discovery job |
| GET /research/{research} | Evidence, provenance, claims, computed readiness, advisory operation history |
| POST /research/{research}/claims | Versioned human assessment, exact same-request evidence quotes |
| POST /research/{research}/claims/{claim}/retire | Retain retired assessment with audit reason |
| POST /research/{research}/cancel | Queued-only cancellation; reservation retained |
| POST /research/{research}/review | Explicit primary/secondary advisory request through existing gated AI Engine |
| POST /research/{research}/draft | Ready research to existing AI draft; additional Article-create permission |

Validation errors are normal form/JSON422; state/version conflicts409; permission403 (ineligible admin sessions follow existing logout/redirect policy). Provider failures remain sanitized. No browser-generated claim reference, copied URL, lifecycle field or model opinion may directly publish an article.

Owner-authorized independent Phase 11 implementation passes isolated QA; live AI/model/search/image/R2/cPanel requirements remain pending. Phase 09 and Phase 10 remain PARTIALLY COMPLETE. No paid request, provider-native web search, production publication, provisioning or Phase 12 work. Full regression: **135 tests / 2404 assertions PASS**. Current implementation/live/production classifications and consolidated dependency register: TESTING.md, Phase 11 report. Earlier phase sections are historical.

<!-- phase11-end -->

## Phase 10 implementation status (2026-12-04)

Twelve authenticated web routes now implement AI configuration and history under /admin/ai, existing active-account/session/no-cache middleware and ai.manage. GET providers, providers/create, providers/{provider}/edit; POST providers; PUT providers/{provider}; POST providers/{provider}/{test|models|default}; GET/POST generate; GET runs and runs/{run}; POST runs/{run}/draft and runs/{run}/cancel. All writes use admin-sensitive throttling, CSRF and appropriate confirmations. Generation/draft save also require the existing article create permission. No public AI proxy or unrestricted publish endpoint exists.

The API key is write-only and excluded from validation flashes; blank replacement preserves the existing encrypted key. Optimistic provider versions reject stale updates (409). External operations are opt-in and capability/gate checked. Safe application validation/operation errors use 422 JSON or form errors; raw provider exceptions never reach users. History stores actual state, not fabricated progress. Queued cancellation is supported; processing requests are not falsely represented as cancelled.

Acceptance: PARTIALLY COMPLETE pending authorized live provider/model tests and deferred image/R2 prerequisites. Current A–Q report: TESTING.md. Earlier sections are historical.

<!-- phase10-end -->

## Phase 09 implementation status (2026-12-04)

All media routes are session-authenticated web forms, under no.cache, active-account and media.manage middleware. No public upload/storage-key API was added.

| Method / path | Actual contract |
|---|---|
| GET /admin/media | Validated q/mime/visibility/page; 15-row pagination; allowlisted picker target |
| GET /admin/media/create; POST /admin/media | Private processed image upload; CSRF, UUID token, validated metadata |
| GET /admin/media/{media}/edit; PUT/PATCH /admin/media/{media} | Details / metadata, required lock version |
| GET /admin/media/{media}/preview | Authorized image stream, no-store/noindex/nosniff |
| POST /admin/media/{media}/replace | Image + lock version; new immutable keys; preserve media ID/history |
| POST /admin/media/{media}/actions/{action} | release or delete only; version + confirm=yes |
| GET /admin/media/storage | Safe config/processing status; additional settings.manage |
| POST /admin/media/storage/verify | Opt-in live synthetic object roundtrip/cleanup; additional settings.manage |
| POST /admin/media/reconcile | Report only; up to 20 records after validated ID cursor |

Uploads/metadata/replacement retain cms-writes 30/min; probe/reconciliation/release/delete retain admin-sensitive 10/min. Validation 422, stale version 409, denied 403, absent 404, CSRF 419, throttle 429; transport failures use sanitized form errors or safe 503. File paths, disk, visibility, uploader and variant descriptors cannot be submitted as trusted input. The preview parameter is a database ID.

Current acceptance: PARTIALLY COMPLETE until actual owner-approved R2/private-public/CDN verification. Evidence and pending matrix: TESTING.md, Phase 09 A–Q report. Earlier phase records below are historical.

## Phase 08 registered HTML contracts (2026-12-04)
There are 66 registered routes (63 excluding vendor routes), including the existing public/auth/settings routes. New named resources: `admin.articles.{index,create,store,edit,update}`, `admin.categories.{index,create,store,edit,update,destroy}`, `admin.pages.{index,create,store,edit,update}`. Updates accept PUT/PATCH; category deletion accepts DELETE. Authenticated `GET /admin/articles/{article}/preview` and `/admin/pages/{page}/preview` are private/noindex. `POST /admin/articles/{article}/actions/{action}` accepts only submit, verify, reject, approve, schedule, cancel-schedule, publish, withdraw, delete; page actions accept publish, archive, delete. HTML form success redirects, invalid input returns field errors (JSON 422), unauthorized access 403, stale revision 409, guest login redirect (JSON 401). Writes are throttled at 30/min per eligible actor/IP; sensitive editorial actions retain the existing 10/min limiter. CSRF is preserved. `/pages/{slug}` is the public published custom-page route. No CMS JSON API, public draft URL, upload API or external integration was added. Route evidence: `storage/app/phase08/routes.json`; tests: `TESTING.md`.

Laravel web routes and session-authenticated admin forms are preferred; JSON endpoints only where needed. The following route names are proposed contracts, not existing APIs. Implement named routes, correct HTTP verbs, validation and policies.

| Operation | Proposed route / method | Contract |
|---|---|---|
| Public article/page/list | GET named public routes | Published revision only, correct status and canonical |
| Search | GET /search | q validated, bounded pagination, escaped output |
| Admin pages | GET/POST /admin/pages; PATCH /admin/pages/{id} | Authorized editor, validated structured fields |
| Preview/publish page | GET protected preview; POST publish | Noindex/private preview, atomic revision publish |
| Admin article CRUD | GET/POST /admin/articles; PATCH /admin/articles/{id} | Authorized actor, draft fields, optimistic conflict check |
| Verify/schedule/publish | POST article action routes | Verify state, permissions, evidence, idempotency |
| Media | POST /admin/media | Valid file/size/MIME, returns reference; no public private object |
| AI run | POST /admin/ai/runs; GET job status | Authorized, queued, correlation ID; no raw token |
| Social account/test/retry | POST named admin action routes | Authorized test or retry; deduplication and audit |
| Ads/settings | PATCH named admin setting routes | Typed schema and permission, cache invalidation |

## Response conventions
HTML forms redirect with session flash and field errors. JSON success includes `data` and request/correlation ID when useful; accepted async actions use 202 and a safe status identifier. Validation 422, unauthenticated 401 or login redirect as appropriate, forbidden 403, missing 404, stale revision/conflict 409, rate limit 429, service unavailable 503. No detailed stack or token exposure. Protect sessions with CSRF; no cross-origin exposure unless required and allowlisted.

## External boundaries
AI and social APIs are server-side adapters with verified vendor contracts, bounded timeouts, explicit retry classification and encrypted credentials. R2 uses supported S3-compatible integration. No invented endpoints or provider methods. OAuth callbacks require state verification, exact redirect URI and safe token storage; verify webhook signature/replay if used. Validate and restrict source/remote URL fetching against SSRF. Provider response schema must be checked before storing or acting on it.

## Contract tests
Verify method, payload, field errors, authentication, authorization, limits, status codes, idempotency, timeouts, malformed responses and version compatibility. Redact credentials from fixtures. Mock external calls for deterministic tests; run separate approved sandbox integration tests. No production external calls solely for QA.

## Phase 02 & 03 schema validation and API foundation (2026-12-04)
- Foundational server-side validation rulesets aligned to database constraints are implemented in `app/Support/SchemaRules.php` alongside backed PHP enums in `app/Enums/*`.
- Initial REST endpoint `GET /api/v1/system/status` (`api.v1.system.status`) uses `ResolveSystemStatusRequest`, `ApiResponse` (`success`, `message`, `data`/`errors`, `request_id`), `throttle:api-public` (`60/min`), `PreventPrivateResponseCaching`, and global `AssignRequestCorrelationId` + `AttachSecurityHeaders`.
- Unified JSON error rendering in `bootstrap/app.php` handles `401`, `403`, `404`, `405`, `409` (`DomainConflictException`), `422`, `429`, `500`, and `503` without leaking SQL, file paths, or stack traces when `APP_DEBUG=false`.

## Phase 04 authenticated web & admin route contracts (2026-12-04)
- Registered `routes/admin.php`: `GET/POST /admin/login` (`throttle:admin-login`), `POST /admin/logout` (`auth`, CSRF), `GET /admin` (`auth`, `authenticate.session`, `admin.active`, `no.cache`), `GET/PUT /admin/security/password` (`throttle:admin-sensitive`), `GET /admin/security/permissions` (`can:settings.manage`), and config-gated `/admin/forgot-password` / `/admin/reset-password*` (`404` when `AUTH_ADMIN_RECOVERY_ENABLED=false`). Unauthenticated JSON requests to protected admin routes return `401`; unauthorized requests return `403`. CMS `/admin/pages`, `/admin/articles`, and `/api/v1/admin/settings` endpoints remain `404` until Phases 07–08.

## Phase 06 public HTML routes (2026-12-04)
These are server-rendered HTML routes, not new JSON APIs. Names: `home`, `search.index` (`GET /search`, `q` max 120, `page` 1–1000, `throttle:search` 30/min, validation failure 422), `categories.show`, `news.show`, `stories.index`, `latest-news.index`, `all-news.index`, `blog.index`, `blog.show`, `pages.faq`, `pages.about`, `pages.contact`, `pages.editorial-policy`, `pages.corrections`, `pages.privacy-policy`, `pages.terms`, `locale.switch` (`POST /locale`). Missing or ineligible content returns 404. No public write API was added.

## Phase 07 admin HTML settings routes (2026-12-04)
`php artisan route:list` reports 45 routes. New authenticated HTML routes, all behind `can:settings.manage` and `no.cache`: `GET/PUT admin/settings/branding`, `GET/POST admin/settings/navigation`, `GET/PUT/DELETE admin/settings/navigation/{navigationItem}`, `GET admin/settings/navigation/{navigationItem}/edit`, `GET/PUT admin/settings/homepage`, `GET/PUT admin/settings/footer`, `GET/PUT admin/settings/seo`. Mutations also use `throttle:admin-sensitive`. There is still no JSON settings API and no `/admin/news`, `/admin/analytics`, or `/admin/ai` route. Password recovery routes stay registered and return 404 while `AUTH_ADMIN_RECOVERY_ENABLED` is false.
