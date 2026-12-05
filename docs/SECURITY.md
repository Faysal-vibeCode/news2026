# Security, Privacy & Trust Boundaries

Phase 22.2 preserves mutation CSRF/RBAC and binds workspace runs to the initiating user, current article revision and approved model. Provider preferences and source text stay within bounded untrusted inputs. The editor renders AI results as text, rejects mismatched source/platform URLs, preserves private fixture media and uses no live image generation. Full AI output is editorial evidence to review, and publication depends on persisted human decisions. [Security and regression evidence](TESTING.md#phase-222-ai-news-editor-and-site-controls)

Phase 22.2 configures `__Host-newsroom_session` for new HTTPS staging installations through the packaged environment template. The existing environment can retain its session name until an approved cutover. The reference footer action uses the existing admin RBAC, CSRF, write throttle and audit trail. The account list requires the owner-only `users.manage` gate and omits email addresses. The ASVS V3.3.3 host cookie check on cPanel and the other applicable security or owner gaps remain open. [Phase 22.2 evidence](TESTING.md#phase-222-completeness-audit-and-footer-corrections)

Phase 22.1 reverified the release manifest and the credential-free staging template. Actual hosting, private-origin access controls, production-SAPI cookie and cache behavior and Cloudflare egress and proxy configuration await the approved target. Privileged MFA and recovery, the applicable ASVS gaps and production access policy remain release gates. [Phase 22.1 preflight](DEPLOYMENT.md#phase-221-read-only-host-preflight-and-staging-acceptance) · [Current evidence](TESTING.md#phase-221-host-preflight-and-staging-acceptance)

Phase 22 reran application security regression and dependency diagnostics on the release toolchain. The packaged configuration uses an HTTPS staging origin, encrypted sessions, secure cookies and disabled provider switches. Restricted staging access, real TLS and proxy trust, cache bypass, privileged MFA and unresolved ASVS controls require their existing target verification or owner decisions. [Phase 22 evidence](TESTING.md#phase-22-deployment-preparation-and-rehearsal)

Phase 21.1 identified a release-toolchain risk in the local Composer 2.8.12 binary. `composer diagnose` reported 11 bundled advisories, including five high severity. The project lock audit was clear. The separately verified Composer 2.11.3 PHAR passed tool and project checks. Provision a verified patched Composer for cPanel installation and release jobs. Public security acceptance also retains the ASVS, privileged MFA and host gates below. [Composer release notes](https://getcomposer.org/changelog/2.11.3) · [Phase 21.1 evidence](TESTING.md#phase-211-final-system-acceptance)

Phase 21 repeated the defensive regression and verified generic, private browser responses for induced 500 and 503 failures on an existing route. Development records and the application key matched before and after. ASVS gaps, privileged MFA and host security acceptance remain open. [Phase 21 results](TESTING.md#phase-21-system-verification-and-release-gate)

## Phase 20.1 comprehensive security coverage & verification (2026-12-05)

Phase 20.1 completes full OWASP ASVS `5.0.0` L1/L2 traceability (`253` controls, `0` unreviewed `NOT RUN`), expanded authorization/input/supply-chain/secret audits, concurrency & isolated multi-table recovery drills, Chromium Playwright verification, and six targeted security hardening improvements (`P20.1-F01`–`F06`) without modifying approved database schemas, `APP_KEY`, `news_app_dev`, or live activation gates. [Phase 20.1 verification evidence](TESTING.md#phase-201-security-coverage-completion-2026-12-05)

### Phase 20.1 hardening controls (`P20.1-F01`–`F06`)

- **`P20.1-F01` Global baseline Content-Security-Policy & clickjacking defense:** `AttachSecurityHeaders` attaches a global CSP (`default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:` + validated HTTPS non-`.r2.dev` `r2_public` origin when configured; `object-src 'none'`; `frame-src 'self'` on `admin*` else `'none'`; `base-uri 'none'`; `form-action` `'self'` or explicit 6 OAuth hosts on `admin.social.*`; `frame-ancestors 'self'`) on all HTTP responses without overriding existing stricter route ad policies.
- **`P20.1-F02` Error & unmatched route cache suppression:** `AttachSecurityHeaders` enforces `Cache-Control: no-store, no-cache, must-revalidate, private`, `Pragma: no-cache`, and `X-Robots-Tag: noindex, nofollow` across `/admin*`, `/api/*`, `/advertising-preferences*`, and all HTTP error responses (`>= 400`, including unmatched `/admin/*` 404s).
- **`P20.1-F03` Authorization denial logging & secret redaction expansion:** `bootstrap/app.php` logs structured `Log::warning('Authorization denied.', ...)` events with CR/LF-sanitized path, `correlation_id`, `actor_id`, `route`, `method`, and `ip` for every HTTP 403 / `AuthorizationException`; `$exceptions->dontFlash(...)` excludes `'credentials'`, `'verifier'`, `'client_secret'`, `'app_secret'`, `'access_token'`, `'refresh_token'`, and `'private_key'`; and `AuditLogService` extends recursive masking with `'credential'`, `'verifier'`, and `'private_key'`.
- **`P20.1-F04` Outbound transport & redirect strictness:** `AdSenseTransport` explicitly enforces `'verify' => true`, `'proxy' => ''`, streaming progress/header bounds, and a hard `1 MiB` (`1048576` byte) response cap; `RedirectTarget` rejects protocol-relative `//...`, userinfo (`user:pass@`), and scheme/port mismatches against `config('app.url')`.
- **`P20.1-F05` Non-executable upload surface (`storage/app/public/.htaccess`):** Added `Options -Indexes` and `<FilesMatch>` denial for executable/scriptable types (`.php*`, `.phtml`, `.phar`, `.pl`, `.py`, `.cgi`, `.sh`, `.exe`, `.html?`, `.xhtml`, `.svg`); live Apache enforcement requires production deployment verification.
- **`P20.1-F06` Anti-oracle middleware priority ordering:** `bootstrap/app.php` sets explicit `$middleware->priority([...])` placing `EnsureActiveAdminAccess` and `Authorize` ahead of `SubstituteBindings`, ensuring unauthorized probes to nonexistent resource IDs return `403 Forbidden` rather than leaking `404` vs `403` ID-existence signals.

### OWASP ASVS `5.0.0` (L1/L2) summary & open gap register

All `253` L1/L2 requirements were mapped in the private Phase 20.1 worksheet (`storage/app/phase20_1/asvs-5.0.0-phase20.1-evidence.csv`) with zero `NOT RUN` rows: `133` `PASS — IMPLEMENTED AND VERIFIED`, `68` `NOT APPLICABLE — JUSTIFIED` (unused LDAP, LaTeX, JNDI, Memcached, unmanaged C/C++, GraphQL, WebSocket, archives, PSTN/SMS, federated IdP SSO, multi-tenancy, JWT/SAML server tokens, OAuth AS/RS/OP, custom asymmetric keys, mTLS, internal HTTP services, and WebRTC), `29` `PARTIAL`, `9` `GAP — OPEN`, `6` `BLOCKED — EXTERNAL DEPENDENCY` (`V3.4.1`, `V12.1.1`, `V12.1.2`, `V12.2.1`, `V12.2.2`, `V16.4.3`), `1` `DEVIATION — APPROVED PHASE 04 POLICY` (`V6.2.5` character composition rule), and `7` `BLOCKED — OWNER DECISION` (`V6.3.3`, `V6.4.4`, `V6.5.1`–`V6.5.5` privileged MFA). Open codebase/design gaps recorded for owner prioritization: `__Host-` session cookie prefix after HTTPS-only cutover (`V3.3.3`), optional external upload AV scanner (`V5.4.3`), context password dictionary and top-3000 / breached password checks (`V6.1.2`, `V6.2.4`, `V6.2.11`, `V6.2.12`), explicit concurrent session limits (`V7.1.2`), absolute hard session lifetime independent of idle timeout (`V7.3.2`), and user active session inventory/revocation UI (`V7.5.2`).

### Security inventories, upload policy & remediation SLA

- **Cryptographic inventory (`V11.1.2`):** Application secret encryption uses `APP_KEY` (`AES-256-CBC` with `HMAC-SHA256` Encrypt-then-MAC via Laravel `Encrypter`, `#[Hidden]` + `'encrypted:array'` casts on `ai_providers.encrypted_credentials`, `ai_runs.request_payload`, `social_accounts.encrypted_credentials`, `social_oauth_attempts.encrypted_verifier/encrypted_destinations`, and `adsense_connections.credentials`); password hashing uses `bcrypt` cost `12` (`BCRYPT_ROUNDS=12`, `rehash_on_login=true`, `<= 72` byte cap preventing silent truncation); integrity digests and token/state hashes use `SHA-256` (`hash('sha256', ...)`); CSPRNG secrets use `random_bytes()` / `Str::random(40)` (`>= 128` bits). `APP_KEY` is excluded from Git and rotation requires planned maintenance re-encryption of `encrypted:array` columns.
- **Logging & audit inventory (`V16.1.1`):** Structured audit history writes append-only records in MySQL `audit_logs` (UTC timestamps, `actor_id`, `action`, `correlation_id`, IP, sanitized JSON summary) alongside Laravel `logging.php` channels (`stack`/`daily`/`single`, `storage/logs/`) emitting UTC warnings/errors including HTTP `403` authorization denials and sanitized external transport failure categories. Off-host log shipping (`V16.4.3`) and OS file ACL hardening (`0640`/`0600`) belong to live cPanel operations.
- **Media upload policy (`V5.1.1`):** Only PNG, JPEG, and WebP images up to `2048 KB`, `8000 px` max dimension, and `8,000,000` max pixels are accepted (`config/media.php`), verified by `finfo` + `getimagesize`, decoded and re-encoded via GD (`processing_memory_mb=160`) to strip EXIF/polyglot payloads, stored with generated random keys outside web execution paths (`storage/app/public/.htaccess` + R2 private/public bucket separation). SVG and archives are rejected.
- **Dependency remediation SLA (`V15.1.1`):** Composer (`composer.lock`, `composer audit --locked`) and npm (`package-lock.json`, `npm audit`) lockfiles must remain pinned with zero third-party CDNs (`public/assets/vendor/*` checksum-matched against `node_modules`). Recommended operational SLAs: Critical advisories within `48 hours`, High within `7 days`, Medium within `30 days`, Low in scheduled monthly patch releases.

### Privileged MFA architecture & rollout recommendation (`V6.3.3` — proposal pending owner authorization)

Privileged MFA is **not enabled or altered** in code without explicit owner UI/workflow authorization. Before granting live production security acceptance, the following architecture is recommended:
1. **Scope & methods:** Mandatory phishing-resistant WebAuthn/FIDO2 passkey or RFC 6238 TOTP (30-second step, CSPRNG `>= 128`-bit encrypted seed per account via `APP_KEY`) for `owner`, `admin`, and `articles.publish` roles; SMS/PSTN OTP excluded (`V6.6.1`).
2. **Storage & single-use protections:** Per-user MFA factor credentials encrypted at rest (`#[Hidden]`), server-side replay tracking rejecting repeated TOTP codes within valid time windows (`V6.5.1`), and `8`–`10` single-use CSPRNG backup recovery codes hashed with bcrypt (`>= 20`–`64` bits entropy, `V6.5.2`).
3. **Session & middleware enforcement:** Gate `EnsureActiveAdminAccess` on verified `session('auth.mfa_verified_at')` for enrolled privileged users, preserve `/admin/security/mfa/*` enrollment/challenge routes after password login regeneration, require fresh password + MFA verification to change auth attributes (`V7.5.1`), and ensure password recovery (`V6.4.3`) never disables or bypasses enrolled MFA factors (`V6.4.4`).
4. **Phased rollout:** Phase A (`owner` accounts + admin UI challenge screen), Phase B (`admin`/publisher enforcement + audit events `auth.mfa_enrolled`/`auth.mfa_failed`/`auth.mfa_recovery_used`), Phase C (optional enforcement across `editor` accounts before live cutover).

## Phase 20 defensive security audit

The Phase 20 change set keeps the existing session authentication, authorization, editorial and provider activation model. It tightens recovery-token handling, same-origin API policy, early private-response caching and production defaults. The notes below record source-reviewed controls and sampled evidence. Operational acceptance and the applicable ASVS Level 2 criteria remain open. [Verification, findings and acceptance](TESTING.md#phase-20-security-audit-and-verification)

### Assets and trust boundaries

| STRIDE concern | Boundary and protected assets | Current control and evidence | Residual risk |
|---|---|---|---|
| Spoofing | Browser to Laravel. Admin sessions, account identities and recovery grants | Session regeneration, active-account/role checks, CSRF, login throttles, one-time reset broker, hardened cookie flags. Guest/editor/owner retested. | Privileged MFA and live recovery transport are approval-dependent. |
| Tampering | Laravel to MySQL and workers. Revisions, approvals and publication events | Form Requests, Gates/Policies, version checks, transaction locks and unique event identities. Isolated scheduler and queue run stopped for human review. | Host cache locking, concurrent recovery and privileged database operations need host evidence. |
| Repudiation | User or worker to audit trails and logs. Account, OAuth, editorial and delivery actions | Actor-scoped logs, UUID correlation and recursive redaction on structured audit changes. | Verify authorization failure coverage, tamper-resistant export and alert delivery. |
| Information disclosure | Browser to app/cache and app to object storage. Unpublished material, session data, evidence, credentials and backups | Public-only projections, private response cache control, hidden encrypted provider fields, managed private media authorization and token-safe recovery responses. | Verify origin logs, backup ACLs, CDN bypass and segregated bucket policy on target infrastructure. |
| Denial of service | Web request, feed response or provider response to PHP worker | Rate limits, upload byte/dimension budgets, bounded transport and queue reservations. Two isolated processes reserved one run. | Verify worker limits, proxy rate limits and bounded recovery on the production host. |
| Elevation of privilege | Admin roles, integration grants, provider responses and external model output | Explicit function permissions, verified resource/state checks, account- and session-bound OAuth, output validation and human publication approval. | Complete resource/role matrix, grant verification, MFA and residual prompt-injection risk. |

### Incident response and recovery

1. Record an incident ID, UTC timestamps, affected operations and the operators handling the incident. Preserve restricted evidence and avoid copying tokens, session cookies or connection strings into reports.
2. Disable the affected provider or automated workflow through its existing gate. Preserve editorial approval and the D09 destructive-retention hold. Capture the application revision and relevant audit IDs.
3. Establish which credentials or records were affected. Revoke and reissue affected provider credentials through approved account procedures. For APP_KEY exposure, inventory encrypted fields and session impact before a separately authorized rotation and recovery rehearsal.
4. Recover on an isolated target first. Verify backup integrity, access permissions, schema, foreign keys, representative encrypted-data access and data fingerprints before promoting recovery. Keep recovery artifacts encrypted and separate from the active server.
5. Confirm that provider gates, sessions, queue outcomes, publication records and cache behavior match the approved recovery state. Obtain sign-off before resuming live operations.

Phase 19 keeps the existing CSRF, RBAC, private preview and consent checks. The media picker also requires same origin, the current frame and the field associated with the opener before accepting a selection. Session-expiry pages provide recovery text without exposing internal errors. [Security and keyboard checks](TESTING.md#phase-19-responsive-and-accessibility-verification)

Phase 18.1 retires the fixed fallback generation. A late fill of an obsolete bundle stays inaccessible after marker eviction. Gzip is scoped to the static CSS and JavaScript directory so that authenticated or personalized HTML is outside the new filter. [Eviction and response verification](TESTING.md#phase-181-targeted-performance-validation)

Phase 18 caches only filtered public chrome. A delayed cache fill in a retired generation cannot overwrite the generation readers use after a committed change. Article visibility, previews, user sessions, CSRF, advertising consent, and crawler controls retain their existing protections. [Cache design and production bypass](DEPLOYMENT.md#phase-18-production-performance-readiness)

Phase 17.1 verifies production News XML fails closed for a non-HTTPS configured origin and excludes unroutable stored paths. Protected previews, unpublished data and private source evidence retain their visibility boundaries. D09 execution and D10 crawler choices remain gated. [Security regression](TESTING.md#phase-171-news-discover-and-international-seo-audit)

Phase 16 public source output excludes unverified rows, private application destinations and credential-bearing links. The public projection selects the source URL and label rather than internal evidence. Quality checks use local CMS lookups and execute inside the authorized revision screen. [Phase 16 security evidence](TESTING.md#phase-16-advanced-search-and-editorial-quality)

## Phase 15 crawler and redirect controls

Phase 15.1 rejects a different production Host with HTTP 400 and excludes forwarded authority from trusted request headers. The language return validates the configured scheme, hostname and port before resolving a safe public path. Private CMS, evidence, media and provider credentials remain outside discovery output. [Audit evidence](TESTING.md#phase-151-technical-seo-completeness-audit)

Public metadata uses the configured canonical origin rather than request host headers. Private previews omit structured data and retain noindex/no-store. Article and translation eligibility protect XML/RSS output. Redirects validate the scheme-free path and same-language published target and stop before following a chain. Existing settings permissions, CSRF, throttling and audit logging govern redirect writes. D09 removal and HTTP 410 remain disabled. [Technical SEO](SEO.md#phase-15-technical-seo)

## Phase 14.2 recovery and activation controls

The restricted development backup was restored into a separate loopback MySQL instance with foreign-key checks enabled. Record fingerprints and relationships matched and the existing application key was preserved. Isolated regression exercised RBAC and CSRF, deny-by-default CMP, scoped script CSP, session-bound OAuth, hidden encrypted reporting credentials and bounded synchronization. Live privacy policy, Google CMP deployment, production CSP resource origins and hosting verification remain open. [Local evidence and outstanding dependencies](TESTING.md#phase-142-development-synchronization-and-handover)

## Phase 14.1 provider and OAuth controls

Google rendering requires an authorized origin, publisher, placement, CMP decision and explicit CSP configuration. The public nonce policy is scoped to eligible pages. Reporting uses administrator- and session-bound hashed state, single-use attempts, optional S256 PKCE enabled by default, scope validation, encrypted tokens, owner-scoped reports and credential-free audit history. The reporting client uses fixed TLS endpoints with redirects disabled. [Security boundaries](ADS_MANAGEMENT.md#phase-141-serving-and-reporting)

## Advertising controls

Advertising authorization precedes campaign and article lookup. Admin and preference routes apply CSRF, write throttles and same-origin script CSP. AdSense code is imported as validated identifiers, with raw input excluded from flashed forms and audit logs. Creative URLs originate from approved media and sponsor destinations are browser-only links. Consent-dependent HTML is private and no-store. Google consent, provider CSP and reporting credentials require a separate live integration review. [Security and consent detail](ADS_MANAGEMENT.md#media-and-code-safety)

## Phase 13.1 social integration (2026-12-05)

Priority provider OAuth grants retain purpose-specific scopes, encrypted staged choices, session-bound single-use state and explicit destination confirmation. Auth endpoints and API endpoints are pinned separately where required. Provider-returned pagination URLs are ignored. X reads image bytes only from the configured managed public disk under a validated key, size, checksum and decoded MIME. Unknown final post outcomes cannot be resent automatically.

## Phase 13 social distribution (2026-12-05)

Social authorization requires existing admin session, active RBAC and CSRF. State is consumed once and bound to actor, session, provider and redirect. X uses PKCE S256. Stored grants and transient staged selections use APP_KEY encryption. Fixed HTTPS provider hosts use validated public DNS, TLS verification, pinned IP, bounded responses and disabled redirects. Only sanitized receipt/status fields reach delivery history. Public profile URLs have independent validation. See the [security evidence](TESTING.md#n-security).

## Phase 12.2 targeted hardening (2026-12-05)

Duplicate lookup binds opaque digest keys as SQL parameters and stores a derived index only. No network call is made by contextual fact or duplicate comparisons. Existing roles, confirmation, CSRF, rate limits, fingerprint checks, literal safeguards, revision gates and publication-event uniqueness remain authoritative.

## Phase 12.1 corrective scope (2026-12-05)

Provider endpoint, credential encryption, live transport and source/SSRF restrictions remain authoritative. Source text and model output are untrusted. Validation rejects fabricated references, stale evidence, incomplete assessment, unresolved findings and unauthorized review. Pending advisories pause publication. Private audit records retain human findings. Backup and recovery evidence for destructive retention remains pending.

## Phase 12 current implementation (2026-12-05)

Automation configuration requires ai.manage + settings.manage; draft creation additionally requires Article-create, approved mode requires articles.publish, and publication rechecks the exact article policy. Principal roles/status and human verification/approval permissions are revalidated. CSRF, no-cache admin sessions, optimistic versions, allowlisted modes/timezones/active scope IDs and existing write throttles remain. No API key, live-enable flag, arbitrary cron expression, shell command, custom endpoint, deletion-enable or review-bypass input is accepted.

Master OFF and linked child-job guards stop new remote stages, while preserving uncertain in-flight outcomes. Source/provider encryption, quotas, endpoint/SSRF protection, fingerprints and one-attempt contracts are unchanged. Unique automation jobs use a shared cache key and DB run-state locks; no duplicate expensive operation is inferred from queue delivery. Publication is hard restricted to an isolated test-only gate in this phase. Destructive retention has no executor; config flags remain false, and protected deletion review only creates an audited policy_hold. Audit/snapshot/operational histories exclude credentials/raw upstream exceptions. Fully killed workers may need reconciliation; configuration timeout checks are not proof of OS kill behavior.

Conditional Phase 12 independent implementation passes isolated QA. Phases 09–12 remain PARTIALLY COMPLETE for outstanding live/policy/production acceptance. No real API/source/image/R2 call, production automated publication, destructive retention, provisioning or Phase 13 work. **152 tests / 2564 assertions PASS**. Current readiness classifications, evidence and consolidated Phase09–12 dependency register: TESTING.md. Earlier current-status sections are historical and apply to their stated scopes.

<!-- phase12-end -->

## Phase 11 current implementation (2026-12-04)

Public source retrieval has a separate RESEARCH_RETRIEVAL_ENABLED flag default false. No source is pre-approved in development. Each approved feed must be HTTPS, no user-info/common credential query keys/control bytes/private-IP literal/custom port/dot segments, exact registry host; tracking parameters/fragments normalize without fetching. All A/AAAA answers must pass public-address validation. TLS verifies the original host while cURL pins a validated IP; proxies, cookies and redirects are disabled. Shared/transition/documentation/private/reserved IP ranges are rejected. DNS is validated and pinned separately for robots/feed requests, preventing a second uncontrolled DNS resolution. Tests inspect pinned options using synthetic DNS/HTTP; live network acceptance is not implied.

Robots is fetched first (404 means no file); applicable Disallow wins conservatively, crawl-delay/request-rate require manual handling and block this retriever. 403/429, redirects, bad MIME, oversized responses or failed robots access fail closed with no retry. Limits: 64KiB robots, 512KiB feed, 15-second requests, four feeds, 30 entries per feed, 6,000 XML elements; UTF-8 only, DTD/entities prohibited, external resolution/substitution off, LIBXML_NONET, no executable HTML. Plain summaries strip script/style/iframe/object/svg/form content. Article/enclosure URLs are never followed.

Inputs/source text/model replies remain untrusted. Exact same-request quotation/ID checks, strict JSON, advisory-only AI verdicts and manual CMS controls prevent unsupported output from obtaining automatic verified/published state. Review payloads exclude internal rights/approval notes and audit metadata; at most eight linked excerpts / 49,152 JSON bytes. No universal prompt-injection/semantic truth or zero-retention guarantee is claimed. Source approval is administrative attestation, not automated legal compliance. Permissions reuse ai.manage; drafting also requires existing Article create permission. HTML state conflicts now render escaped 409 pages.

Owner-authorized independent Phase 11 implementation passes isolated QA; live AI/model/search/image/R2/cPanel requirements remain pending. Phase 09 and Phase 10 remain PARTIALLY COMPLETE. No paid request, provider-native web search, production publication, provisioning or Phase 12 work. Full regression: **135 tests / 2404 assertions PASS**. Current implementation/live/production classifications and consolidated dependency register: TESTING.md, Phase 11 report. Earlier phase sections are historical.

<!-- phase11-end -->

## Phase 10 implementation status (2026-12-04)

Provider keys use the existing Laravel encrypted:array cast, are hidden from serialization, excluded from old-input flashes, never rendered/decrypted into password inputs, and resolved only at execution. APP_KEY was not changed; encrypted data requires secure key backup/rotation planning. DB configuration is the only key source; no environment-key fallback or consumer-session authentication exists. AI_LIVE_REQUESTS_ENABLED defaults false; isolated test transport additionally requires local/testing and exactly news_app_test.

Only the exact five approved HTTPS endpoint bases are accepted. Custom/self-hosted endpoints, user info, alternate paths/ports and unknown providers are rejected. Real calls resolve public A/AAAA addresses, reject private/reserved/mapped destinations, pin a validated IP through cURL, retain TLS hostname verification, disable proxies/redirects, bound connect/request/body size and normalize errors without original exception chains. No source/image URL importing occurs. No model gets a tool, application secret or executable operation. Schema/length/language/category/source IDs/URLs are validated, generated body is plaintext escaped into existing CMS paragraphs, and permission/version checks are enforced server-side.

Daily reservations/concurrency lock the provider row, request tokens deduplicate and run locks prevent repeated worker execution. Timeout/worker failure preserves uncertainty, consumes reservation and never silently retries. Account privacy/retention and provider invoices are unverified; store=false is not a zero-retention assertion. HTTP mocks test application behavior, not DNS-rebinding behavior against a live vendor.

Acceptance: PARTIALLY COMPLETE pending authorized live provider/model tests and deferred image/R2 prerequisites. Current A–Q report: TESTING.md. Earlier sections are historical.

<!-- phase10-end -->

## Phase 09 implementation status (2026-12-04)

Phase 09 uses environment-managed R2 S3 credentials, not a Cloudflare global/REST API token. .env was not changed; .env.example contains blank placeholders only. Explicit key/secret/bucket/endpoint requirements prevent accidental SDK credential-chain discovery. Endpoint must be the HTTPS R2 account endpoint; no user-info/query/fragment/custom port or arbitrary host. Tests clear inherited R2/AWS storage configuration and use news_app_test. No secret is rendered or embedded in frontend assets.

Uploads accept real JPEG/PNG/WebP/AVIF only: Fileinfo + extension + image header + real decode, max 2048 KiB, max 8M pixels/8000 dimension and memory budget before decode. Executable/double extensions, SVG, corrupt images and submitted paths are rejected. Re-encoding strips EXIF/GPS and appended payloads. JPEG orientation is corrected; transparency and aspect ratio are preserved. Server-generated UUID keys contain no user filename or personal data. No raw original is public.

Privacy is a bucket boundary, never an ACL or an unguessable key. Owner must confirm the private bucket has no public custom domain/r2.dev access; public derivatives use a different bucket and approved HTTPS custom domain. Private previews stream through authenticated authorization with private/no-store; no signed-URL feature was added. Public release requires explicit rights review and alt text. Existing and retained content/settings/ad references block deletion; optimistic versions/locks and in-progress state protect concurrent association/deletion. Replacement preserves previous URLs. Public cached copies may survive object deletion until expiry/provider purge; urgent takedown needs an authorized Cloudflare purge. No blanket bucket deletion or automatic retention exists.

Object writes verify size and downloaded SHA256 (ETag is not assumed to be MD5). Known-new-object compensation runs after storage/DB failure. Failed compensation writes a private cleanup ledger, surfaced by report-only reconciliation. Remote unknown-orphan discovery remains an operator/live-environment dependency. Full image codec security/virus scanning and worldwide private-boundary testing are not claimed.

Current acceptance: PARTIALLY COMPLETE until actual owner-approved R2/private-public/CDN verification. Evidence and pending matrix: TESTING.md, Phase 09 A–Q report. Earlier phase records below are historical.

## Phase 08 CMS security (2026-12-04)
Every CMS route uses existing authentication, password session pinning, fresh account eligibility, Gates/Policies and private-cache middleware. Form Requests allowlist data and prohibit ordinary article publication/verification timestamps and page template/mandatory flags. Services reauthorize under row locks and compare current revision tokens; stale writes fail with 409. Multi-row revision/source/publication/audit changes use transactions. Category deletion is blocked when referenced; published content is retained. Review/publish checks validate media rights/accessibility and alt text. HTTPS source URLs are stored as attribution; no network fetch occurs, so source entry cannot initiate SSRF.

The former regex-only rich-text sanitizer was replaced with a DOM parser and explicit tag/attribute reconstruction. Event/style/unknown attributes do not survive; script/form/iframe/SVG/MathML containers are discarded. Links permit validated HTTP(S) or safe relative paths only, rejecting encoded/control-character/unsafe-scheme variants. Sanitization occurs before save and again before public render. Blade still escapes plain fields. Preview bodies come from authorized stored revisions; internal source evidence/review reports stay out of public presentation. Private/API responses now also send `X-Robots-Tag: noindex, nofollow`. CMS writes use a 30/min actor/IP limit; editorial actions retain 10/min. Real browser-session CSRF rejection returned 419. No credential, middleware bypass, dependency or role grant was added. Evidence and actual limitations are in `TESTING.md`.

## Security controls
| Threat | Required control | Verification |
|---|---|---|
| Unauthorized admin or object access | Session auth, policies/gates per resource, least privilege | Guest, wrong role, ID tampering tests |
| Credential theft | Strong password hashing, secure cookies, login rate limit, masked/encrypted provider tokens, rotation | Config/response/log review |
| CSRF and unsafe methods | CSRF middleware, correct HTTP verbs, same-site cookies | Forged request rejected |
| XSS / stored injection | Blade escaping, allowlist sanitizer for rich text, safe URLs, JSON-LD escaping, restricted config | Stored/reflected payload tests |
| SQL injection | Parameter binding, validated filters/sorts, Eloquent | Malicious input and code review |
| SSRF | Allowlisted/validated HTTPS source fetches, block private/link-local/reserved addresses, validate every redirect and DNS resolution, bounded download | Internal target/redirect/rebinding cases |
| Unsafe media | MIME/signature/size/dimension validation, safe object keys, reject executable and unsafe SVG, private staging | Malformed and oversized uploads |
| Prompt injection | Treat external content as data; constrained output; independent evidence and approval | Adversarial source test |
| Duplicate/unauthorized publishing | State machine, transaction, unique keys, audit log | Concurrency, retry and rollback tests |
| Private cache leakage | Bypass admin, preview, auth/consent variants; correct cache rules | Cross-user and draft leakage tests |

## Runtime and secrets
Expose only Laravel public/ as web document root. Keep .env, vendor, storage internals, backups and .git private; APP_DEBUG=false in production. Keep APP_KEY stable and protected; never regenerate during normal deploy. Least-privilege database and R2 credentials; avoid root permissions or 777. Never place AI/social keys in Blade/JS, logs or git. Use HTTPS, Secure/HttpOnly cookies and appropriate SameSite settings. Set compatible CSP (allowlist approved ad origins), HSTS only after verifying HTTPS, nosniff and frame protections. Test headers and external script compatibility. Redact logs and audit sensitive changes.

## Privacy and legal content
Inventory actual data, cookies, logs, vendors, retention, consent and deletion/correction channels. Do not collect unnecessary personal data. Legal text must reflect actual practices and jurisdiction; owner/legal review before publish. If international consent/privacy obligations apply, implement approved mechanism before nonessential tracking. Legal pages are editable only by authorized roles; changes audited and previewed. No unrestricted page builder, shell access, raw script snippets or secret exposure through admin.

## Incident and regression
Use dependency audits, least-privilege access review and controlled vulnerability tests on staging. On security defect, reproduce safely, isolate affected path, fix root cause, add regression, rotate compromised credentials as authorized and verify recovery. Do not perform unauthorized attacks on external systems. Critical/high unresolved issues block launch. Reference: https://laravel.com/docs/13.x/deployment

## Phase 01 foundation security verification (2026-12-04)
- `public/index.php` verified as web document root entry point; `.env`, `composer.json`, `composer.lock`, and `storage/` remain outside `public/`; real-browser and PHPUnit checks confirmed `GET /.env` and `GET /composer.json` return `404`.
- `.gitignore` excludes `.env`, `/vendor`, `/node_modules`, `/storage/*.key`, and logs while preserving `composer.lock`.
- Local `.env` uses temporary `APP_DEBUG=true` (`APP_ENV=local`) with generated `APP_KEY`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, and empty S3/R2 secrets in `.env.example`. Production requires `APP_DEBUG=false` and HTTPS cookie flags (Phase 20/22).

## Phase 02 database security verification (2026-12-04)
- Isolated least-privilege MySQL accounts (`news_dev_user@127.0.0.1` scoped to `news_app_dev`; `news_test_user@127.0.0.1` scoped to `news_app_test`) configured in `.env` and `.env.testing` (both excluded from Git via `.gitignore`); `.env.example` and `phpunit.xml` contain no credentials.
- Mass-assignment protection (`#[Fillable]` / un-fillable `id` & `User.status`), hidden secret attributes (`User.password`, `remember_token`, `AiProvider.encrypted_credentials`, `SocialAccount.encrypted_credentials`), `encrypted:array` at-rest encryption, and `Setting::toArray()` redaction when `is_sensitive = true` verified via PHPUnit (`P02-T14`, `P02-T15`).
- `FoundationReferenceSeeder` verified to create zero demo news articles or insecure administrator accounts (`P02-T28`).

## Phase 03 backend security verification (2026-12-04)
- Global middleware applies UUID `X-Request-ID` correlation (`AssignRequestCorrelationId`, replacing malformed external IDs) and HTTP security headers (`AttachSecurityHeaders`: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`) across all responses including `404`/`405` errors.
- API responses enforce `Cache-Control: no-store, no-cache, must-revalidate, private` via `PreventPrivateResponseCaching`, rate limiting (`api-public` 60/min, `search` 30/min), input sanitization (`InputSanitizer::normalizeSafeUrl`, `sanitizeBasicRichText`), `SiteConfigurationService` public-only filtering (`is_sensitive = false` and non-secret keys), and recursive redaction in `AuditLogService`. No `/admin/*` or `/api/v1/admin/*` endpoints are exposed prior to Phase 04.

## Phase 04 authentication, RBAC & session security verification (2026-12-04)
- **Session & CSRF protection:** Enabled `SESSION_DRIVER=database` (dev/example) with `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, `serialization => 'json'`, Laravel 13 `PreventRequestForgery`, `AuthenticateSession` password-hash pinning, `no-store` cache directives + `noindex, nofollow` across all `/admin/*` responses, session ID regeneration on login, session invalidation + CSRF token rotation on `POST /admin/logout`, and open-redirect sanitization (`RedirectTarget::safeAdminPath`).
- **Credentials, throttling & provisioning:** Enforced `hashed` Bcrypt casting + explicit 72-byte ceiling (`PasswordRules`) preventing silent truncation, strong complexity (`min(12)->letters()->mixedCase()->numbers()`), dual-key login throttling (`email|ip` `5/60s` + IP `20/60s`), `logoutOtherDevices` on password change, non-enumerating generic login/recovery feedback, zero plaintext passwords/hashes/tokens in `audit_logs` or `laravel.log`, and `php artisan app:provision-admin` CLI provisioning rejecting weak defaults (`admin@example.com`, common passwords).
- **Authorization & access revocation:** Enforced live DB account status (`EnsureActiveAdminAccess`) and live permission-pivot verification (`User::hasPermission`, `Gate`, `UserPolicy`/`ArticlePolicy`/`PagePolicy`/`SettingPolicy`), transactional last-owner lock protection (`AdminAccessControlService`), and deny-by-default roles (`admin`/`editor` unassigned pending `D09`). Password recovery routes remain `404` when `AUTH_ADMIN_RECOVERY_ENABLED=false` (live SMTP pending `D03`); HTTPS `SESSION_SECURE_COOKIE=true` remains required for cPanel production (Phase 22).

## Phase 06 public rendering security (2026-12-04)
- Blade output stays escaped. Article and page HTML pass `InputSanitizer::sanitizeBasicRichText` before `{!! !!}`. JSON-LD is pre-encoded with `JSON_HEX_TAG`. `P06-T29`–`T32` cover reflected search XSS, rich-text XSS, LIKE wildcard injection, and exclusion of drafts, scheduled items, withdrawn items, and unverified articles.
- Search uses bound `LIKE` predicates, a 120-character limit, and `throttle:search` (30/min per IP). Locale switch rejects off-site, protocol-relative, `/admin`, `/api`, and `/locale` return targets.
- Public media URLs are issued only for public visibility, cleared rights, the `public` disk, an image MIME type, and a storage key that exists and does not contain `..`.
- Guest `GET /admin` still redirects to `/admin/login`. The public error views do not print exception messages. Non-production pages send `noindex, nofollow`. No new public write route was added. Phase 04 session and RBAC tests still pass inside the later full-suite run. Production `APP_DEBUG=false`, CSP, and HSTS remain later-phase work.

## Phase 07 administrative settings security (2026-12-04)
- Every settings route requires an authenticated, eligible account and `settings.manage`. Hiding the nav link is not the control. A user who can open `/admin` without that permission receives 403 on the settings URLs. An account with no permissions is logged out to `/admin/login`. `admin` and `editor` remain unpermissioned pending `D09`.
- Forms send CSRF. PHPUnit disables CSRF, so `AdminDashboardTest` instantiates `PreventRequestForgery` with `runningUnitTests` false and checks `PUT /admin/settings/branding`. Markup such as `<script>` is rejected and is not stored. Navigation blocks `javascript:`, protocol-relative URLs, `/admin`, `/api`, and `/locale`. Sort and search columns are allowlisted. Extra request keys are ignored. `is_sensitive` stays false on these writes. Passwords are not rendered.
- Admin responses send `no-store`, `no-cache`, `must-revalidate`, and `private` (Symfony may reorder them) plus `Pragma: no-cache` and `noindex, nofollow`. They are not in the public sitemap. A browser check confirmed the public homepage does not load `admin-foundation.css`.
- The browser pass used a temporary owner in `news_app_dev`. That user, its role pivot, its audit rows, and the six section-visibility settings it wrote were deleted before this record. One older `auth.login_failed` audit with no browser email remains. Recovery mail stays disabled (`D03`).
