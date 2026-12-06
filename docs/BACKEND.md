# Admin Backend & CMS

The admin workspace uses a red sidebar with a collapsible mobile menu and permission-aware section search. **Dashboard** contains Statistics, Reports and Analyze Report from stored article records. **User & Access** contains Access & Permissions and Password Security. **Settings** contains Company Name, Footer, Logo, Legal Pages and Global Language. The global language setting selects an existing active default for public requests. Logo accepts one Font Awesome icon for the admin brand. Legal Pages uses the editorial workflow for About, Terms and Conditions, Privacy Policy and Contact Us.

**Research Room** can record a planned draft date on a research request. Draft generation still follows evidence review and saves unpublished content. Post Schedule accepts approved news revisions and uses the existing publication action and Asia/Dhaka time conversion. **Social Share Config** connects API destinations with the existing provider controls and manages public profiles through Page URLs. **AI Config** includes the API Key, Local, SSO Login, Open Router, OmniRouter and Custom Config tabs. Custom endpoints remain explicitly approved on the application host.

**All Post** at `/admin/news-posts` lists saved news posts across draft and publication states. The existing headline, category, author, language, date and workflow filters apply to news posts. New manual posts and AI News Editor drafts use the news content type. Existing public Blog URLs and stored content retain their original lifecycle. Image selection, upload, private preview and rights review are available through the editor and settings tools. Help links to the existing Homepage, Navigation, Default SEO, redirects and advertising options according to permissions.

The dashboard displays up to five category names in CMS order under the category count. Users with category management access can open each editor or the complete category list from Statistics.

Phase 22.2 mounts AI News Editor over the existing article form and revision service. Local checks use the editorial fact analyzer and duplicate index. Provider operations use the existing queue, fixed endpoints, request reservations, encrypted payload and actor authorization. Saving a proposal creates a working revision, while publishing and scheduling still require editorial approval. Follow Us writes to the existing localized navigation records with settings authorization, audit and public-cache invalidation. [Implementation and test matrix](TESTING.md#phase-222-ai-news-editor-and-site-controls)

Phase 22.2 adds footer description persistence, an authenticated reference-link action, RSS and published custom pages to the Navigation editor. Reference provisioning preserves existing rows and disabled choices. Policy draft presets populate title, slug and indexing settings before the existing Save Draft and review workflow. Access & Permissions provides an owner-only account list and locale inventory. Role grants, account mutations and locale creation or activation remain pending. [Source and acceptance matrix](TESTING.md#requirements-and-implementation-traceability)

Phase 19 associates shared CMS controls with server validation errors and focuses the error summary after a rejected submission. Native form submission retains the selected submit button and action. Wide administrative tables stay in named scroll regions, and the embedded media picker supports Escape and restores focus to the opener. [Keyboard and persistence evidence](TESTING.md#phase-19-responsive-and-accessibility-verification)

Phase 18.1 keeps configuration invalidation tied to successful commits. A cache read failure falls back to the same database projection of public settings and navigation. Neither editorial revision state nor consent is stored in those bundles. [Cache and administration verification](TESTING.md#phase-181-targeted-performance-validation)

Phase 18 batches public branding and homepage presentation reads. Navigation updates rotate the affected old and new locale cache generations after commit. Changing a formerly public setting to private immediately moves readers to a generation without the old value. [Acceptance evidence](TESTING.md#phase-18-performance-optimization)

Phase 17.1 exercised publish, staged correction, approved republish and withdrawal through the existing CMS. The dedicated News XML reflects the current approved headline while retaining the original publication date. No new admin control is required. [Audit evidence](TESTING.md#phase-171-news-discover-and-international-seo-audit)

Phase 16 adds private advisory warnings to existing exact-revision validation. The checks read saved draft fields and public link destinations. The public search query ranks a verified localized headline, summary and category without altering editorial state or publication eligibility. [Phase 16 checks](SEARCH_OPTIMIZATION.md#phase-16-advanced-search-and-editorial-quality)

## Phase 15 URL and discovery endpoints

Phase 15.1 revalidates discovery parent records, excludes invalid correction timestamps and separates RSS from the session locale. Published-state and locale lookups drive managed menu and language destinations. Category saves invalidate that public menu cache after commit. [Audit evidence](TESTING.md#phase-151-technical-seo-completeness-audit)

Laravel renders `/robots.txt`, `/sitemap.xml`, bounded sitemap shards and `/rss.xml`. Public article eligibility and translation status constrain discovery and redirect targets. The existing `redirects` table stores same-site mappings with one row per locale and old path. The site-settings permission, CSRF, write throttle and audit log cover redirect updates. [Technical SEO](SEO.md#phase-15-technical-seo)

## Phase 14.1 reporting administration

The existing advertising report screen links to account status, authorized account selection, manual synchronization, date and unit filters, recent runs and disconnection. The report table shows provider estimates, currency, timezone and unavailable values alongside explicit zeros. Live account controls stay gated. [Reporting design](ADS_MANAGEMENT.md#phase-141-serving-and-reporting)

## Advertising administration

The existing admin navigation exposes inventory, filters, create/edit, preview, archive, controls, article eligibility and history to `ads.manage`. Campaign and settings updates use optimistic versions and transactions, while archive retains its media relationship. Separate authorization controls govern approved publisher documents. [Advertising operations](ADS_MANAGEMENT.md#inventory-and-controls)

## Phase 13.1 social integration (2026-12-05)

Social destination controls show the four Phase 13.1 providers and applicable image and refresh actions. Instagram and Pinterest require an approved public image. The delivery view exposes the proposed payload, preparation state and final receipt. Existing social.manage and articles.publish gates remain in the admin workflow.

## Phase 13 social distribution (2026-12-05)

Social destinations, configuration and delivery history use the existing admin shell. social.manage gates access. articles.publish additionally gates enabling distribution and manual retry. Destinations use explicit opt-in and owner-configured limits. Credential values are write-only. Existing publication decisions remain in the CMS.

## Phase 12.1 corrective scope (2026-12-05)

Existing research, AI and CMS services implement credibility, extraction, exact revision review and bounded reassessment. Automation cancels queued advisory children and reconciles confirmed completed child results without a duplicate request. RetentionService previews 168 UTC elapsed hours and exposes the proposed D09 terms.

## Phase 12 current implementation (2026-12-05)

AutomationConfiguration persists the private control through existing Setting, without altering global queue or actual .env. AutomationService coordinates existing research/AI/CMS services and state/history. AdvanceAutomationRun carries only an ID, tries1/timeout300, uniqueFor420; new optional automation_database queue has retry_after360/after_commit=true. Existing AI110/180 and research150/210 contracts remain. Default Automation queue connection is sync via AUTOMATION_QUEUE_CONNECTION; database workers are explicitly selected only in isolated QA.

news:automation-tick is registered every minute with name, withoutOverlapping(6) and onOneServer. It scans at most100 scheduled articles and20 runnable automation IDs per tick. Daily draft scheduling uses IANA timezone/local date and configured time; current date only, no backfill. A daily read-only news:retention-dry-run runs00:15 UTC only when master enabled. Explicit manual dry-run works with master OFF and cannot mutate article/media records. Retention scenarios support undecided/created_at/published_at/generation_completed_at; none constitutes approved policy. Current case preview/classification lists are bounded100/50 records; production scaling remains future acceptance.

Conditional Phase 12 independent implementation passes isolated QA. Phases 09–12 remain PARTIALLY COMPLETE for outstanding live/policy/production acceptance. No real API/source/image/R2 call, production automated publication, destructive retention, provisioning or Phase 13 work. **152 tests / 2564 assertions PASS**. Current readiness classifications, evidence and consolidated Phase09–12 dependency register: TESTING.md. Earlier current-status sections are historical and apply to their stated scopes.

<!-- phase12-end -->

## Phase 11 current implementation (2026-12-04)

ResearchController is a thin 14-route adapter over SourceRequest/RunRequest/ClaimRequest and ResearchService. New models ResearchSource/ResearchRequest/ResearchEvidence/ResearchClaim use existing Laravel/MySQL infrastructure; source identity, approval versions, request key, paired evidence uniqueness and FKs protect persistence. FeedParser handles RSS2 and Atom1 summaries with safe XML/HTML extraction; missing Atom published is not replaced by updated. DiscoveryRegistry is feed-only and makes no AI/search call.

Normal configuration: RESEARCH_RETRIEVAL_ENABLED=false and RESEARCH_QUEUE_CONNECTION=sync in .env.example; actual .env and global queue remain unchanged. An authorized deployment may select research_database and run php artisan queue:work research_database --queue=research --tries=1 --timeout=150; host verification remains pending. Test transport additionally requires local/testing environment AND exact news_app_test database AND a non-environment config flag. Never expose tests/Browser routers publicly. Existing live AI/R2 gates, encrypted DB-only keys, write-only input and one-attempt AI jobs remain intact.

Owner-authorized independent Phase 11 implementation passes isolated QA; live AI/model/search/image/R2/cPanel requirements remain pending. Phase 09 and Phase 10 remain PARTIALLY COMPLETE. No paid request, provider-native web search, production publication, provisioning or Phase 12 work. Full regression: **135 tests / 2404 assertions PASS**. Current implementation/live/production classifications and consolidated dependency register: TESTING.md, Phase 11 report. Earlier phase sections are historical.

<!-- phase11-end -->

## Phase 10 implementation status (2026-12-04)

The existing red/white/black sidebar now links authorized users to AI Engine. Providers use list/forms, explicit activation, official endpoint/model entry, write-only credential replacement, numeric limits and editorial preferences. Refresh Models, Test Connection and Set Default are real guarded operations. Generate Draft accepts bounded topic, active category/language and optional supplied evidence; no URL is fetched. Completed results have readable copy, claims, unresolved notes, source review and metadata; save is a separate confirmed unpublished CMS operation. History/filter/status refresh and queued cancel are functional. There is no direct AI Publish control or nonfunctional image/fallback button.

All ai.manage users are administrators of this global non-tenant module; no new role grants were added. Explicit article-create authorization is required for generation and persistence. Configuration changes invalidate verification and queued/in-flight work by version fingerprint; credentials never enter job payloads. Existing CMS publication/source/media gates remain required.

Acceptance: PARTIALLY COMPLETE pending authorized live provider/model tests and deferred image/R2 prerequisites. Current A–Q report: TESTING.md. Earlier sections are historical.

<!-- phase10-end -->

## Phase 09 implementation status (2026-12-04)

Media Library now supplies actual list/search/format/visibility filters, 15-row pagination, protected thumbnails/details, private upload, alt/caption/attribution/license metadata, same-origin modal selection, explicit release, versioned replacement, usage and confirmed unused deletion. media.manage is required throughout; storage status/probe additionally needs settings.manage. Existing role defaults are unchanged.

Article/page drafts may associate ready private managed images when the actor has media.manage. Review/publication requires public cleared media with alt text and an existing primary object. Branding/default social settings use the same reference guard in their transaction. Page revisions store per-locale media_id in existing JSON; publication copies it to PageSection. Website logo/favicon and home default social-image settings use existing media_id settings.

Optimistic lock_version plus row locks reject stale edits (409); upload UUID tokens are idempotent. Replacement writes/verifies new objects before the pointer transaction and retains old versions. Referenced content, settings, ads and retained revisions prevent deletion. deleting/delete_failed states block new CMS associations. Failed deletions retain metadata for retry. Report-only reconciliation checks up to 20 records after a cursor plus known cleanup reports; unknown remote bucket inventory and policy-based retention require a later authorized operator review.

Current acceptance: PARTIALLY COMPLETE until actual owner-approved R2/private-public/CDN verification. Evidence and pending matrix: TESTING.md, Phase 09 A–Q report. Earlier phase records below are historical.

## Phase 08 implemented CMS (2026-12-04)
This section supersedes earlier editor deferrals. `/admin/articles` manages both news and blog content; `/admin/categories` manages category translation, order, visibility and SEO; `/admin/pages` manages the page registry, informational/legal content, FAQ items, listing introductions/search labels and metadata. Editors retain the existing simple red/white/black shell. Actions are real forms with CSRF, policy checks, confirmation, validation, transaction/audit writes and accurate feedback. A small textarea formatting toolbar and DOM-based server allowlist provide rich text without a new package.

Existing permissions remain authoritative: `articles.manage` drafts/review/verification; `articles.publish` approval/publication/scheduling/withdrawal/deletion, with both permissions for published editing; `categories.manage` aliases `articles.manage`; `pages.manage` handles pages/legal content. No `admin`/`editor` defaults were granted (`D09`). Draft editing requires a headline, category and author; body, media and sources may remain incomplete until submission. Review requires substantive copy in every saved language, active author/category, rights-cleared existing image with alt text and primary/official source attribution. Manual verification requires source evidence/notes and an accountable review report. Every edit invalidates working verification and approval. Details and all action states are in `EDITORIAL_POLICY.md` and the final report in `TESTING.md`.

## Layout and navigation
Use the provided admin reference structure, latest red/white/black palette, compact button-like navigation sections and list-style content. No extra dashboard widgets or decorative components. Use simple list, action buttons and forms for necessary modules. UI_UX.md governs visuals.

| Required management area | Minimum operations |
|---|---|
| Overview | Necessary real status and quick actions only; no invented metrics |
| News / Blog | List, search/filter as needed, create/edit, preview, verify, schedule/publish, correct/unpublish with reason |
| Pages & site content | All public route editor registry, page revisions, home sections, header/footer/menu, logo, labels, SEO and legal content |
| Categories & media | Validated category settings, image upload/replace/alt/rights; protect references |
| AI configuration | Approved provider/model, masked credential, connection test, generation/verification job status |
| Social distribution | Connect eligible accounts, enable/disable, delivery list, safe retry, remote ID/status |
| Ads | Banner/interstitial placement, approved network configuration, enable/disable and frequency |
| Settings / access | Necessary configuration and secure admin access; no unrelated user management complexity |

## Access and validation
Owner/admin access is required; a separate editor role is proposed only if needed and approved. Define permissions for page edit, publish, AI runs, credential changes, ads and retries; deny unauthorized requests even if buttons are hidden. Use Form Requests and policies. Password reset or account recovery must be secure if enabled. No public admin registration by default. All state changes require POST/PATCH/DELETE, CSRF and authorization.

## State transitions
Draft -> verification pending -> verified/needs review -> approved -> scheduled/published; failed verification returns to review. Published corrections generate new revisions, preserve history and do not trigger unsolicited new social posts. Reject invalid transitions server-side. Atomic publication includes audit and outbox. Page changes follow draft/preview/publish with revision rollback where approved.

## UI feedback and failure recovery
Show validation near fields, retain safe values, disable repeated submits while pending, report actual job state, and display sanitized errors. Confirm destructive actions; use idempotent operations. Never show a connected provider before a successful authorized check. List views must handle empty, loading, error and pagination states. Hide secrets and avoid showing raw provider responses.

## QA gate
For every admin action, test positive path, invalid data, forbidden request, duplicate submission, service outage and browser behavior. Confirm stored state, visible public output and logs. No mock metrics, broken routes, fake success or orphaned CRUD.

## Phase 03 backend services & middleware foundation (2026-12-04)
- Implemented stateless services (`LocaleResolverService`, `AuditLogService`, `SiteConfigurationService`, `PublicContentResolverService`) separating public safe data from internal settings and unpublished content.
- Implemented input normalization (`NormalizesInput`, `InputSanitizer`), reserved route collision protection (`ReservedRoutes`), global request correlation (`AssignRequestCorrelationId`), global security headers (`AttachSecurityHeaders`), API/private cache prevention (`PreventPrivateResponseCaching`), and thin invokable controllers (`FoundationHomeController`, `Api\SystemStatusController`).

## Phase 04 authentication, RBAC & permission traceability (2026-12-04)
- **Authentication & session controllers:** `Admin\Auth\LoginController`, `Admin\Auth\PasswordRecoveryController` (hidden `404` while `AUTH_ADMIN_RECOVERY_ENABLED=false`), `Admin\DashboardController`, `Admin\Security\PasswordController`, `Admin\Security\AccessOverviewController`, backed by `AdminAuthService`, `AdminAccessControlService`, `EnsureActiveAdminAccess`, `AuthenticateSession`, `PasswordRules`, and `RedirectTarget::safeAdminPath`.
- **RBAC role status (`D09`):** `owner` holds all 8 seeded permissions in DB (`FoundationReferenceSeeder`); `admin` and `editor` remain seeded with **0 default permissions** (`PROPOSED — PENDING D09 OWNER APPROVAL`; new users have zero admin privileges by default).
- **Functional domain permission matrix:** `Dashboard` -> `access-admin` (`admin.dashboard`); `News` / `Categories` / `News Verification` -> `articles.manage` (`categories.manage`, `articles.verify`, `ArticlePolicy`); `Publishing` -> `articles.publish` (`ArticlePolicy::publish`); `Public Pages` / `Legal Pages` -> `pages.manage` (`legal.manage`, `PagePolicy`); `Media` -> `media.manage`; `AI Configuration` -> `ai.manage`; `Social Distribution` -> `social.manage`; `Advertisements` -> `ads.manage`; `Website Settings` / `SEO Settings` -> `settings.manage` (`seo.manage`, `SettingPolicy`); `Users and Roles` -> `owner` role + `settings.manage` (`users.manage`, `UserPolicy`). Future CMS/AI/Social/Ads endpoints remain closed (`404`) until Phases 07–14.

## Phase 05.2 admin visual design lock (`D08` resolved, 2026-12-04)
- **Authority:** `UI_UX.md` Phase 05.2 is binding for admin visuals. Production admin uses simple **red / white / black** surfaces, **button-style** section navigation, and **list-style** management sections. Prototype navy (`#111827`) and blue (`#5794E1`) accents from the supplied `.make` screenshot are **replaced** with approved red/black treatment; hierarchy and compact density are retained.
- **Reference source (static only):** `design/News Publishing Dashboard.make` (ZIP OK; embedded `admin-screen-2560x2160.png` + `thumbnail.png`; `meta.json`; recovered read-only `proto-App.tsx` inventory). No prototype code, demo data, demo branding, or Arabic label set is imported. Language rollout remains `D05`.
- **Locked nav inventory (permission-filtered via existing Gates/Policies):** Overview; Analytics; News Editor Room ▸ General Editor / AI Editor; Stories; Schedule Post; AI Provider; Social Media; SEO / Meta; Settings. Overview = essential counters + Recent stories list rows + Quick actions list rows only (no decorative charts/widgets).
- **Shared control patterns for Phase 07 composition:** primary/secondary/quiet/danger buttons; Draft/Published/Scheduled status pills; tabs; fields with help text; toggles; confirm modals (publish/schedule/delete/preview); tag chips; country picker (Worldwide exclusive, ≥1 required); photo manager (alt text + featured required before publish); SEO inherit/override; social auto-share toggle. List views must support empty/loading/error/pagination states already required above.
- **Phase boundary:** Phase 05 locks the contract only. Phase 07 implements the full admin Blade UI against this lock; provisional Phase 04 auth views remain verification scaffolding until replaced under Phase 07.

## Phase 06 public read path (2026-12-04)
Public pages are rendered by `Public\HomeController`, `SearchController`, `CategoryController`, `ArticleController`, `ListingController`, `PageController`, and `LocaleController`, using `PublicContentResolverService` and `SiteConfigurationService`. `FoundationHomeController` no longer serves `/`. Ordinary content is stored in `settings`, `navigation_items`, `pages`, `page_sections`, `categories`, and `articles`. Changing those rows through the existing services refreshes `site_config:{locale}:public` without a full cache flush (`P06-T34`/`T35`). No public mutation endpoint was added. The Phase 07 section below is the admin writer for website-wide settings. Article and page CRUD remain Phase 08.

## Phase 07 administrative shell and website settings (2026-12-04)
- **Layout:** `resources/views/layouts/admin.blade.php` is the authenticated shell. `layouts/admin-auth.blade.php` is the sign-in shell. Both load Bootstrap, minified jQuery, and `admin-foundation.css` / `admin-foundation.js`. They do not load public `app.css`. Login still posts to `admin.login.store`, keeps the generic credential error, and no longer uses `shadow-sm`.
- **Navigation that exists:** Overview (`admin.dashboard`), Branding, Navigation, Homepage, Footer, SEO (all `settings.manage`), Password Security (any eligible admin), Access & Permissions (`settings.manage`), and a new-tab Public Homepage link. Prototype items that are not built are absent. `GET /admin/news`, `/admin/analytics`, and `/admin/ai` are not registered.
- **Dashboard:** `DashboardController` counts articles, `ArticleStatus::Published`, drafts, categories, and `PageStatus::Published`. Recent rows are the latest eight articles. A public View link appears only when `scopePubliclyVisible` matches. There is no Edit control and no traffic, revenue, or AI metric.
- **Writes:** `WebsiteSettingsController` + `AdminWebsiteSettingsService`. Branding, homepage, footer, and SEO update `settings`. Navigation creates, updates, and deletes `navigation_items` (delete requires `confirm=delete` and is not GET). Validation lives in `app/Http/Requests/Admin/Settings/`. Text rejects `<>`. External URLs are `http`/`https` only. Internal destinations use `PublicNavigation::ROUTE_MAP`. Mutating routes use `throttle:admin-sensitive` (10/minute). Success messages are “Branding settings saved.”, “Navigation item saved.”, “Navigation item deleted.”, “Homepage settings saved.”, “Footer settings saved.”, and “SEO settings saved.”
- **Public effect:** homepage heading, supporting text, search labels, and the six locked section visibility/title flags override `homeChrome` after the page record. Section order is not editable. Empty optional text is removed so presenter fallbacks return. Footer and social links are `navigation_items` in groups `footer`, `legal`, and `social`. Default meta title, description, and social-share title/description apply on the home document when the home page has no own metadata.
- **Not in this phase:** article editor, category CRUD, legal-page body editor, media upload, AI credentials, social account connections, and advertisement scripts.
