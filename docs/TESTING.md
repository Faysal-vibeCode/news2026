# Quality Assurance, Validation & Debugging

## Newsroom dashboard and settings verification

The full regression at `b46f8de` passed **287 tests and 5,170 assertions** on disposable MySQL, including the migration rollback and reapply test. The browser fixture schema measured 24 migrations, 52 tables and 76 foreign keys, with zero orphaned current article revisions. The browser fixtures were removed after the run.

Laravel registered **193 routes**, including **163 admin routes**. The cached and uncached manifests matched after normalizing Laravel's generated names for unnamed routes. No duplicate names or HTTP-method and path registrations were found. The same **26 method and path checks** passed in both modes, including research schedule precedence, route defaults, invalid route parameters, and unsupported methods. The PHPUnit suite covered guest redirects and JSON authentication, scoped authorization, CSRF enforcement, and invalid settings submissions.

Chromium 159 with cached routes completed **18 workflow checkpoints** and **30 responsive measurements** from 320 to 2560 CSS pixels with no horizontal overflow or page errors. The dashboard navigation was additionally exercised at 320, 390, 768 and 1280 px. Three axe-core scans found zero automated violations. Computed text contrast at 320 px measured **15.26:1** for the two flagged editor selects and **15.43:1** for the two flagged Follow Us selects.

The browser saved and restored the default public language, pasted and rendered a Font Awesome icon, confirmed tomorrow's date in the research form, and read back AEO JSON-LD and a banner on the matching public locale. It also exercised draft creation, editorial approval, scheduled post cancellation, rescheduling through Research Room, one isolated publication event, and footer profile independence from the social API account. The MySQL feature suite covered all four SEO modes and OmniRouter's documented chat shape using HTTP fixtures. Live provider accounts, production deployment and ranking changes remain unverified.

Private route manifests, browser screenshots, contrast measurements and JUnit output are under `storage/app/phase22-2/route-validation-b46f8de/`. The previous verification remains in `storage/app/phase22-2/dashboard-workspace-continuation/`.

## Category catalog verification

The isolated MySQL regression passed with **277 tests and 4,721 assertions**. The migration lifecycle test was excluded because the catalog change introduces no migrations. The catalog tests cover protected provisioning, retries, localized listings, invalid category and navigation submissions, slug updates and visibility across public surfaces.

Loopback Chromium 159 verified owner provisioning and retry, accessible duplicate-slug feedback, both catalog languages, all five category links and all six homepage sections. Four routes at five viewport widths (320, 375, 768, 1024 and 1440 px) passed horizontal overflow and heading checks. The mobile menu was verified with click navigation, Escape dismissal and focus restoration.

## Phase 22.2 editor and Follow Us reference alignment

The owner supplied screenshots for the dark AI News Editor and standalone Follow Us block. The editor follows the shown generation, writing, metadata and publication order. Secondary controls open only when needed. Disabled provider notices describe the actual development prerequisites. The independent footer uses configured destinations and the enabled RSS entry for the active locale. The remaining footer columns and copyright still use the existing site settings.

Chromium verified the actual owner login and the 920 px workspace card at a 960 px viewport, plus the stacked 320 px layout. In isolation, the workspace suite covered two reviewed publisher feeds, direct URL evidence, toolbar formatting and undo/redo, draft and translation, private image selection, saved metadata, date/time scheduling and cancellation. The footer test confirmed seven configured platform SVG links followed by the wrapping RSS icon and checked the feed response. Screenshots and raw browser results are private under `storage/app/phase22-2/reference-design/`.

The isolated browser completed 16 checkpoints and 30 viewport measurements from 320–2560 px, with no page errors or automated accessibility violations. The axe-core contrast review flagged select backgrounds for manual inspection. Development editor samples measured 4.92:1 for the primary action, 6.44:1 for the topic label, and 12.12:1 for select text. Development retained the original 91 tracked records and application key.

## Phase 22.2 final verification and corrections

This follow-up began at `57e2a55`. The authenticated loopback development server used `news_app_dev`. The provider, editorial publication and scheduler fixture tests used `news_app_test`. [Provider and search implementation](AI_ENGINE.md#phase-222-editor-operations)

| Requirement | Actual development and isolated verification |
|---|---|
| AI News Editor | The development owner opened it from the grouped production-route menu. Provider, model, content type and Resource From are typeable suggestion controls. The browser fetched the editor script with its matching version digest. Actual development verified topic, optional manual sources, headline and body, input rejection, local Fact Check, Duplicate Check, local SEO/meta suggestions, draft persistence and private preview. Scheduling appears on approved revisions. Isolated Chromium covered provider-backed draft, rewrite comparisons, translation, SEO, timezone scheduling, queued cancellation, and one isolated publication event. Live text operations need an enabled and verified provider. At the time of verification development had zero providers and zero active categories. A temporary QA category and draft were removed. |
| Search resources | Research Sources centralizes feed registration, approval, enable/disable, environment status and the last stored retrieval. The editor can refresh and select human-reviewed evidence. Isolated Chromium retrieved two fixture feeds, recorded a human claim with two independent publisher records, rejected an unknown typed value, selected eligible evidence and generated a draft. Direct URLs are editor-supplied references and excerpts. Google Custom Search, Yahoo web search and Bing Search show unavailable. No licensed general-search integration is configured or implemented. |
| AI SSO and connections | Five API-key protocols verify model access through official endpoints in isolated tests. Model access verification, key masking and disconnect passed. OpenAI and Claude workload identity have provider-specific token exchange, encrypted short-lived storage, early renewal, reconnect and failed-authentication invalidation. Tests cover trust configuration rejection, expiry, credential rejection, renewal rejection, clearing verification and credential redaction. Workload trust, host JWT delivery and live grants remain unverified. Gemini, xAI and Perplexity have no delegated generation implementation. Consumer OAuth/SSO and remote revocation are outside this code. |
| AI images and fact evidence | The image workflow is isolated and private, with verified generation, regeneration, selection and public-release blocking. Live image generation and provider cost, consent and provenance policy remain open. Fact Check flags unsupported literals and returns advisory evidence matches. Human truth, semantic and translation checks remain part of editorial review. |
| Footer Follow Us | Actual development verified add, edit, order, disable, re-enable, delete and link clicks for three temporary profiles across English and Bengali. English edits invalidated the English bundle while preserving the Bengali marker. Both locales showed the correct state after delete. Isolated Chromium also verified independence after disabling Social Auto Sharing and disconnecting its X publishing account. Click destinations were intercepted locally. Actual development had no permanent social profiles configured. |
| Dashboard | Four collapsible groups and the red, white and black palette remain. Isolated Chromium exercised the retained menu destinations, keyboard toggles, dialog layering and focus restoration. No business functions were removed. |

### Validation and preservation

The isolated MySQL regression passed **276 tests and 4,653 assertions** in 73.94 seconds. Coverage includes permission enforcement, guest and authenticated CSRF responses, outbound destination restrictions, timeouts, quotas, invalid models, replay, and cancellations. Chromium 159.0.8154.6 completed 15 isolated checkpoints and four development workflow groups. Each browser run measured 30 page/viewport combinations spanning 320?2560 CSS pixels with zero horizontal overflow and zero page errors. Three isolated axe-core scans found zero automated violations. A manual computed-color review of the two flagged pages measured the previously indeterminate select text at 15.43:1. Sampled headings and form labels measured 18.88:1, white on the red action button 6.47:1 and the category setup link 4.50:1. This is sampled Chromium evidence. Native devices, screen readers and all theme/control states remain unverified.

Both MySQL schemas reported 24 applied migrations, 52 physical tables and 76 foreign keys. Isolated article-revision orphan count was zero. The current [ERD](ERD.md#phase-222-ai-news-editor-and-follow-us) remains valid. Development matched all 91 tracked record fingerprints and the `APP_KEY` fingerprint before and after the browser run. The comparison excludes sessions, caches, audit events and expected user login timestamps. Development was never reset. AI, workload, feed, social and test publication gates were off in development. External production operations were outside verification.

Private evidence is in `storage/app/phase22-2/final-verification/` and `storage/app/phase22-2/workspace-browser/`. The development bundle contains the editor, draft, Bengali footer, profile settings and 320 px screenshots. The isolated bundle contains the generated draft, comparison, private image, public footer, dashboard and 320 px screenshots. Both include raw workflow and viewport results. The test browser scripts are `tests/Browser/workspace.cjs` and their guarded server/fixture files.

### Matched public timing

Two loopback PHP listeners compared `054d0ae` with the corrected runtime. Both used the same synthetic CMS data, clock, database-backed cache and asset requests. After warming, 22 samples per route per revision alternated listener order. Instrumentation captured SQL counts, public cache events and outer Blade render time. Every measured request returned HTTP 200.

| Route | Response median ms, baseline ? corrected | SQL count | Blade median ms |
|---|---:|---:|---:|
| Home | 56.06 ? 48.55 | 18 ? 18 | 2.09 ? 2.13 |
| Blog | 46.75 ? 44.18 | 10 ? 10 | 1.71 ? 1.65 |
| Search | 59.00 ? 59.82 | 22 ? 22 | 1.98 ? 1.98 |
| RSS | 44.06 ? 45.17 | 8 ? 8 | 0 ? 0 |
| Article detail | 51.93 ? 51.94 | 15 ? 15 | 1.97 ? 1.98 |

The earlier home increase from 48.8 to 57.7 ms and article increase from 47.9 to 55.6 ms did not reproduce. Every route had one warm public bundle hit per request and zero direct public settings or navigation queries in the measured samples. HTML pages requested the same five versioned local CSS and JS assets. Public CSS was 2,360 ? 2,441 gzip bytes. The measured public path and Phase 18.1 cache and request safeguards required no change. Production load, field latency and populated archive performance remain unmeasured.

### Remaining software and owner decisions

| Decision | Software still open | Required owner choice and external evidence |
|---|---|---|
| Account, role and locale administration | Account create/edit/enable/disable forms, role assignment and permission grants, locale mutations and per-user session inventory/revocation UI. Existing CLI protection and read-only inventory remain available. | Approve the actor-to-operation matrix, access to owner grants, last active owner/owner replacement protection, when sessions must be revoked and the locale/default/publication rollout. |
| Privileged MFA | Enrollment, challenge, step-up checks, encrypted factor storage, single-use recovery codes and emergency-access audit. Absolute lifetime and concurrent-session limits remain distinct gaps. | Choose covered roles and permissions, WebAuthn/passkeys and TOTP policy, rollout order, reauthentication actions and two-person or equivalent break-glass ownership. Approve reset evidence, lockout response and session limits. |
| Account recovery | Existing broker and local reset flow require production acceptance. MFA-preserving factor recovery and verified emergency recovery procedures remain open. | Approve transactional sender, sender-domain verification, delivery/expiry controls and fallback identity checks. Verify real SMTP delivery, single use, expiration, revocation and an audited operator recovery drill. |
| D09 seven-day retention | Eligibility preview and protected review exist. The irreversible deletion/410 executor, enforcement scheduling and production policy activation remain open. | Define the exact 168-hour event and timezone, protected content and legal holds, locale/shared media references, audit preservation, approval before deletion, approved RPO/RTO and a verified backup-restore drill. |
| Extended social operations | X unknown attachment-result reconciliation, further media formats and operations, analytics, templates and expanded channel adapters remain open. | Select platform and exact operations, account types, permissions and app review, approved media/rights and disclosure, spend and rate limits, retry/revocation policy and required receipts. |
| Search, delegated identity and images | A licensed general search connector, additional provider delegation, upstream revocation and live image generation remain open. | Approve an eligible search contract and how results may be stored or shown. Approve workloads, model access, permitted spend, image rights and actual private/public storage verification. |
| Release | This verification identifies the runtime source revision through Git. The earlier ZIP is archival. | Supply an exact feature-removal list or explicitly retain the current inventory before building the new ZIP. The phase ends before deployment or Phase 23. |

### Changed files

The runtime changes are in the AI transport, workload identity and provider configuration services, research discovery registry, admin controllers, request validation, admin routes, related Blade views and `public/assets/js/news-editor.js`. Configuration adds opt-in workload settings and a versioned editor asset. The isolated workload, provider and browser suites cover the new behavior. The acceptance register, AI engine guide, changelog and deployment runbook record the scope and outstanding decisions.

## Phase 22.2 AI News Editor and site controls

The follow-up began at `054d0ae` and retains the CMS, evidence, media, settings, social and scheduler records. Deployment, live API keys, paid requests, production scheduling/publication and real R2 operations were outside this isolated run. The footer was checked against the approved raster and the admin layout against the embedded dashboard image. The design's sample identity, contact and legal content were treated as sample copy.

| Requirement | Previous condition | Root cause | Actual implementation | Changed files | Test evidence | Remaining dependency | Final status |
|---|---|---|---|---|---|---|---|
| Unified editor and manual CMS | Article and AI forms opened separately | The manual form and generation engine used separate admin entry points | Reuses the CMS form, media dialog, rich-text formatting, revision history, preview and workflow. Added word count and tools over the current form. | `ArticleCmsController.php`, `NewsEditorController.php`, `edit.blade.php`, `news-editor.js` | Workspace feature suite and browser draft journeys | Full native-device acceptance | Implemented |
| Generate from reviewed evidence | AI generation used a standalone form and fixed content type | The old form accepted a single configured model and direct evidence inputs | Searchable provider/model inputs, prompt and length preferences, news/blog, direct excerpts and selected reviewed research. Save creates an unpublished draft through the existing CMS. | `NewsEditorController.php`, `EditorEvidence.php`, `AiEngine.php` | Generation, token replay, mismatched model, private draft and quota failure checks | External credential and model acceptance | Implemented in isolation |
| Search resources | Approved feeds existed in the Research module | No general-search connector or workspace picker existed | Approved RSS/Atom and publisher feed retrieval, resource settings, reviewed evidence refresh and selection. Direct reference URLs are accepted as citations. | `EditorEvidence.php`, `news-editor-tools.blade.php`, `news-editor.js` | Fixture RSS retrieval and existing research tests | Licensed Google/Yahoo/Bing or other authorized connector. Direct HTML crawling is outside the approved feed transport. | Partial |
| Rewrite and translation | CMS supported manual localized edits | Engine had no bounded proposal task for the working editor | Headline, selected text and full-copy rewrite, comparative preview, enabled target locale and explicit save. Existing translation metadata and published slugs are preserved on replacement. | `EditorProposal.php`, `NewsEditorController.php`, `ArticleCmsService.php`, `news-editor.js` | Browser rewrite and Bengali localization, revision binding, exact literal and failure safeguards | Human semantic, naming and formatting review. Provider/runtime acceptance. | Implemented in isolation |
| Fact and duplicate checks | Exact-revision validation and contextual duplicate index existed in separate views | Neither inspected the unsaved workspace form | Bounded claim analysis, source excerpts, stale retrieval hints and exact saved human dispute readback. Candidate matches link to stored articles and expose reasons and raw scores. | `NewsEditorController.php`, `news-editor.js`, existing fact validator and duplicate index | Unsupported number, evidence match and matching stored article checks | Source independence and semantic truth require editorial review. Programmatic cross-publisher adjudication and semantic fact coverage remain bounded. | Implemented with editorial review |
| AI image illustration | Media Library accepted manual uploads | No approved live image provider or workflow existed | Isolated OpenAI-shaped image response, size verification, ingest, private preview, regeneration, featured selection and provenance. Fixtures cannot be publicly released. | `EditorImage.php`, `AiTransport.php`, `MediaLibraryService.php`, `news-editor.js` | Private fixture, preview, replay, rights gate and featured readback | Live image provider, cost authorization, R2 acceptance and production release policy | Fixture implemented |
| SEO and scheduling | Metadata and UTC scheduling existed | Metadata had no proposal actions and the editor required UTC entry | Separate AI and local suggestions, private focus keyword, existing slug uniqueness and canonical controls. The schedule form normalizes local date/time, rejects past and DST-ambiguous choices, and uses the existing scheduler. | `EditorProposal.php`, `ArticleActionRequest.php`, `ArticleCmsService.php`, `edit.blade.php` | Metadata, approval and scheduling checks | Host scheduler and designated publication permission | Implemented in isolation |
| Provider connections and delegated authorization | Encrypted provider keys, model discovery and a text default already existed | Provider and user identities are separate and no approved delegated runtime was configured | Connect and Test Connection use verified API-key operations. Settings persist task-specific model defaults and local budget usage. Disconnect clears the stored key and disables the provider. | `ProviderConfiguration.php`, `AiEngineController.php`, provider views | Five protocol fixtures, model checks, encrypted key masking, default persistence, provider errors and disconnect | API account verification, provider OAuth/WIF approvals and infrastructure, refresh and upstream revocation | API-key workflow implemented. Delegated authorization open. |
| Independent Follow Us and footer audit | Public profile URLs lived under general navigation | No dedicated management or platform-icon view existed | Local platform and URL match validation, localized labels, add/edit/order/enable/delete and preview. Footer retains approved legal/navigation inventory and reads only public profile configuration. | `PublicSocialProfile.php`, `WebsiteSettingsController.php`, `follow-us.blade.php`, `footer.blade.php` | Direct link activation and social master/disconnect independence | Owner-approved publisher copy, legal publication and genuine profile destinations | Implemented |
| Simplified dashboard | The sidebar repeated top-level module controls and quick links | Existing routes were presented in a flat list | Overview and four collapsible groups preserve route permissions and palette. Added connection status and removed repeated quick links. | `navigation.blade.php`, `dashboard.blade.php`, `DashboardController.php`, admin CSS | Admin route inventory, responsive geometry, keyboard and media-dialog checks | Assistive-technology and native-device acceptance | Implemented |
| Schema and application safety | The CMS and integrations already had related tables | Additional article tables would duplicate lifecycle and records | Private settings and encrypted AI input, revision-level marker and private image provenance reuse indexed relations and existing JSON. Added logical ERD mappings only. | `DATABASE.md`, `ERD.md`, affected services | MySQL guard and migration lifecycle, privilege and browser checks | Deployment approval and separate host acceptance | Implemented without migrations |

### Verification evidence

Chromium `159.0.8154.6` completed 14 browser checkpoints covering workflows A–M, approved RSS retrieval and queued cancellation. The run verified fixture connection and key masking, unpublished draft save, comparison/apply/dismiss, Bengali localization, unsupported claim correction, private illustration regeneration and featured selection, saved public SEO metadata, a duplicate record, UTC conversion, cancelled scheduling, and one publication event after two isolated scheduler ticks. Footer profile navigation used the configured destination with the external request intercepted. Disabling distribution and disconnecting the publishing account both preserved the link. Reordering, disabling and deleting profiles updated public rendering.

The browser opened every retained navigation module and checked keyboard group toggles, media-dialog layering and focus restoration. Thirty geometry measurements across 320–2560 CSS pixels showed no horizontal document overflow in the editor, Follow Us and overview. Guest authentication and CSRF were checked separately. The three axe-core scans reported zero automated violations. Two states require manual color-contrast review. These tests cover the listed Chromium states. Native-device, assistive-technology and exhaustive control-state acceptance remain open.

Isolated MySQL reported 24 migrations, 52 physical tables, 76 foreign keys and zero orphaned current article revisions. The full suite, including the isolated migration lifecycle and administrative authorization matrix, passed 271 tests and 4,561 assertions in 68.37 seconds. Application tests use fixtures for unavailable external services. PHP lint, compiled Blade lint, JavaScript syntax, Pint, Composer package/platform validation, npm dependency resolution and both dependency audits passed. The audits reported zero advisories.

The loopback comparison against `054d0ae` used the same isolated records and alternated 110 warm requests after warm-up. Median end-to-end results in milliseconds were home 48.8 → 57.7, blog 47.1 → 47.4, search 62.2 → 61.3, RSS 46.5 → 46.7 and article detail 47.9 → 55.6. All responses returned HTTP 200. Public CSS grew from 2,360 to 2,441 gzip bytes. The local medians for home and article detail increased. This small corpus and the loopback harness do not establish production latency or field Core Web Vitals.

The browser harness is `tests/Browser/workspace.cjs`, with guarded fixtures in the same directory. Its private evidence bundle is under `storage/app/phase22-2/workspace-browser/`. It includes `workflows.json`, `performance.json`, and six PNGs covering draft generation, rewrite comparison, private illustration, public footer, dashboard and the 320 px editor.

## Phase 22.2 completeness audit and footer corrections

### Scope and test baseline

The starting revision was `e365882`. This audit reconciled the product and technical requirement IDs, the approved design, the phase reports, route registrations, current runtime code, the physical schema and the ASVS worksheet. It used `design/gofullpage-localhost-3000-en-2026-12-01-01_58_16.png` and the embedded thumbnail from `design/News Publishing Dashboard.make`. The raster footer shows a text wordmark, description and contact area, two columns with nine links, a divider and copyright. Sample identity and contact values are visual references. The admin palette follows the owner's red, white and black override. The `.make` canvas itself was outside this browser run.

Fresh MySQL regression ran against the pre-migrated `news_app_test` only, with rollback transactions and no database reset. The dedicated reset/rollback test was excluded under the Phase 22.2 execution constraint. The other **262 tests and 4,339 assertions** passed at baseline. After changes **266 tests and 4,396 assertions** passed with zero failures, errors or skips within that selection. The four new tests exercise footer provisioning, writes, localized custom destinations, archive/disable behavior, access inventory and private policy drafts. Full weighted button-state and device coverage remains partial. The separate package rehearsal applies migrations to an empty disposable schema.

### Requirements and implementation traceability

These rows group the original PRD and TRD requirements by their actual implementation and open work. Verified means the specified local behavior passed the indicated check. Host and provider acceptance use their own evidence.

| ID | Approved requirement and source | UI and route | Backend and storage | Test evidence | Status | Remaining fix or acceptance |
|---|---|---|---|---|---|---|
| P01, T01 | Reference public chrome and SSR. PRD, UI/UX and FRONTEND. | `/`, `/category/{slug}`, shared Blade shell | `HomeController`, `PublicSitePresenter`, `PublicContentResolverService`, `settings`, `pages`, `categories` | Public frontend suite and footer browser/geometry evidence | PARTIALLY IMPLEMENTED | Full populated component/state design comparison on the reviewed publisher site. |
| P01.1 | Header, search hero, category chips, Stories, featured, Latest, All. PRD and reference. | Home, category, search and listing routes | `Homepage` and CMS sections, active translations, `articles` visibility and media | Fresh public, CMS and SEO suites | IMPLEMENTED AND VERIFIED | Host and field delivery acceptance. |
| P01.2 | News and blog detail, related articles, localized links, pagination, errors. FRONTEND and UI/UX. | `/news/{slug}`, `/blog/{slug}`, `/blog`, listing and error views | `ArticleController`, `PublicArticlePresenter`, `PublicUrl`, article/category translations | Fresh public and SEO suites | IMPLEMENTED AND VERIFIED | Complete populated route/state verification on target. |
| P02, T02–T03 | Structured editing and public page registry. PRD and BACKEND. | `/admin/settings`, `/admin/pages`, article/category editors | Settings/CMS request validation, policies, `pages`, `page_translations`, `page_revisions`, `page_sections` | Fresh dashboard, CMS and locale suites | PARTIALLY IMPLEMENTED | Generated routes have functional sources and defined scope. Full per-field and role browser acceptance remains open. |
| P02.1, T09 | Footer settings, two link groups, description, branding, copyright and contact. UI/UX reference. | `/admin/settings/footer`, Branding and Navigation | `WebsiteSettingsController`, `AdminWebsiteSettingsService`, `settings`, `navigation_items` | Footer regression verifies save/import/retry, old disabled settings and public rendering | IMPLEMENTED AND VERIFIED | Owner supplies genuine contact, branding and legal copy. |
| P02.2, T09 | Ordered localized links, disable/remove and cache refresh. FRONTEND. | `/admin/settings/navigation` and rendered footer | `SiteConfigurationService`, `PublicNavigation`, after-commit invalidation, `locales`, `navigation_items` | Site config suite and new localized/custom/disabled cases | IMPLEMENTED AND VERIFIED | Network identity of configured social profiles remains provider/owner evidence. |
| P02.3 | Footer categories, blog, RSS, social profiles and advertising preferences where applicable. PRD, FRONTEND, ADS. | Navigation, `/blog`, `/rss.xml`, `/advertising-preferences`, gated footer ads | Public route map, locale middleware, `PublicSocialProfile`, `AdDelivery`, settings/placements | Fresh technical SEO, dashboard and advertising suites | IMPLEMENTED AND VERIFIED | Keep optional features at their approved settings. Live ad acceptance remains gated. |
| P03 | Simple red/white/black admin dashboard. PRD and admin reference. | `/admin`, cards, lists and labelled forms | Real `AdminDashboardController` counts and permitted actions | Fresh admin suite and static thumbnail comparison | IMPLEMENTED AND VERIFIED | Complete browser verification of populated actions and assistive technology. |
| P03.1, T11 | User, role, permissions and locale management. D05 and D09. | `/admin/security/permissions`, CLI provisioning and page language controls | Owner-only paginated account readback, locale states, live `User` RBAC and access service; `users`, `roles`, pivots, `locales` | Footer completeness and RBAC suites | PARTIALLY IMPLEMENTED | Dedicated account create/edit and enable/disable UI, assignment/grant UI and locale mutation UI remain software gaps. Approve operation matrix, last-owner/session policy and production locale rollout first. |
| P04, T04 | News/blog, categories, revision review and correction. PRD and EDITORIAL_POLICY. | `/admin/articles`, `/admin/categories`, public article routes | `ArticleCmsService`, exact approvals, publication transaction/events, translations and sources | Fresh CMS, validation and automation suites | IMPLEMENTED AND VERIFIED | Production editorial policy and real datasets. |
| P04.1, T06 | Media Library rights, alt text, variants, private preview and R2. PRD and ARCHITECTURE. | `/admin/media`, public image delivery | `MediaLibraryService`, `MediaImageProcessor`, `MediaObjectStorage`, `media` and protected relationships | Fresh media and security suites | EXTERNAL DEPENDENCY | Isolated storage verified. Actual R2 buckets, CDN, object lifecycle, quota and egress remain open. |
| P05, T05 | Approved text providers, encrypted configuration, model and budget guards. AI_ENGINE. | AI admin/provider and operation screens | `ProviderRegistry`, `AiEngine`, provider/run and usage tables | Fresh AI, workflow and abuse-bound tests | PARTIALLY IMPLEMENTED | Approve model pairs, source rights, budgets, privacy, schedule and live access. |
| P05.1, T05 | Credible research, independent evidence, uncertainty and exact human review. EDITORIAL_POLICY. | Research and editorial verification | `ResearchService`, `GeneratedFactValidator`, claims/evidence, assessments and revision fingerprints | Fresh 42-case synthetic evaluation, zero incorrect factual acceptances/rejections and seven unresolved | PARTIALLY IMPLEMENTED | Real approved corpus, broader semantic/translated facts, contextual denial and attribution evidence. |
| P05.2 | Duplicate, translation and follow-up detection across history. Phase 12.2. | Review advice in article workflow | `DuplicateDetector`, `DuplicateCandidateIndex`, `article_duplicate_keys` | Fresh synthetic evaluation has zero false positives and one false negative; older-corpus regression passed | PARTIALLY IMPLEMENTED | Long-tail paraphrases lack sufficient matching evidence. Preserve distinct events and the human review gate. |
| P05.3 | AI image generation, provenance, rights and private ingest. AI_ENGINE and D02. | Provider capability/preparation and existing media workflow | Text adapter registry and managed media storage exist. AI image generation-to-ingest workflow is absent. | Media and text fixture boundaries only | NOT IMPLEMENTED | Approve image provider/model, consent, cost, rights/provenance and private review before implementing the image workflow. |
| P05.4, T12 | Daily automation, exact approval and seven-day retention. D02 and D09. | Automation settings, runs and retention preview | `AutomationService`, scheduler/queue, `RetentionService`, revision provenance | Fresh workflow and non-destructive retention regression | OWNER APPROVAL REQUIRED | Production cadence/activation, exact 168-hour anchor and criteria, legal/manual exclusions, shared-media/audit protection, backup/RPO/RTO and irreversible deletion/410 executor. |
| P06, T07 | Seven supported social adapters and delivery history. SOCIAL_AUTOMATION. | Social connections/settings/deliveries | `SocialRegistry`, publication outbox, retries/reconciliation, credentials and receipts | Fresh social and extended social fixture suites | PARTIALLY IMPLEMENTED | Live grants, approved media, receipts and provider access. X attachment reconciliation, additional media operations, analytics, templates, sharing and disclosure rules still have explicit gaps. |
| P06.1 | Additional social channels. D06 and SOCIAL_AUTOMATION. | YouTube, TikTok, WhatsApp, Reddit, Discord, Bluesky, Mastodon | No adapter wired for these candidates | Registry inspection. YouTube Community publishing is currently a partner pilot. TikTok requires user consent and restricts internal-only Direct Post tools. [YouTube posts](https://developers.google.com/youtube/data/reference/rest/v3/posts/insert) · [TikTok guidelines](https://developers.tiktok.com/docs/en/content-sharing-guidelines) | OWNER APPROVAL REQUIRED | Choose exact supported destinations, operations, format, account grants and cost for each candidate before implementation. |
| P07, T08 | Banner, placement and sponsor controls. ADS_MANAGEMENT. | `/admin/ads`, placements, public ad slots | `AdSettings`, `AdDelivery`, campaign/placement/media guards | Fresh advertising regression | IMPLEMENTED AND VERIFIED | Approve sponsor eligibility and authorized real delivery. |
| P07.1 | AdSense, consent, reporting, interstitial policy. D07 and ADS_MANAGEMENT. | Ads reporting and preference screens | Structured AdSense, gated seller, CMP and reporting, fixture transports and encrypted connection | Fresh AdSense and advertising regression | PARTIALLY IMPLEMENTED | Live publisher/site, CMP, read-only OAuth and reporting authorization pending. Vignettes disabled by owner proposal. No independent custom popup is approved. |
| P08, T01, T10 | Discovery and search quality. SEO and SEARCH_OPTIMIZATION. | Public search, XML, News XML, RSS, localized pages | `DiscoveryController`, `PublicUrl`, `LocalizedAlternates`, structured data and source provenance | Fresh SEO, discovery and search suites and localized footer URLs | PARTIALLY IMPLEMENTED | Host canonical, Search Console, publisher identity, indexing, real AEO/AIO/GEO/SXO outcomes and D10 crawler approval. |
| P09, T09 | Responsive, performant, accessible public pages. UI_UX and PERFORMANCE. | Blade Bootstrap layouts, cache and menu interactions | Compiled assets and fingerprints, media variants, locale cache and response privacy | Fresh feature/accessibility assertions and targeted browser/geometry evidence | PARTIALLY IMPLEMENTED | Broader native assistive technology and physical device coverage, field LCP/CLS/INP and cPanel/CDN delivery. |
| P10 | Reference About, Contact, Privacy, Terms, Editorial, Corrections and FAQ. PRD. | Named public routes, Pages & Legal, footer | `PageCmsService`, `PageController`, revision and translation storage, publication gates | Fresh CMS suite and packaged footer crawl of synthetic published pages | IMPLEMENTED AND VERIFIED | Real verified publisher, contact, jurisdiction, translations and approved policy text. |
| P10.1 | Cookie, copyright/takedown, disclaimer, advertising and AI disclosure as applicable. PRD and D04. | Pages & Legal draft presets, `/pages/{slug}` when published | Reuses the CMS. Empty private drafts use the existing owner review, revision and locale controls. | Draft preset persistence, private 404 and navigation target tests | OWNER APPROVAL REQUIRED | Owner/legal determines applicability, wording and whether to link a section or separate page. No fabricated copy. |
| P11, T12 | Host, release, worker, database, recovery. DEPLOYMENT. | Health/read endpoints and restricted deployment procedures | Verified release ZIP, MySQL schema/queue, R2 and host contracts | Local package/recovery and schema audit | EXTERNAL DEPENDENCY | Approved cPanel URL or SSH endpoint, private staging access, runtime, TLS, DB privileges, DNS, cron, backup, rollback and deployment authorization. |
| T11.1 | Auth, protected sessions and audit. SECURITY and ASVS worksheet. | Admin sign-in, access settings and protected actions | Auth/RBAC/CSRF, encryption, cache controls, CSP, host-only cookie in the staged template | Fresh auth/security regression and packaged cookie check | PARTIALLY IMPLEMENTED | Privileged MFA/recovery, AV scope, password lists, concurrent/absolute session limits and session inventory/revocation, target security evidence. |
| P12 | Complete control and regression coverage. PRD and TESTING. | 156 routes and 93 Blade views | 69 mutations and existing validation/CSRF/audits; one new authenticated footer mutation | No duplicate method/URI, 88 forms, 104 button tags, 216 input tags, 72 selects, 17 textareas, fresh suite | PARTIALLY IMPLEMENTED | Full rendered control/role/record/error/loading/keyboard/touch matrix and constrained migration lifecycle test. Static counts include conditional and repeated templates. |

### Before and after

| Feature | Previous status and root cause | Correction and evidence | Current disposition |
|---|---|---|---|
| Reference footer links | The installed navigation starts empty. RSS was missing from the supported destination registry and an admin list still described it as future work. | The settings action provisions the nine screenshot links per active approved language. It preserves existing rows and disabled choices. The footer and CMS use the actual feed endpoint. | Eligible links appear after authorized import. Public/legal pages require published localized translations. |
| Custom legal links | Existing static selector could not associate a link with an arbitrary CMS page. Manually pasting a URL did not follow the localized CMS record. | Use the existing unique CMS route key and published translation slug. Hide archived or untranslated targets. Reject new enabled selections without a published target, and allow disabling an existing entry after archival. | Implemented and regression-tested in both locales. |
| Footer presentation and control | The footer description depended on global tagline, labels were English and the divider was absent. Repeated destinations could surface in multiple groups. | Added persisted description with shared-tagline fallback, named localized landmarks and links, exact-destination deduplication, two link columns and the reference divider. Branding, navigation and ads behavior keep their existing authority. | Functionality ships in the new artifact. Actual publisher identity and copy still need approval. |
| Legal preparation | Optional policy titles relied on starting from a blank generic editor. | Five title/slug presets create no records until save. The private draft defaults to `noindex,nofollow`; existing published revision workflow and owner review apply. | Draft preparation verified. Production policy text and official entity details are pending. |
| Administration and security | Access overview listed roles/permissions alone. Release template used a prefixless staging session cookie. | Owner-only paginated account inventory and active/default locale readback. New HTTPS staging template uses `__Host-newsroom_session`, path `/`, Secure and no Domain. | Read-only administration and staging cookie hardening covered. D05/D09 mutations, MFA and target enforcement remain open. |

### Phase and dependency reconciliation

Phases 00–05 deliver the baseline contracts, schema, RBAC and reference lock. Phases 06–08 deliver core public/admin/CMS paths with the footer and draft gaps corrected here. Phases 09–12.2 retain live storage, AI model/image, authentic-source, broad semantic, publication policy and retention dependencies. Phases 13–14.2 retain feature-specific social scope and provider grants, ad consent, publisher/account and live reporting dependencies. Phases 15–18.1 retain target discovery, publisher, cache/CDN and field metrics. Phases 19–21.1 retain native accessibility, all-control coverage, ASVS and owner policy dependencies. Phases 22–22.1 retain host access/authorization, restricted staging and real rollback. See the [consolidated register](#u-consolidated-phase-09211-dependency-register) for individual operations and approvals.

### Browser, database, controls and package evidence

- Packaged Chromium real-browser journeys passed at 1440 CSS px and 375 CSS px with touch emulation. Each journey signed in, saved the footer description, reopened the persisted setting, provisioned or rechecked the reference links, followed RSS, switched to Bengali, disabled English RSS and verified its removal, then re-enabled it. Desktop also saved a private policy draft through the editor, verified public 404 and visited the owner account inventory. CLI readback confirmed 18 reference records, the saved description, the restored RSS setting and the private draft.
- Chromium 159.0.8154.6 crawled all 18 internal footer destinations across English and Bengali. Both RSS responses reported the intended language and all HTML responses carried the intended document language. Chromium, Chrome 158.0.8127.108, Edge 158.0.4370.61, Firefox 159.0 and WebKit 27.2 passed 17 footer geometry checks between 320 and 2560 CSS px. No unexpected HTTP or console errors were recorded. The scoped axe run reported zero footer violations and zero incomplete items. Chromium observed loopback LCP 76–140 ms and CLS 0 on the sampled synthetic pages. Native Safari, physical devices, full WCAG conformance and field performance remain open.
- Static inventory compared 155 → 156 routes and 68 → 69 mutations. There were no duplicate HTTP-method/URI pairs. The scan found 88 form tags, with CSRF in all 74 mutation forms, 27 forms with explicit single-submit handling, and 63 registered literal action routes. The remaining forms include GET, conditional action overrides, JavaScript-assisted flows and untested role/state combinations. Static CSRF and route coverage do not establish persistence or accessibility for every rendered control.
- Development and isolated test MySQL 8.4.9 retained their schema, environment-file and `APP_KEY` fingerprints. Both retain 24 migrations, 52 tables, 561 columns, 76 foreign keys and zero orphans. All non-session development fingerprints and all isolated test fingerprints matched before and after. The development session table remained operational during the audit. No schema change or ERD revision was needed.
- Corrected runtime commit `da104350741bb8fdd16db5a4484e4044998fcbaf` changes 23 tracked source, view, asset, staging-template and test files. The change includes two translation dictionaries and `FooterCompletenessTest`. The package excluded test code and environment secrets and retained the 82 locked production packages. Two builds produced byte-identical `news2026-da104350741b.zip`, 17,774,199 bytes, with 10,872 verified runtime paths and SHA-256 `61aac50e876f148b093116ccadd50368e8d81dfb659838c553c21f9f7b785697`. The older ZIP retains its original revision and checksum. Private build, browser, route, form, JUnit and rehearsal records are under `storage/app/phase22-2/`.
- The corrected package booted on loopback Apache/PHP-CGI with separate MySQL migration and runtime principals. All 24 migrations applied on the disposable schema. Package discovery and Laravel caches, database scheduler and duplicate dispatch checks, zero pending or failed jobs, and zero external deliveries passed. Verified TLS, public document root, gzip identity, admin access, private `no-store` and the `__Host-` cookie contract. Restoring synthetic data reproduced the schema and records, preserved the original synthetic key requirement and passed HTTPS smoke on another extraction of the same revision. Actual cPanel recovery and prior-version rollback require target evidence. The first axe harness injection was rejected by application CSP. The successful retry used browser instrumentation without changing application headers.

### Decisions and release impact

| Dependency | Decision and evidence still required | Release impact |
|---|---|---|
| D03 and target recovery | Provide approved cPanel/SSH access and private staging hostname. Authorize the host changes. Verify PHP web/CLI, MySQL grants, TLS and cache policy, cron, workers, monitoring, off-host backups, recovery and compatible rollback. | Blocks restricted staging and public hosting acceptance. |
| D04, D05 and D10 | Supply genuine publisher/contact/jurisdiction, reviewed legal and disclosure copy, production English/Bengali language rollout and approved crawler rules. | Blocks full public publisher, legal and discovery acceptance. |
| D09 and privileged access | Approve account/role operation matrix, MFA and recovery policy, session policy, retention clock and scope, destructive execution, 410, protected data treatment and RPO/RTO. | Blocks applicable security acceptance and destructive production activation. |
| D02, D06 and D07 | Approve AI text/image models, budgets/privacy, authentic sources and rights, social channels/operations/grants, ad publisher/site, consent/CMP, reporting account, sponsors and rollout scope. | Blocks the relevant live integrations and autonomous operations. |
| Provider and independent software evidence | Verify actual R2/CDN, SMTP, Search Console and provider delivery. Finish applicable independent AI-image software, broad semantic evaluation, declared social operations, full dynamic coverage and actual native accessibility/security validation. | Blocks complete requirements acceptance. A reduced public launch would need approval plus the mandatory host, security and publisher gates. |

- **FULL PROJECT REQUIREMENT AUDIT — PARTIAL**
- **FOOTER IMPLEMENTATION — COMPLETED**
- **INDEPENDENT MISSING FEATURE RESOLUTION — PARTIAL**
- **SECURITY ACCEPTANCE — PARTIAL**
- **EXTERNAL AND OWNER DEPENDENCIES — OPEN AS ITEMIZED ABOVE**
- **RELEASE PACKAGE — REPRODUCIBLE AND LOCALLY VERIFIED**
- **RESTRICTED STAGING READINESS — NOT READY**
- **PUBLIC PRODUCTION LAUNCH — NO-GO**

## Phase 22.1 host preflight and staging acceptance

### Fresh local evidence

The starting checkout and the verified remote branch were both `88564a2fa58095683e86c879155891d8b3b15792`. The Phase 22 release candidate `storage/app/phase22/verified-a/news2026-51db3406ecce.zip` was reverified at runtime revision `51db3406ecce4f0a4e1f358d271ba81f1a52899a`. The ZIP size is 17,770,661 bytes and its sidecar matches SHA-256 `09126f8c8d330f4e6c87e732c8a6508002a8341209a1e600275b80044aa067f7`. All 10,870 manifest paths matched their hashes. The ZIP has one additional entry for the manifest and no duplicate paths. All 82 installed production dependency names and versions matched the lock. The release template has empty application-key, database-credential and R2-credential fields, a reserved staging hostname and debug disabled. The verified artifact was reused for the existing runtime.

Reconciled the Phase 22 JUnit and deployment rehearsal evidence. The historical isolated regression passed 263 tests and 4,356 assertions with zero failures, errors or skips. Its MySQL 8.4.9 baseline had 24 migrations, 52 tables, 561 columns, 76 foreign keys and zero orphans. PHP 8.5.13, Laravel 13.45.0 and verified Composer 2.11.3 are the tested local versions. The lock requires PHP `^8.4.1`. The full suite and the loopback deployment were carried forward for the unchanged runtime.

### Actual target disposition

| Area | Phase 22.1 evidence and remaining requirement |
|---|---|
| cPanel account and runtime | Blocked. The accessible project configuration supplies only reserved example hostnames. An approved cPanel URL or SSH endpoint, account access and the private staging hostname are missing. Actual web/CLI PHP, extensions, Composer, Apache, account disk and inode quotas, memory/process limits and outbound HTTPS are unverified. |
| Restricted staging deployment | Blocked. Host inspection needs the approved endpoint and access. Upload, configuration, DNS, database changes and deployment need separate explicit approval. The access gate, staging-only indexing controls, `public/` document root and protected storage require target verification. |
| MySQL, migration and integrity | Local schema evidence is available. Target engine/version, schema identity, privileges, recovery, migration results, indexes, foreign keys and record preservation are awaiting the target. MySQL 8.4.9 evidence applies to the tested schema and runtime. Evaluate MariaDB separately if offered. |
| SSL, proxy, Cloudflare and R2 | The prior validated loopback certificate, gzip and cache privacy prove the local paths. Target certificate chain, origin TLS, hostname, proxy trust, edge cache bypass, asset caching, gzip/Brotli and private bucket behavior are unverified. Object verification and CDN mutations require separate authorization. |
| Scheduler and queue | Phase 22 ran `schedule:run` and a database-backed worker locally and verified duplicate dispatch suppression. Host cron cadence, overlap locks, process timeouts, worker supervision and failed-job monitoring remain unverified. |
| Backup, restore and rollback | Phase 22 restored synthetic MySQL data and recovered an encrypted record with the original synthetic key. Both healthy copies used the same release revision. The verified workspace release inventory contains that one runtime revision. Target backup custody, RPO/RTO, retention, off-host storage, media recovery and an approved prior-version rollback remain open. |
| Browser and regression acceptance | Historical isolated browser and automated results remain valid for their tested scope. Restricted staging browser coverage, response/cache controls and bounded target performance require a private deployment. Run any applicable full regression in a separate test environment. |

The security and software gates from Phases 19–22 remain open. These include privileged MFA and recovery, the applicable ASVS gaps and effective session controls, account/role/language management, AI-image rights and ingest, semantic fact-checking and duplicate limitations, remaining social operations, dynamic action coverage and accessibility. Production launch also depends on host recovery evidence and the owner, publisher, legal and provider requirements in the consolidated register. [Host preflight](DEPLOYMENT.md#phase-221-read-only-host-preflight-and-staging-acceptance) · [Consolidated dependencies](#u-consolidated-phase-09211-dependency-register)

- **PHASE 22.1 HOST VERIFICATION — BLOCKED**
- **RESTRICTED STAGING DEPLOYMENT — BLOCKED**
- **PHASE 22 OVERALL — PARTIALLY COMPLETE**
- **PUBLIC PRODUCTION LAUNCH — NO-GO**
- **PHASE 23 READINESS — NOT READY**

## Phase 22 deployment preparation and rehearsal

### Baseline and authorization

Phase 22 started on `919e14dabedcf105a3e5802c5a14d27cd27d44c7` with a clean checkout and matching remote `main`. The supplied Phase 21.1 baseline of 263 tests, 4,356 assertions, 24 migrations, 52 MySQL tables and 76 foreign keys was reproduced. The execution criteria came from the explicit Phase 22 authorization and checked-in hosting runbook. A separate Phase 22 master document was unavailable in the accessible workspace and attachments. The release uses the existing Laravel/Blade/Bootstrap/jQuery application, design and migration set.

### Release and validation evidence

| Area | Evidence and disposition |
|---|---|
| Release candidate | Runtime revision `51db3406ecce4f0a4e1f358d271ba81f1a52899a`. Independent builds emitted identical `news2026-51db3406ecce.zip` files, 17,770,661 bytes each. SHA-256 `09126f8c8d330f4e6c87e732c8a6508002a8341209a1e600275b80044aa067f7`. The manifest lists and verifies 10,870 runtime paths. All 82 installed dependency versions matched the production lock. The runtime source equals the Phase 21.1 source. The ZIP includes the compiled assets and a credential-free staging template. Application tests, QA fixtures and runtime data are excluded. |
| PHP and Composer | PHP 8.5.13 and Laravel 13.45.0. Root PHP constraint `^8.4.1`. Official Composer 2.11.3 PHAR checksum and current Composer diagnostics passed. Clean production dependency install, strict manifest validation, installed-platform check and committed asset digest checks passed in both builds. The Phase 21.1 diagnosis of the global 2.8.12 binary still governs tool selection. [Composer downloads](https://getcomposer.org/download/) |
| Regression and dependency security | The isolated MySQL suite passed 263 tests and 4,356 assertions in 71.06 seconds, with zero failures, errors or skips. The patched Composer locked audit and npm audit reported zero advisories. Existing regression exercises authentication, authorization, CSRF, cache privacy, upload controls, transport bounds and provider/publication gates. |
| Database and environment integrity | The development and test connections use `127.0.0.1:3307` on MySQL 8.4.9. Both retained identical before/after schema fingerprints with 24 migrations, 52 tables, 561 columns, 76 foreign keys and zero orphan relationships. Both environment files and resolved `APP_KEY` values retained their fingerprints. All 70 non-session development records matched. The development snapshot captured 26 → 27 session rows while the local app was available. The isolated test database returned to 26 rows. Its two migration-owned ad placement rows were recreated during the suite's migration lifecycle. |
| Packaged MySQL, cron and queue | A separate MySQL 8.4.9 listener ran the SQL plan and applied all 24 migrations to a disposable schema through a separate migration principal. The DML-only account booted the packaged release. Package discovery, configuration, route and view caching passed with the production-shaped environment. `schedule:list`, `schedule:run` and one database-backed social worker passed. Duplicate dispatch created one job and the worker left zero pending jobs, failed jobs and external deliveries. |
| Backup and restore | Imported a transactional dump of the synthetic schema into a separate schema with 24 migrations, 52 tables and 76 foreign keys. All data and DDL matched after normalizing MySQL's explicit column charset notation. Column metadata matched independently and every foreign key stayed in the restored schema. The original synthetic key decrypted the encrypted provider record and a different key was rejected. Host recovery, managed objects and approved RPO/RTO remain target checks. |
| Loopback HTTPS and release switch | Windows Apache and PHP-CGI served the extracted `public/` directory on an HTTPS loopback listener with certificate and hostname validation. Health, home, crawler files, the system API and gzip byte parity passed. A file outside `public/` returned 404. Admin access redirected through sign-in with `no-store` and Secure, HttpOnly and SameSite=Lax cookies. The synthetic operator reached the protected page and password recovery stayed closed. The same checks ran on a separately extracted copy backed by the restored schema. This rehearses a release switch and data recovery with the same revision. Prior-release compatibility and the real host's rollback procedure require target evidence. |
| cPanel, Cloudflare and R2 | The runbook specifies private staging access, target PHP web/CLI evidence, verified Composer, document root and overrides, TLS and proxy trust, MySQL privileges, cron and queue limits, private cache bypass, separate R2 buckets, HTTPS CDN and recovery verification. The actual cPanel account, hostname, infrastructure, object access and provider behavior are pending target authorization and evidence. [Host checklist](DEPLOYMENT.md#host-evidence-before-a-restricted-staging-deployment) |

### Release gate

Restricted staging requires an approved private hostname, verified account access and explicit deployment authorization. Public release also requires the outstanding security, accessibility, publisher, legal and owner decisions. Provider activation and irreversible retention retain their own approval requirements. [Consolidated dependencies](#u-consolidated-phase-09211-dependency-register)

The ZIP, checksum, JUnit XML and synthetic rehearsal evidence are private under `storage/app/phase22/`. All Phase 22 deployment execution ran on loopback. Production and staging infrastructure changes require separate authorization.

- **PHASE 22 DEPLOYMENT PREPARATION — COMPLETED**
- **RESTRICTED STAGING DEPLOYMENT — BLOCKED**
- **PHASE 22 OVERALL — PARTIALLY COMPLETE**
- **PUBLIC PRODUCTION LAUNCH — NO-GO**
- **PHASE 23 READINESS — NOT READY**

## Phase 21.1 final system acceptance

### Baseline and disposition

The starting checkout was `cb88265`, with local and remote `main` aligned. The latest Phase 21 close recorded 261 tests, 4,333 assertions and zero failures, errors or skips on PHP 8.5.13, Laravel 13.45.0 and MySQL 8.4.9. Phase 21 stayed partial because its AI journey ended at an unpublished draft, its multilingual browser journey started with populated translations, and the sampled forms and security/accessibility results left dynamic states, owner decisions and live-host acceptance open. Phase 21.1 closed both isolated editorial journeys. It used the Phase 19 browser/WCAG matrix, Phase 20/20.1 findings and Phase 21 evidence as prior results. The full suite, changed journeys and checks below were run again here. [Phase 21 report](#phase-21-system-verification-and-release-gate) · [Phase 19 criterion matrix](#phase-19-responsive-and-accessibility-verification) · [Phase 20.1 evidence](#phase-201-security-coverage-completion-2026-12-05)

### Reproduced findings and fixes

| Finding and risk | Evidence and root cause | Correction and verification |
|---|---|---|
| P21.1-F01 — Existing CMS forms could save into the wrong translation. Medium, editorial integrity. | In Chromium the existing article language dropdown changed the submitted locale to `bn` while the URL and displayed English headline remained in the English editor. The same mutable selector pattern was present in the category and page forms. | Existing forms submit the language loaded by the editor. Their language links expose the current locale, and create forms still accept a language selection. Browser and feature checks passed for article, category and page editors. |
| P21.1-F02 — Published AI-assisted copy carried a draft warning. Medium, publisher transparency. | After the generated article passed review and went live in the fixture, the browser still found the stored draft-only marker on its public article. | The public presenter maps that marker, including values on existing records, to a localized public disclosure. It preserves explicit custom disclosure text. The same AI browser journey retest and English/Bengali feature cases passed. |
| P21.1-F03 — The runtime manifest understated the dependency floor. Medium, deployment. | `composer prohibits php 8.4.0 --locked` rejects 8.4.0. The dependency graph accepts 8.4.1. The root requirement previously advertised `^8.3`. | Manifest and lock platform metadata now require `^8.4.1`. All locked package versions remain the same. Strict validation and the production platform check passed on PHP 8.5.13. |
| P21.1-F04 — Local Composer binary carries bundled advisories. High, release build environment. | `composer diagnose` on the global 2.8.12 installation reported 11 tool advisories, five rated high. Locked application and npm audits reported zero advisories. | Verified the official 2.11.3 PHAR checksum and ran its tool diagnostics and project audit successfully. Setup invokes the selected Composer for its install step. Target release jobs must also use a patched Composer. [Composer downloads and checksums](https://getcomposer.org/download/) · [Composer 2.11.3 release notes](https://getcomposer.org/changelog/2.11.3) |

### Newly executed functional and control evidence

- **AI-assisted publication.** Chromium used fake provider and source responses through a real Laravel process and isolated MySQL. Synthetic human review linked the claims to the approved research fingerprint, generated a draft and confirmed that it stayed private. An attempt to submit before exact-revision assessment was rejected. Human source classification and verification notes, eligible media, assessment of every displayed material segment, manual verification and approval preceded publication of the same article. The article returned 200, showed the public disclosure, retained its assessed revision record and produced one publication event. This closes Phase 21 scenario B in isolation.
- **Multilingual publishing.** Chromium authored a Bengali translation for an already published English article. Private preview returned the correct Bengali content and `no-store`. The public Bengali path stayed 404 through unapproved working states. Human verification and approval then published the translation. A real keyboard locale switch reached the Unicode URL, and Bengali search, localized canonical and reciprocal `hreflang` returned the expected links. Two native submission events generated one update request. This closes Phase 21 scenario E in isolation.
- **Control traceability.** The static scan covered 93 Blade views with 87 form and 103 button tags. It resolved 221 references to 134 registered named routes, including the bounded advertising navigation list. The application registers 155 routes, with 68 mutation routes. Phase 21's browser inventory of 2,023 visible controls and 129 submission occurrences is historical. The new browser journeys exercise draft saves, locale links, preview, sources, review, editorial confirmation and duplicate-submission prevention. The existing full route denial, RBAC, CSRF, validation and lifecycle suites passed. Per-control success/failure persistence, loading and disabled states, repeat submission and accessibility coverage across every enabled role, object and provider state remain partial.
- **Accessibility and design.** The new Bengali article and editor passed ten viewport checks spanning 320–2560 CSS px. Four axe-core scans recorded zero automated violations and two states with incomplete rules requiring manual review. Keyboard selection and language switching were exercised. Phase 19 and 21 provide the modal, focus, multi-engine and native browser samples. Windows WebKit sequential link focus, native Safari, physical Android/iOS, full assistive-technology journeys and full WCAG 2.2 AA acceptance remain open. The design references and existing palette remain authoritative.
- **Queues and concurrency.** A fresh `schedule:run` plus isolated database workers reserved one run, completed research, stopped in `waiting_review` and left zero pending jobs. Duplicate dispatch left one queued job with IDs only. Two separate PHP processes competing on one approved revision returned one `published` and one `conflict`. MySQL contained one initial publication event.
- **Performance and security regression.** The full suite re-exercised cache generation/eviction/fallback, commit invalidation, public read paths, route protection, sensitive caching and existing defensive controls. Patched Composer setup rebuilt identical public assets and preserved `.env`. The Phase 21 Apache gzip, local LCP and synthetic recovery drill are historical evidence. Production edge and field performance remain pending. No new critical or high-severity application defect was confirmed in the isolated paths. The high-severity tool finding is recorded above. ASVS partial/open controls and owner decisions remain active. Resolved local development and test configuration kept both D09 and D10 gates off, as well as live AI, research, social, reporting and email recovery.

### Verification and data integrity

The final full isolated suite passed **263 tests and 4,356 assertions in 86.43 seconds**, with zero failures, errors or skips. The new editor/disclosure regression passed two tests and 23 assertions. Scoped Pint, route/config caching, syntax for 154 compiled Blade templates, Composer validation and production platform checks, and Composer/npm package audits passed. The two editorial browser journeys used Chromium 159.0.8154.6, separate fixture accounts and scoped storage. The development and testing connections remained `127.0.0.1:3307`, with 24 applied migrations, 52 tables, 561 columns, 76 foreign keys and zero orphans. The before/after development snapshot matched all 96 records, schema and resolved `APP_KEY`. The test schema and key matched, and the test database returned to its original 26 migration/reference rows after cleanup. No schema or ERD adjustment was needed. The current-schema synthetic restore and earlier encrypted recovery rehearsal remain documented under Phase 21 and Phase 20.1. Raw outcomes are private under `storage/app/phase21-1/`.

Application changes cover `Article`, `AiEngine`, `PublicArticlePresenter`, the two interface dictionaries, the three CMS edit views and the Composer manifest/lock platform metadata. `EditorialLocaleAndDisclosureTest` records the regressions. The existing release, security, technical, architecture, database, testing and roadmap references carry the new decisions.

### Release blocker matrix

| Requirement | Current status | Risk | Correction | Evidence | Remaining prerequisite | Release blocker |
|---|---|---|---|---|---|---|
| Core software and approved isolated editorial flows | Journeys B and E passed. Full per-control coverage and broader approved product gaps remain partial. | Undetected edge states or incomplete authoring/administration coverage | P21.1-F01–F03 resolved | Full MySQL suite, real browser journeys and route inventory | Finish the applicable control/state verification and decide the remaining account, role and language management scope. | Yes for full independent acceptance. |
| Secure build tooling | Isolated patched Composer passed. Global and cPanel tool selection require separate handling. | High on the diagnosed affected Composer binary | Release runbook requires patched Composer. Setup uses the invoking Composer. | Official PHAR digest and successful 2.11.3 diagnosis | Verify the patched tool in every staging/production install job. | Yes for building with the affected tool. |
| Restricted staging deployment | Preparation ready. Target access and infrastructure evidence pending. | Unknown PHP web/CLI and MySQL compatibility, access and environment controls | Exact host checklist synchronized | Local platform, schema, config, cache and assets verified | Separately authorize Phase 22. Verify staging account, private access, HTTPS, protected environment, actual host tooling, grants and rollback. | Yes for the actual staging deployment until verified. |
| Public platform security | Local defensive regression passed. ASVS, privileged MFA and host security remain open. | Privileged access and exposure after public activation | Keep existing application controls and owner gates | Previously reconciled ASVS worksheet, current full suite and tool diagnoses | Approve MFA and recovery, close applicable ASVS requirements, and verify host TLS, cache bypass, storage, logs and worker controls. | Yes. |
| Public accessibility and content acceptance | Targeted browser and automated checks passed. Native, physical and assistive-technology acceptance remains partial. | Keyboard/assistive compatibility and unapproved publisher-facing content | Localized disclosures and current-language controls corrected | New browser/axe samples and prior Phase 19 matrix | Complete native and assistive checks at the accepted scope. Approve publisher identity, legal/consent content and launch requirements. | Yes for full public acceptance. |
| Production hosting and recovery | Pending on target host. Isolated schema and historical synthetic restore evidence available. | Unverified origin, queue, persistence and recoverability | Phase 22 host checklist now reflects the lock and current risks | Physical MySQL parity, local caches and previous restore | Verify cPanel/Cloudflare, cron and cache locks, backups with key custody, rollback drill, monitoring and RPO/RTO. | Yes. |
| AI/research, social, ads/reporting and R2 activation | Implemented isolated contracts and software backlog are recorded separately from live acceptance. | Unverified access, consent, publisher data and provider behavior | Keep live gates closed and use existing human approvals | Prior fixture suites and new AI journey | Obtain exact approved credentials, grants, real source access, provider permissions, publisher/site and policy approvals. Finish the applicable software gaps in the register. | Yes for each activation. A reduced launch needs explicit owner approval. |
| D09 irreversible retention and D10 crawler policy | D09 dry-run only. D10 approval required for the implemented crawler controls. | Irreversible loss or unwanted crawler policy | Existing disabled and restrictive behavior retained | Retention/SEO regression and configuration review | Owner decisions on deletion, 410, protected records, recovery and crawler purposes before policy activation. | Yes for the respective policies. |

**Phase 21.1 — PARTIALLY COMPLETE.** Phase 21 remains **PARTIALLY COMPLETE**. **Phase 22 deployment preparation — READY** for separately authorized preparation. **Public production launch — NO-GO.** [Consolidated Phase 09–21.1 dependency register](#u-consolidated-phase-09211-dependency-register) · [cPanel preflight](DEPLOYMENT.md#phase-211-preparation-and-launch-criteria)

## Phase 21 system verification and release gate

### Runtime, baseline and prior acceptance

The work ran in `E:\news new` at baseline `bc17748`, using PHP 8.5.13, Laravel 13.45.0, MySQL 8.4.9, Composer 2.8.12, Node 24.20.0 and npm 11.19.0. The fresh baseline ran 260 tests with 4,326 assertions in 68.95 seconds. JUnit recorded zero failures, errors or skips. The registered surface contains 155 routes, including 126 admin, 28 public and health, and one public JSON API route. There are 68 non-GET routes, 28 controllers, 36 models, 71 service files, eight application middleware files, five jobs, four console command classes and 93 Blade views. The application also registers three scheduled commands. Public and admin requests used loopback origins, synthetic users and records, dedicated fixture storage, and fake provider transports. Dependency audit and browser package downloads used their respective registries.

| Previous report | Reconciled evidence and remaining acceptance |
|---|---|
| Phase 19 | The historical close records 252 tests and 4,016 assertions, isolated browser paths and a criterion-level WCAG matrix. The public PNG and `.make` thumbnail establish the design references. Screen-reader journeys, physical Android/iOS, native Safari and WebKit's Windows sequential link focus remain open. |
| Phase 20 | The historical close records 256 tests and 4,044 assertions. `P20-F01`–`F06` corrected reset token handling, CORS, private responses, production defaults, unused local storage routes and test DB isolation. Production security and privileged MFA remain open. |
| Phase 20.1 | The 260/4,326 baseline was freshly reproduced. Its 14-file change added CSP, error cache policy, denial logging and redaction, bounded reporting transport, upload denial rules and authorization middleware ordering. The 253-row ASVS worksheet contains 133 verified, 68 justified exclusions, 29 partial, nine open, six external, one approved deviation and seven owner-blocked requirements. Sections below identify the Phase 21 recovery, concurrency and browser runs. Phase 20 remains partially complete. |

[Phase 19 WCAG and browser matrix](#phase-19-responsive-and-accessibility-verification) · [Phase 20 findings](#phase-20-security-audit-and-verification) · [Phase 20.1 hardening and evidence](#phase-201-security-coverage-completion-2026-12-05)

### Finding and correction register

| Finding | Severity and reproduced result | Correction | Retest |
|---|---|---|---|
| P21-F01 — Reference reseeding unpublished existing pages | Medium. Published `/faq` returned 404 after a subsequent fixture seeder run. Seven synthetic page states had reverted to draft. | Default only new reference pages to draft. Existing pages retain their editorial state when reference metadata is synchronized. | Published and archived state, stored translation, fresh draft initialization and public 200/404 are covered by `FoundationReferenceSeederTest`. CMS fixture reseeding and subsequent public/control retest also exercised the path. |
| P21-F02 — Numbered pagination overflow | Medium. On a populated admin article list at 768 CSS px, 15 pagination items pushed document width to 791 px. | Allow the pagination summary and numbered links to wrap inside the existing admin card. | With the same corpus and numbered page, width returned to 768 px. Retested nine breakpoint and wide widths from 575 to 2560 px, and 78 CMS geometry checks across 13 widths. |
| P21-F03 — Composer bootstrap called missing scripts and rewrote persistent initialization state | Medium. The configured `npm run build` and `npm run dev` each returned exit 1. Static review found automatic key generation, forced migration, and a SQLite post-create hook. | Build the locked Blade assets with `npm ci` and `npm run sync:assets`. Start only the loopback Laravel HTTP server from `composer dev`. Keep key creation and migrations as explicit provisioning steps. | `composer setup` reached exit 0, rebuilt the same tracked public assets and preserved the `.env` digest. `composer dev -- --help` reached Laravel's `serve` command. |

### Acceptance matrix and functionality inventory

| Requirement | Implementation | Test evidence | Defect | Correction | Final status | Remaining action |
|---|---|---|---|---|---|---|
| 03–06, 30. Scope, phase preflight, runtime, design | Existing Laravel, Blade, Bootstrap, jQuery and MySQL; cPanel and R2 deployment contracts | Fresh baseline, two guarded MySQL connections, reference screenshot and archive thumbnail checked against synthetic browser captures | Finishing CSS was needed at populated widths | P21-F02 | PASS — ISOLATED VERIFIED | Pixel-level acceptance with production content requires its own review. |
| 07, 09. Public read paths | Home, category, stories, latest/all news, news/blog, search, locale, CMS/legal pages and preferences | Browser routes and CMS publish, category visibility, archive, search, pagination and withdrawal | P21-F01 | Retain page state during reseeding | PASS — ISOLATED VERIFIED | Approve actual publisher, legal, SEO and contact content. |
| 08. Schema and ERD | 24 migrations, 52 InnoDB tables, 561 columns, 52 primary keys, 76 foreign keys, 90 unique indexes including primary indexes, and 104 other indexes | Physical definition parity checked via normalized `SHOW CREATE TABLE`, all FK joins reported zero orphans, existing integrity tests exercised constraints, transactions and uniqueness | P21-F01 affected data state | Seeder fixed; ERD definitions are current | PASS — ISOLATED VERIFIED | Verify production runtime, grants, compatibility and recovery. |
| 10. Implemented admin domains | Dashboard, password/access overview, CMS, site settings, media, AI, research, verification, automation, social, ads and reporting | Registered routes, browser form inventory, full suite and representative writes | P21-F02 | Wrap shared admin pagination | PASS — ISOLATED VERIFIED | Expand populated detail and exception states. |
| 10, 12. Account, role and locale administration | Password and permissions screens, guarded user provisioning command, seeded roles/permissions and active locale switching | Auth/RBAC tests, route inventory and local sign-in and denial paths | Dedicated user/role CRUD and language management screens are absent | Implementation scope pending | PARTIAL | Resolve the approved admin and locale management scope. SMTP recovery, role policy and privileged MFA remain separate gates. |
| 11. Buttons, forms, links and dynamic actions | Blade forms, method overrides, server validation, route middleware, native links and jQuery/Bootstrap controls | Chromium inventoried 2,023 visible controls and 1,476 link occurrences across 60 renders. All 129 submission occurrences matched routes and methods, representing 49 routes, including 35 mutation routes. All 114 mutation occurrences carried CSRF tokens. The inventory included nine disabled mutation submitters. | P21-F02 | Reflow in shared CSS | PARTIAL | Execute each dynamic action for each role, object and provider state. Expand loading/disabled, repeat submission, validation, persistence, confirmation, cancellation, keyboard and touch cases beyond the sampled actions. |
| 12. Authentication, session and RBAC | Laravel web auth, active principals, session pinning, password rules, route/model permissions, and last-owner safeguards | Full `AuthenticationAndRbacTest` and `Phase20SecurityTest` plus browser guest, owner, scoped editor and logout checks | Open MFA, session lifecycle and mail acceptance | Existing controls passed sampled regression | PARTIAL | Complete ASVS gaps, owner decisions, live SMTP and host cookie/session checks. |
| 13. Editorial lifecycle | Source and media gates, human exact-revision transitions, schedules, corrections, withdrawal and audit history | Browser CMS manual story and blog paths, private preview, invalid early publication, correction and withdrawal. Two PHP processes returned one publication and one conflict. | None observed in exercised lifecycle | None needed | PASS — ISOLATED VERIFIED | Repeat with approved real editorial material and host worker configuration. |
| 14. AI providers and bounded generation | OpenAI, Anthropic, Gemini, xAI, and Perplexity adapters with encrypted configuration, bounded responses and draft-only generation | `AiEngineTest`, `EditorialValidationTest`, research and automation workflow fixtures. Transport rejects or classifies unsafe, failed and invalid responses in the feature suite. | Real capabilities, billing and AI image generation remain open | Live gates retained | PARTIAL | Verify approved models, credentials, cost and data policy separately. AI image generation and rights workflow require scope/implementation. |
| 15. Research, facts and duplicate detection | Source registry, fingerprinted evidence and claims, credibility and human review, extracted-claim checks and candidate matching | `ResearchTest`, `EditorialValidationTest`, synthetic unsupported/contradicted and stale evidence cases, and browser research workflow | General semantic factuality and long-tail duplicate detection remain limited | Existing publication gates exercised | PARTIAL | Approve sources and live retrieval. Evaluate credible publisher data and additional adjudicated cases. |
| 16. Automation, scheduler and workers | Master switch, cadence and timezones, exact claims/revisions, database queues and scheduled publication | An actual `schedule:run` invocation created one run. Database workers traversed research to `waiting_review`, left zero pending jobs and preserved ID-only and duplicate protection. | Host cron/workers and live activation pending | Fixture gates retained | PASS — ISOLATED VERIFIED | Verify shared locks, cadence, worker supervision, retries and authorization on the approved host. |
| 17. Seven-day retention | Exact-revision origin classification, eligibility and dry-run, protected records and media, existing withdrawal | `AutomationTest` exercises boundaries, stale classification and shared protection. Browser path and dry-run use synthetic records. | Permanent deletion and HTTP 410 require policy approval and production executor acceptance | Gate remains closed | BLOCKED — OWNER APPROVAL | Decide D09, verify recovery and protected relationships, and authorize any executor separately. |
| 18. Media and storage | Managed uploads, local fixture variants, rights/alt/caption checks, private previews, reference protection and compensating cleanup | Actual synthetic JPEG, PNG, WebP and supported AVIF via GD in `MediaLibraryTest`. Browser CMS and picker load synthetic public and private media. | R2/CDN connection open | Existing local and gated storage paths exercised | PASS — ISOLATED VERIFIED | Verify real buckets, signed/private denial, CDN and object lifecycle independently. |
| 19. Social | Seven adapters, state and PKCE as applicable, staging and authorization, queue, scoped delivery and recovery | `SocialDistributionTest`, `ExtendedSocialDistributionTest`, plus Chromium, synthetic provider receipts and the actual database worker and scheduler paths | Backlog and external gates listed below | Existing live restrictions retained | PARTIAL | Verify approved platforms, destinations and grants. Resolve missing operations and reconcile actual external receipts. |
| 20. Ads, consent and reporting | Five eligible placements, direct campaigns, gated seller file, inert AdSense, CMP and read-only reporting | Ten Chromium groups, 42 geometry checks and 54 performance samples. Consent grant, decline/withdrawal, failure, reporting OAuth/PKCE and cache checks ran with local fixtures. | Live Google, production CMP, privacy approvals and creative delivery pending | Vignette boundary retained | PASS — ISOLATED VERIFIED | Approve policies and verify the publisher, creative CDN, per-region CMP, Google and reporting account separately. |
| 21. SEO, AEO, AIO, GEO and SXO | SSR metadata, canonical and language alternates, schema, discoverability controls, public sources, disclosure and editorial advisories | CMS public discovery, multilingual browser flow and `TechnicalSeoTest`, `NewsDiscoveryTest`, `AdvancedSearchOptimizationTest` | Live publisher identity, indexing, Discover and AI visibility pending; D10 owner-gated | Existing crawler and publisher gates retained | PASS — ISOLATED VERIFIED | Validate HTTPS production behavior, publisher identity, Search Console, Bing and approved D10 selections. |
| 22. API and provider contracts | `/api/v1/system/status` is the single JSON API. Admin mutations use web routes. | Route inventory, API envelope and error tests, security regression, ORM checks and deterministic provider transport responses | Complete per-input, transition and integration fault coverage open | None needed for tested contracts | PARTIAL | Broaden route and control coverage, then verify provider contracts on approved live accounts. |
| 23–24. Browsers, responsiveness and WCAG | Existing public and admin layouts, focus and keyboard helpers, responsive navigation and tables | Current Chromium, Chrome, Edge, actual Firefox and Playwright Firefox/WebKit. axe-core 4.14.1 scanned 34 states with zero automated violations and 16 states requiring manual review. | P21-F02 and historical WebKit sequential link focus | Pagination reflow corrected. Windows WebKit still requires explicit link focus in the harness. | PARTIAL | Run native Safari, physical Android/iOS, assistive technology, native zoom, full keyboard and managed-content criterion review. |
| 25. Performance | Commit-safe cache generation, query batching, fingerprinted assets, gzip and responsive media | Matched Apache loopback and Chromium mobile benchmark below. Cache failure/eviction assertions passed in the full suite. | None observed against local LCP budget | None needed | PASS — ISOLATED VERIFIED | Actual cPanel/Cloudflare/OPcache, peak workload, consent impact, Lighthouse and field Core Web Vitals remain open. |
| 26. Security | Existing application controls and Phase 20.1 remediations | Repeat of defensive regression, access matrix, private cache/CSP fixtures, dependency scans and synthetic recovery | ASVS partial/open controls and production checks remain | Prior remediations retained | PARTIAL | Resolve privilege and session policy, host hardening, release security review and monitoring. |
| 28–29. Negative paths and error handling | Validation, generic error templates, throttles, outage fallbacks and private responses | Existing regression exercises 400, 401, 403, 404, 419, 422, 429 and fixture 503 paths. Chromium checked expected 403, 404 and 419, then rendered 500 and 503 with isolated injected failures, private cache policy, generic detail, and working home recovery. | Complete production HTTP error and real outage review remains pending | None needed for observed expected errors | PASS — ISOLATED VERIFIED | Verify host-specific error handling and recovery. |
| 31–32, 35–36. Debugging, checks and documentation | Scoped code fixes, asset build and Laravel caches, recorded regression | Commands and evidence below, physical preservation audit, code review and existing runbooks | Three findings above | Three corrections above | PASS — ISOLATED VERIFIED | Keep broader matrices and live acceptance open below. |
| 33–34, 37–40. Handover, acceptance and launch | Production runbook, consolidated dependency register and release gate | Local platform requirements, routes, views, settings and isolated backup/restore reviewed | Production prerequisites unevaluated on target host | Phase 22 remains separate | DEFERRED — AUTHORIZED | Obtain separate authorization for deployment preparation. Public activation remains blocked. |

### Isolated journeys A–H

| Journey | Evidence | Result |
|---|---|---|
| A — Manual publishing | Chromium owner login, source evidence, eligible attached media, private preview, submit/verify/approve/publish, reader page, search, sitemap part and RSS | PASS — ISOLATED VERIFIED |
| B — AI-assisted publishing | Deterministic research, human findings, exact fingerprint, bounded generation and unpublished draft. The approved-revision publication lane exercised a separately human-approved article. | PARTIAL — combine the generated draft and subsequent approval/publication in one recorded browser journey. |
| C — Social distribution | Synthetic account confirmation, publication event, scheduler outbox recovery, database workers, provider receipts, duplicate protection and delivery history | PASS — ISOLATED VERIFIED |
| D — Advertising | Campaign and placement create/edit/preview, eligible fixture media, explicit consent, rendering and removal on withdrawal | PASS — ISOLATED VERIFIED |
| E — Multilingual | Approved English/Bengali pair in real browser, Bengali language switch and search, localized canonical and reciprocal hreflang in browser/feature evidence | PARTIAL — browser used populated translations. Translation authoring and approval evidence comes from the existing CMS suite. |
| F — Correction and withdrawal | Working correction stayed private, reapproval updated published copy, withdrawal removed the article, search and both discovery feeds | PASS — ISOLATED VERIFIED |
| G — Security rejection | Scoped access and missing-CSRF requests rejected. Test suite verifies denied mutations and audit evidence. | PASS — ISOLATED VERIFIED |
| H — Failure recovery | Provider timeout, malformed response, interrupted delivery, cache eviction/outage and creative failure fixtures. Dedicated MySQL schema restore succeeded. | PASS — ISOLATED VERIFIED |

### Browser, performance and recovery evidence

- Chromium 159.0.8154.6 rendered 60 responses and exercised 272 geometry, enlargement and text-spacing cases. Chrome 158.0.8127.108, Edge 158.0.4370.61, Playwright Firefox 159.0 and Playwright WebKit 27.2 each rendered 60 responses with 28 geometry cases. Actual Mozilla Firefox 161.0.1 exercised 24 checks and owner sign-in. The Chromium Pixel 7 and iPhone 13 profiles were emulated. The additional WebKit mobile profile reported zero touch points. Approved design references were compared structurally to synthetic captures. The approved admin palette and layout remain the reference for that surface. Native Safari, physical devices, assistive-technology speech and all WCAG 2.2 AA criteria remain unverified. [Previous criterion-level coverage](#phase-19-responsive-and-accessibility-verification)
- The CMS run recorded 17 workflow groups and 78 geometry checks with no unexpected application errors. Categories, drafts, unpublished previews, editorial actions, staged corrections, archive/delete, custom pages, filters, pagination, discovery and logout were exercised. Expected 404 responses covered hidden, draft, archived, withdrawn and content-type-mismatched records. The final control inventory contained no unbound action, missing CSRF field or unnamed submitter in its rendered sample.
- Social passed 12 browser groups and 65 geometry cases. Automation passed 15 browser groups and 65 geometry cases, including the D09 policy hold and the separately approved publication lane. Early fixture runs exposed incorrect local image routing and a search assertion that depended on an empty fixture corpus. The isolated routers and fixture sequencing were corrected before the passing retests. The final browser runs recorded no unexpected application errors or successful external application requests.
- The matched Apache 2.4.68 and Chromium run used the prior 360-article corpus, 390 × 844 viewport at DPR 2, 3× CPU slowdown, 40 ms configured latency, 1.6 Mbit/s downstream and 0.75 Mbit/s upstream. It captured three cold/warm pairs per route and 18 interaction samples. Five versioned CSS/JS responses totalled 411,076 identity bytes and 88,797 gzip bytes. Decoded bytes matched exactly, and the gzip responses used `Vary: Accept-Encoding`. Loopback PHP handled 150 bounded requests at 1, 5 and 10 concurrent clients. Each 50-request batch returned zero errors, with p95 of 103, 356 and 685 ms respectively and peak request PHP allocation of 6 MiB. The timings describe one loopback worker.

| Mobile route | Phase 18.1 cold LCP, ms | Phase 21 cold LCP, ms | Phase 21 warm LCP, ms | Phase 21 cold TTFB, ms | Phase 21 cold SQL |
|---|---:|---:|---:|---:|---:|
| Homepage | 1,016 | 1,024 | 156 | 90 | 18 |
| Category | 904 | 912 | 132 | 60 | 18 |
| News article | 812 | 832 | 136 | 58 | 19 |
| Search | 892 | 936 | 152 | 72 | 16 |
| Bengali article | 824 | 868 | 132 | 64 | 19 |

The current mobile lab medians were below 2.5 seconds and all 30 navigation samples recorded zero CLS. Median click-to-ready times were 962 ms for menu open, 428 ms for search, 352 ms for language switching, 309 ms for sign-in form recovery, 307 ms for media picker open and 271 ms for close. The production field INP, Lighthouse and live edge remain unmeasured. A dedicated loopback MySQL instance restored a checksum-verified current schema, 24 migration records and two synthetic data rows. All 76 FK checks passed with zero orphans. The instance stopped after verification. The larger encrypted recovery rehearsal is Phase 20.1 evidence. Production backup, protected key recovery, restore time and restore point objectives remain open.

### Final regression and preservation

`php artisan test` passed **261 tests and 4,333 assertions in 63.90 seconds**, with zero failures, errors or skips. Composer strict validation, platform requirements and locked dependency audit, npm audit, route and configuration caching, asset builds and all five public asset fingerprints passed. The audits reported zero dependency advisories. PHP and JavaScript syntax passed for 329 tracked non-Blade PHP and 24 JavaScript files at baseline, plus the new regression and changed seeder. All 154 compiled Blade files passed PHP syntax. Scoped Pint passed for the changed seeder and new test. The application changes are `composer.json`, `database/seeders/FoundationReferenceSeeder.php` and `public/assets/css/admin-foundation.css`. The test is `tests/Feature/FoundationReferenceSeederTest.php`. The phase findings, setup instructions and acceptance references are in the root README and existing documents.

The development connection was read-only. The pre- and post-run development snapshots matched all 96 records, physical definitions, `.env` and the resolved application key. The test database returned to 26 migration/reference rows, with unchanged definitions, `.env.testing` and key. Fixture logins and state files were cleaned up, and Phase 21 listeners had stopped. The security regression identified no new critical or high-severity defect in the exercised paths. Detailed local QA evidence is private and Git-ignored under `storage/app/phase21/`.

### Phase 21 dependency summary and decision at close

| Dependency class | Outstanding acceptance |
|---|---|
| Software and further independent verification | Realistic per-action and provider failure coverage, account/role and language management scope, AI image/rights workflow, semantic duplicate/factual limitations, remaining social adapters/formats, LinkedIn organization posting, X attachment-aware reconciliation, configurable social templates/share controls, provider analytics, and cross-platform AI media disclosures. Review open ASVS password, cookie and session lifecycle controls. |
| Accounts, credentials and provider permissions | R2 private/public buckets and CDN, AI credentials/models/quotas and privacy/cost approval, approved real sources and feeds/search, SMTP, social OAuth/grants/destination rights and opted-in posting, Google site/ads.txt/CMP/account/reporting permissions and verified Search Console/Bing properties. |
| Owner policy | Privileged MFA and recovery, role grants, D09 deletion/410 and recovery criteria, D10 crawler choices, publisher/author identities, actual legal/privacy/sponsor policies, live ad/automation opt-in, external social correction/removal/expiry policy, and provider budget/rights decisions. |
| Browser/equipment | Native Safari, physical Android/iOS, screen readers, sequential WebKit keyboard link access, broader native zoom and managed-content WCAG verification. |
| Host, production and operations | cPanel PHP extensions, supported MySQL and least privilege, `public/` root, permissions and `APP_DEBUG=false`, HTTPS, trusted proxy/Cloudflare origin restrictions, R2 and ingress/egress, cache bypass and locks, worker and cron supervision, backup and recovery, off-host logs, alerts, monitoring and rollback drill. |
| Live results | Approved HTTPS discovery/canonicals/CDN and consent behavior, production security and availability, source fact-checking, provider billing/receipts, publisher verifications, indexing/Discover and actual field performance. |

Independent software, core functional integration and data integrity have isolated passing evidence. Security and accessibility remain partial. External integrations, production infrastructure and operational recovery are pending acceptance on the approved host. The earlier dependency register still provides phase-by-phase detail. Phase 22 can prepare the deployment only under separate authorization. The owner, security, provider and host gates must clear before public launch. [Detailed dependency register](#u-consolidated-phase-0920-dependency-register) · [Host verification](DEPLOYMENT.md#phase-21-handover)

## Phase 20.1 security coverage completion (2026-12-05)

### Baseline, static audit, secrets and supply chain

- **Pre-change baseline (`791a0b8`):** PHP `8.5.13`, Laravel `13.45.0`, MySQL `8.4.9`, Composer `2.8.12`, Node `v24.20.0`, npm `11.19.0`. Passed `256` tests (`4,044` assertions in `81.56s`); `155` routes (`126` admin, `1` public JSON API); `24` migrations; `52` physical tables; `76` foreign keys (`0` orphans); `global_privilege_entries=0`; `grant_option_entries=0`; `news_app_dev` baseline (`96` total rows / `70` non-session rows, `all_rows_sha256` `33156d4fcb66562a866ba1482144463e3f95aad0b81463976c44a71cf5fc3931`, `APP_KEY` prefix `036631a499ff4e4f`).
- **Static & template audit:** Scanned `app/`, `config/`, `bootstrap/`, `routes/`, `resources/views/`, `resources/js/`, and `public/assets/js/`: `0` `unserialize()`, `0` shell calls (`exec`/`proc_open`/etc.), `0` `eval()`, `0` `md5()`/`sha1()`, `0` weak PRNGs, `0` `env()` calls outside `config/`, `0` unguarded models, `0` unvalidated `$request->all()`, `0` `<base>` tags, `0` unsafe inline `<script>` JS (JSON-LD only, encoded with `JSON_HEX_*`), `0` inline `on*` handlers, and `0` `localStorage`/`sessionStorage`/prototype-pollution sinks in JS. `TrustProxies` keeps `at = null` and excludes `HEADER_X_FORWARDED_HOST`.
- **Offline secret & supply-chain checks:** Scanned all `505` Git-tracked files across `24` reachable commits (`0` real leaked secrets; `.env`/`.env.testing` ignored). Exact SHA-256 byte parity verified between `public/assets/vendor/*` and `node_modules/*` (`bootstrap.min.css` `9caac977a0af0c22`, `bootstrap.bundle.min.js` `4ad2ad30a7df1fa0`, `jquery.min.js` `42c9beb67d11f78e`) and `config/asset_versions.php` (`css/app.css` `16baf7861946ab5d`, `js/app.js` `cff16b21ba2a185d`). `composer validate --strict`, `composer check-platform-reqs`, `composer audit --locked` (`0` advisories across `82` prod / `31` dev packages), and `npm audit` (`0` across `30` packages) passed.

### Remediations (`P20.1-F01`–`F06`) & ASVS `5.0.0` reconciliation

- **`P20.1-F01`:** Global baseline `Content-Security-Policy` + `frame-ancestors 'self'` in `AttachSecurityHeaders` (preserving stricter route advertising CSPs).
- **`P20.1-F02`:** Private `Cache-Control: no-store, no-cache, must-revalidate, private`, `Pragma: no-cache`, and `X-Robots-Tag: noindex, nofollow` across `/admin*`, `/api/*`, `/advertising-preferences*`, and all `>= 400` responses including unmatched `/admin/*` 404s.
- **`P20.1-F03`:** CR/LF-sanitized `Authorization denied.` logging on HTTP `403`/`AuthorizationException`, expanded `$exceptions->dontFlash` (`credentials`, `verifier`, `client_secret`, `app_secret`, `access_token`, `refresh_token`, `private_key`), and expanded `AuditLogService` redaction (`credential`, `verifier`, `private_key`).
- **`P20.1-F04`:** Explicit `AdSenseTransport` `'verify' => true`, `'proxy' => ''`, and `1 MiB` (`1048576` B) body limit; `RedirectTarget` strict rejection of protocol-relative `//`, userinfo, and scheme/port mismatches against `config('app.url')`.
- **`P20.1-F05`:** Added non-executable `storage/app/public/.htaccess` (`Options -Indexes` + `<FilesMatch>` denial for `.php*`/`.phtml`/`.phar`/`.pl`/`.py`/`.cgi`/`.sh`/`.exe`/`.html?`/`.xhtml`/`.svg`; live Apache verification pending deployment).
- **`P20.1-F06`:** Ordered `$middleware->priority` in `bootstrap/app.php` so `EnsureActiveAdminAccess` and `Authorize` precede `SubstituteBindings`, preventing cross-domain `404` vs `403` ID-existence oracles.
- **OWASP ASVS `5.0.0` (253 L1/L2 rows — `0` `NOT RUN`):** Recorded in `storage/app/phase20_1/asvs-5.0.0-phase20.1-evidence.csv` (`133` `PASS — IMPLEMENTED AND VERIFIED`, `68` `NOT APPLICABLE — JUSTIFIED`, `29` `PARTIAL`, `9` `GAP — OPEN`, `6` `BLOCKED — EXTERNAL DEPENDENCY`, `1` `DEVIATION — APPROVED PHASE 04 POLICY`, `7` `BLOCKED — OWNER DECISION`). Reconciles `P20-T001`–`T160` locally verifiable items (`A`/`B`/`C`/`D` partially upgraded where codebase controls complete) while keeping MFA, external penetration testing, and live cPanel/Cloudflare acceptance gated. See [Security](SECURITY.md#phase-201-comprehensive-security-coverage--verification-2026-12-05).

### Concurrency, recovery rehearsal & Chromium verification

- **Concurrency & schedule rehearsal:** Two parallel OS PHP processes competing for `max_concurrent=1` AI reservation produced `["rejected", "reserved"]` (`CONCURRENT REQUEST LIMIT`, `ai_runs_count=1`); two parallel OS processes publishing the same approved revision produced `["conflict", "published"]` (`publication_events_count=1`). `GenerateAiRun` queue payload carried scalar `runId` without synthetic secrets; `php artisan schedule:list --env=testing` verified `news:automation-tick`, `news:social-tick`, and `news:retention-dry-run`.
- **Expanded isolated MySQL `8.4.9` recovery rehearsal:** Exported verified SHA-256 snapshot (`fa9483109f88e63a`) covering `52` tables, `76` FKs, and `110` synthetic multi-table rows across `41` populated tables into disposable `mysqld.exe` (`127.0.0.1:33320`, unique `server_uuid`) with `FOREIGN_KEY_CHECKS=1` enabled: `0` orphans, 100% DDL/row parity, `encrypted:array` decryption verified on `ai_providers`, `ai_runs`, `social_accounts`, `adsense_connections` under synthetic key, and fail-closed `DecryptException` verified on mismatched key (`snapshot_export 44.62 ms`, `schema_restore 1365.6 ms`, `data_restore 260.77 ms`, `verification 53.69 ms`, total `23815.72 ms`), followed by clean shutdown and `news_app_test` reset.
- **Playwright Chromium browser verification (`127.0.0.1:8015`, isolated `news_app_test`, `APP_DEBUG=false`, external network blocked):** Verified homepage & story (`200`, global CSP, `nosniff`, `SAMEORIGIN`, `strict-origin-when-cross-origin`), `/api/v1/system/status` cross-origin `Origin` header (`200`, absent `Access-Control-Allow-Origin`, `no-store`), guest `/admin/settings/seo` (`302 -> /admin/login` with `type="password"`), disabled `/admin/forgot-password` (`404` `no-store`), unmatched `/admin/nonexistent-phase20-1-probe` (`404` `no-store`), invalid CSRF `POST` (`419` `no-store`), scoped `articles.manage` editor (`200` on `/admin/articles` & draft edit; `403` generic error UI with `no-store` across `/admin/settings/seo`, `/admin/ai/providers`, `/admin/social`, `/admin/ads/reporting`, `/admin/media`), logout replay invalidation, owner full access across all sections, and `#media-picker-modal` same-origin `<iframe>` + `postMessage` selection with `0` CSP violations, `0` page errors, and `0` blocked external requests.
- **Regression suite:** Full isolated suite passed **260 tests and 4,326 assertions** (`0` failures/errors/skips).

**PHASE 20.1 — INDEPENDENT SECURITY VERIFICATION COMPLETED**
**PHASE 20 — PARTIALLY COMPLETE**

## Phase 20 security audit and verification

### A–C. Execution scope, fresh baseline and threat model

The authorized workspace was `E:\news new`, with a clean checkout at `d944185` before the change. PHP 8.5.13, Laravel 13.45.0, MySQL 8.4.9, Composer 2.8.12, npm 11.19.0 and Git 2.56.1.windows.2 were used. The fresh isolated baseline passed **252 tests and 4,016 assertions** in 69.52 seconds, with zero failures, errors or skips. It registered 157 routes and 24 applied migrations. Development and isolated definitions matched at 52 physical tables and 76 foreign keys. Preflight matched the APP_KEY fingerprint and 91 original development record fingerprints.

Active verification was limited to ordinary application workflows and defensive regression on `127.0.0.1:8014` and MySQL `news_app_test`. Development MySQL access was read-only for identity, grants, schema and preservation checks. Browser verification used guest, synthetic editor and synthetic owner identities, with browser egress blocked by the harness. The comparison made 40 sequential top-level requests per revision, with request timeouts of 3.5–5 seconds. The role run made 17 explicit checks plus synthetic sign-in and picker interactions. Each fixture run checked its database and cleaned up its records. No active penetration scan, exploit development or reproduction, or third-party target testing was performed. This covers code review, ordinary browser use, negative authorization checks, deterministic provider fixtures and defensive test assertions. [Assets, STRIDE and trust boundaries](SECURITY.md#assets-and-trust-boundaries)

### D–E. OWASP v2025 and ASVS 5.0.0

The independent assessment used the official OWASP Top 10:2025, ASVS 5.0.0, OWASP API Security Top 10:2023, Web Security Testing Guide and GenAI guidance. ASVS Level 2 is the target. The recorded checks cover selected controls and routes. [OWASP Top 10](https://top10.owasp.org/) · [ASVS 5.0.0](https://asvs.owasp.org/) · [API Security](https://owasp.org/API-Security/) · [WSTG](https://wstg.owasp.org/) · [GenAI Security](https://genai.owasp.org/)

| Top 10 category | Scope and actual evidence | Acceptance |
|---|---|---|
| A01 Broken Access Control | Route inventory, session/role tests, owner/editor/guest access checks, scoped media and reporting paths | Partial. Complete object and role coverage remains open. |
| A02 Security Misconfiguration | Corrected public API CORS, production debug and cookies, unused signed local file routes and early cache directives | Partial. Host headers, CSP, TLS and configuration parity need evidence. |
| A03 Software Supply Chain Failures | Lockfile audits, platform verification, asset fingerprints, build syntax and limited Git secret scan | Partial. Release signing, dependency provenance and automated secret-scanning coverage remain open. |
| A04 Cryptographic Failures | APP_KEY fingerprint, tests for hidden ciphertext and password hashing, production Secure and HttpOnly flags | Partial. Cookie naming, key lifecycle, encrypted backup control and live TLS need verification. |
| A05 Injection | Reviewed raw query bindings and unescaped render sites, existing CMS sanitizer, fixed transport, XML and media tests | Partial. Coverage does not include all reachable data flows. |
| A06 Insecure Design | STRIDE, editorial and retention gates, reservation and review pause, provider defaults disabled | Partial. Privileged MFA, workflow abuse cases and owner approvals remain open. |
| A07 Authentication Failures | Login, logout, rate limits, disabled accounts, recovery and session hash checks. Token flash and referrer corrections verified. | Partial. Privileged MFA and actual mail/session infrastructure remain open. |
| A08 Software or Data Integrity Failures | Exact revision and provider payload checks, queue uniqueness, image rewriting and backup digest | Partial. Dependency signature/provenance and complete system recovery need evidence. |
| A09 Security Logging and Alerting Failures | Structured audit and redaction, actor/event tests, private evidence handling | Partial. Exhaustive authorization logging, external retention and alert routing are unverified. |
| A10 Mishandling of Exceptional Conditions | Existing exception, timeout/unknown outcome, stale-write and cache-outage tests. Updated early admin response policy. | Partial. Target-worker resource limits and complete fault coverage remain open. |

The official ASVS CSV supplied 253 Level 1 and Level 2 identifiers. The private traceability worksheet records two verified, 17 partial, one external blocker, one owner-decision blocker, seven WebRTC exclusions based on the route and feature inventory, and 225 requirements without completed applicability and evidence review. The worksheet indexes gaps and does not establish Level 2 conformance.

| ASVS control | Evidence and status | Remaining action |
|---|---|---|
| V1.2.4, V1.3.1 | Query binding review and existing rich-text sanitizer tests. Partial. | Evaluate the full data-flow inventory and sanitizer assurance. |
| V3.3.1, V3.3.4 | Application session flags forced in production config. Partial. | Verify production browser cookies and the required naming and scoping. |
| V3.4.2 | Status GET and preflight send no CORS allow-origin or credential permission. Verified. | Review any future approved cross-origin clients. |
| V3.4.1, V3.4.3, V3.4.6 | Host HSTS pending. Scoped ad CSP and baseline frame headers reviewed. Partial. | Verify host policy and complete application CSP and frame-ancestors coverage. |
| V3.4.5, V6.4.3 | Recovery token excluded from old input. Recovery and OAuth callback use no-referrer. Existing reset completion and one-use tests passed. Partial. | Verify HTTPS mail, token-bearing log redaction and the approved MFA recovery policy. |
| V5.2.2 | Existing managed image validation and rewriting regression passed. Verified within supported upload scope. | Reassess when supported media types change. |
| V6.3.3 | Privileged MFA requires owner decision. Blocked. | Approve an MFA plan or formally review mitigations against the release target. |
| V7.2.4, V7.4.1 | Existing sign-in and logout session tests. Partial. | Verify all reauthentication and live session-expiry paths. |
| V8.2.1, V8.2.2 | Route permissions and representative object checks, with direct guest/editor/owner verification. Partial. | Complete action-by-role and object matrix. |
| V13.4.2, V16.5.1 | Laravel production debug guard and generic HTML/JSON errors. Partial. | Verify other components and production errors. |
| V14.2.1, V16.3.2 | Recovery/OAuth URL and application audit review. Partial. | Verify URL logging and failed-authorization logging end to end. |

### F–H. API, AI and finding register

The route inventory classifies the single v1 JSON API as public-config, read-only and rate-limited. HTML admin mutations use web authentication, action permissions, request validation and CSRF. API1/2/3/5 follow the sampled object, session, field-validation and function checks. API4/6 follow existing rate limits, budgets, confirmation and human publication gating. API7 and API10 rely on approved endpoints or registry-controlled sources, TLS, redirect denial, response limits and validation. API8/9 were reviewed using effective CORS/cache headers and the registered route list. Coverage remains partial by category. AI input and provider output are treated as data. The transport loads protected credentials at execution, uses fixed provider endpoints and bounds responses. Tests exercise schema and evidence checks, prompt-injection safeguards and output that remains advisory or unpublished. Semantic misclassification and actual provider data handling remain residual risks.

| ID | Classification | Source and correction | Retest |
|---|---|---|---|
| P20-F01 | Medium, recovery-token handling | Laravel validation could flash the conventional reset `token` input. Excluded reset and CSRF token fields from validation flash. Recovery and social callbacks use no-referrer. | Synthetic recovery form validation retained email, excluded the reset token, and preserved valid one-use reset and session behavior. |
| P20-F02 | Low, unnecessary cross-origin read permission | Laravel's default CORS configuration sent a wildcard on the public status endpoint. Added the explicit same-origin API policy. Public status payload and rate limiting were preserved. | Chromium observed wildcard → absent. PHPUnit verified normal GET and preflight without allow-origin or credentials. |
| P20-F03 | Low, private redirect cache policy | Early auth response could return ahead of the route cache middleware. Ordered private cache handling ahead of session and authentication. Global headers wrap canonical-host rejection. | Browser guest redirect changed from private/no-cache to private/no-store. Guest, editor and owner checks retained intended permissions and cache policy. |
| P20-F04 | Medium, production misconfiguration exposure | Production previously accepted contradictory debug and cookie flags. Production now forces debug off and application session cookies to Secure and HttpOnly. | Isolated application configuration test verified conflicting values cannot override the production defaults. |
| P20-F05 | Low, unused signed storage surface | Removed unused local-disk reader and writer registrations. Managed storage and authorized previews use existing routes. | Route assertions verified both names absent and the protected media preview present. |
| P20-F06 | Medium, test database isolation | The feature test base could reach transaction setup with a stale or incorrect effective database configuration. It now requires the dedicated loopback MySQL target and rejects connection URLs before fixture setup. | A private test run with an incorrect database in Laravel's configuration cache was rejected before test transactions. |

No critical or high vulnerability was confirmed in this defensive review. Missing verification, including active offensive checks and production, leaves overall acceptance open.

### I–S. Security boundaries, operations and recovery

| Area | Evidence | Remaining |
|---|---|---|
| Authentication, RBAC and object authorization | The final inventory has 155 routes, including 126 admin routes and one API route. Six admin routes are guest sign-in or gated recovery. Protected actions retain auth, session pinning and active admin checks where applicable. Browser tests verify five matching editor denials and owner grants, an allowed editor article list and guest redirects. | Complete authorization trace from every management button to object checks and audit effects. Privileged MFA and production recovery. |
| Secrets and encryption | Real environment files are ignored. Tracked environment examples were reviewed. The conditional provider transport and encrypted hidden models retain existing boundaries. An exact-format Git signature search in the tree and history reported no matches across 23 reachable commits. No real value was printed or sent to a scanner. | Broader historical secret detection, key management and host backup ACLs. |
| Request, template, SQL, XML and transport | Reviewed constant raw expressions and bound user inputs, Blade escape and sanitizer sites, schema-based validation, byte caps, fixed egress options and XML parser safeguards. Existing suites cover injection defenses, CSRF, URL rules, XML handling and external response failure. | Complete static data flow review and host-specific proxy/transport acceptance. |
| Media and storage | Existing decoded image validation, managed keys and gated preview are covered by the full suite. Local framework storage routes were removed. | Live private/public R2 isolation, CDN purge and production media handling. |
| Social and OAuth | Existing tests cover actor/session-bound one-use state, X PKCE, scopes, encrypted staging, account lifecycle and duplicate/unknown outcomes. Social callback referrer policy adds defense in depth. | Actual grants, live revocation and provider capability. |
| Advertising and privacy | Existing fixtures cover consent, deny by default, scoped policy, normalized configuration, read-only reporting grants and private report data. | Certified CMP and live AdSense, reporting consent, infrastructure and disclosures. |
| Database | Loopback development and test identities verified. Neither tested principal listed global privileges beyond USAGE or grant option. Before/after definitions, data fingerprint and orphan verification are recorded below. | Dedicated least-privilege production runtime and separate migration grants. |
| Cache, queue and scheduler | Existing cache-generation, stale-writer, outage and consent regression passed in the full suite. A fresh isolated scheduled run used database workers and synthetic transport. It created one run, saw an ID-only queue job, completed research, paused in `waiting_review` and left zero pending jobs. Two PHP processes competing for a synthetic reservation produced one reservation and one concurrency-limit result. | Production shared cache, worker hard timeout and scheduler monitor. |
| Git and dependency integrity | Composer strict validation, platform checks and locked audit passed with no reported advisories or abandoned packages. npm audit reported zero advisories. Scoped Pint and Git diff checks passed. | External SAST/secret scanning, build provenance and release signing. |
| Backup and recovery | Fresh SHA-256 matched the restricted Phase 14.2 development backup manifest. A separate loopback MySQL 8.4.9 instance verified the current test schema, 24 migration rows, two linked synthetic rows, 76 foreign keys and zero orphans. The exported snapshot's checksum matched. | Full application-data and encrypted-data recovery, production retention, off-host copy, approved RTO/RPO and operator rehearsal. |
| Cloudflare and cPanel | Reviewed the approved stack, application flags and original runbook. Deployment evidence stays open for origin/TLS, logging, cache, jobs and backups. | Execute the host verification only under separate authorization. |

### T–W. Browser, regression, performance and modifications

Headless Chromium 159.0.8154.6 verified 17 targeted access, policy and response checks plus sign-in and an accessible media picker Escape sequence. An unauthenticated form submission without its CSRF token returned 419 and no-store. Disabled recovery returned 404. The first role harness picked the nonexistent `/admin/ai` URI. The retest used the registered `/admin/ai/providers` route. The passing run recorded no browser exceptions or outside requests. Native Chromium Tab/Enter bypass on public home and admin sign-in remained valid. Wider native browser, device and assistive-technology coverage remains in the Phase 19 register.

Each comparison route ran seven loopback browser navigations at 390 × 844. Homepage median TTFB and DOM-content-loaded timings were 64.3 → 57.6 ms and 95.4 → 86.7 ms. Admin sign-in measured 42.5 → 33.7 ms and 71.5 → 69.0 ms. These short samples show no measured slowdown in the two routes. They do not isolate SQL, authentication, cache, rate-limit or JavaScript overhead.

The final isolated MySQL suite exited successfully with **256 tests and 4,044 assertions** in 79.50 seconds. There were zero failures, errors or skips. Composer validation and platform checks, locked dependency audits, scoped Pint and syntax checks passed. The isolated build cached configuration and routes and passed syntax checks for all 154 compiled Blade templates. Development and test definitions matched after QA, with 24 migrations, 52 physical tables, 76 foreign keys and zero orphans. The APP_KEY fingerprint and all 91 original development record fingerprints matched. The pre-existing additional development session was still the only runtime addition outside that original set. Browser and automation fixtures were cleaned up.

The restore target was a disposable MySQL instance bound to `127.0.0.1:33320` with a separate data directory and instance UUID. The snapshot contained the isolated schema, migration metadata and two synthetic linked records. The initial harness used a listener check that missed the ready instance. A second attempt exposed differing charset presentation between the default server settings. The passing run matched the schema collation, normalized equivalent charset declarations and verified the restored table definitions, row values and all foreign-key relationships with checks enabled. The instance was shut down and temporary login material was removed.

Managed changes affect security headers and middleware order, application/session/filesystem/CORS configuration, test database isolation, recovery and security contract tests, and existing project docs. Git lists the exact files. No migrations were added. Private artifacts and the full identifier traceability worksheet remain under `storage/app/phase20/`.

### X–Z. Coverage, acceptance and next phase

| Owner test inventory | Phase 20 disposition |
|---|---|
| P20-T001–T020 Environment, secrets and authentication | Baseline, browser sessions, production config, recovery tests and limited secret scan recorded. Live recovery, exhaustive secret checks and MFA remain open. |
| P20-T021–T050 Authorization, APIs and injection | Route inventory, representative guards, defensive request tests, CORS and query/render review recorded. Complete action, object and input matrix remains open. |
| P20-T051–T070 Transport and browser security | Source review and isolated network, cache and header evidence. Active vulnerability reproduction, host TLS, full CSP and provider network verification were outside this evidence. |
| P20-T071–T100 Media, AI and editorial | Existing defense regression plus fresh queue/worker and concurrency evidence. Actual storage and provider behavior remain open. |
| P20-T101–T130 Social, ads and privacy | Existing isolated contract tests, cache boundaries and browser access verified. External grants, consent and host behavior remain open. |
| P20-T131–T160 Database, cache, operations and recovery | Fresh preservation, isolated schema/synthetic restore, dependency audits, tracked secret checks, browser access and regression evidence. Full application-data recovery, monitoring, host acceptance and full ASVS application remain open. |

| Acceptance gate | Status | Remaining action |
|---|---|---|
| A. Scope and baseline | Verified | Apply the same isolation guards to subsequent verification. |
| B. Vulnerability assessment | Partial | Complete applicable control and endpoint coverage. |
| C. Secure implementation | Targeted fixes verified | Resolve privileged MFA and remaining applicability and implementation review. |
| D. Operational security | Partial | Verify end-to-end protected-data restore, logs, monitoring and target-host workers. |
| E. Quality verification | Verified for the recorded isolated suite | Native device and assistive-technology dependencies remain. |
| F. Production security | Pending external and owner approval | Verify the authorized host, policy approvals and live dependencies. |

The confirmed local issues were corrected and retested. Complete applicable ASVS Level 2 coverage, privileged MFA, live security controls and production recovery remain open in the [consolidated Phase 09–20 dependency register](#u-consolidated-phase-0920-dependency-register). Isolated Phase 21 integration and debugging can proceed after separate authorization. Production launch is approval-gated.

**PHASE 20 — PARTIALLY COMPLETE**

## Phase 19 responsive and accessibility verification

### Environment, baseline and design

The authorized workspace was `E:\news new`, based on Phase 18.1 commit `4136701`. PHP 8.5.13, Laravel 13.45.0, MySQL 8.4.9, Bootstrap 5.3.9 and jQuery 3.8.0 were used. The fresh MySQL baseline passed 250 tests and 4,001 assertions in 57.13 seconds. The browser data used the isolated `news_app_test` corpus, fixture media, test accounts, cache and sessions. The 91 original development record fingerprints and the application key were recorded before testing.

Compared the owner-approved public PNG, the thumbnail in `News Publishing Dashboard.make` and the private run's desktop/mobile screenshots. The public shell, search hero, categories, stories, featured news, lists and footer use the existing hierarchy. Administration follows the owner's red/white/black sidebar and list requirement. This was a structural visual review. The interactive design prototype and a pixel-difference threshold were outside the comparison.

### Reproduced findings and corrective retests

| Reproduced finding | Correction | Verification |
|---|---|---|
| The public skip link moved the viewport while focus stayed outside main. Administration lacked a skip link. | Made `main` a focus target and added the existing bypass pattern to admin and sign-in. | Enter moved focus to main. Chromium accessibility tree exposes the skip link and main landmark. |
| Escape left mobile navigation open, and disabling JavaScript hid all primary mobile links. | Added Escape handling and a CSS scripting-disabled fallback for the original list. | Space opens it, Escape closes it and returns focus. Two fixture navigation links were visible with JavaScript disabled. |
| Empty article media links appeared on results, category and related cards. | Removed links around placeholders and gave linked photos the article headline as their name. | Rendered link scan found no unnamed links on the tested templates. |
| Escape handled by the parent modal did not reach focus in the media picker frame. | Forwarded Escape within the same origin and checked the source frame and selected field. Kept Bootstrap's close and focus lifecycle. | Focused the iframe search field, dismissed with Escape and verified the opener after the modal and backdrop finished closing. |
| Validation copy and invalid controls had incomplete associations. Some wide tables had no named focusable wrapper. | Associated shared controls with server errors, focused the summary, improved input borders and named table scroll regions. | Browser sign-in and form failure, keyboard table scroll and representative contrast checks below. |
| The earlier geometry scan counted intentionally clipped story-strip items as page overflow. | Classified the scroll strip separately and focused its last story link. | Keyboard focus scrolled the item into the visible portion of the strip. No unintended page overflow appeared in the corrected matrix. |

### Browser, viewport and input results

| Environment | Actual evidence | Status |
|---|---|---|
| Playwright Chromium 159.0.8154.6, Windows | 60 rendered responses and 272 viewport, spacing or enlargement cases. App workflows included disclosure, searchable lists, locale switching, pagination, sign-in and picker dismissal. | Verified for sampled routes and workflows |
| Google Chrome 158.0.8127.108, Windows | Installed branded binary, 60 responses and 28 geometry cases. | Verified for sampled routes and workflows |
| Microsoft Edge 158.0.4370.45, Windows | Installed branded binary, 60 responses and 28 geometry cases. | Verified for sampled routes and workflows |
| Mozilla Firefox 161.0.1, Windows | Installed branded binary via WebDriver BiDi, 24 page/viewport checks and owner sign-in. | Verified for sampled routes |
| Playwright Firefox 159.0, Windows | 60 responses and 28 geometry cases. Keyboard bypass, navigation and picker dismissal, pagination, Bengali switching and sign-in passed. | Verified for sampled routes and workflows |
| Playwright WebKit 27.2, Windows | 60 responses and 28 geometry cases. Bengali switching, pagination, sign-in, picker dismissal, skip-link activation and menu Escape passed. The bypass and menu tests explicitly focused their links. | Verified for sampled rendering and actions. Sequential keyboard link reachability remains open |
| Apple Safari, physical Android and iOS | Pixel 7 and iPhone 13 viewport/touch profiles opened the menu in Chromium. Apple hardware, Android Chrome and iOS Safari on physical devices were unavailable. | Emulation verified. Physical devices and Safari NOT RUN |
| Screen readers | Narrator executable was present. Actual speech output and complete screen-reader workflows were not captured. NVDA, VoiceOver and TalkBack were unavailable for verification. AX-tree checks are listed separately. | NOT RUN for actual assistive technology |

The matching Firefox and WebKit binaries were downloaded with the existing Playwright 1.66.0-alpha-2026-11-18 CLI into the ignored QA directory. WebKit's Windows harness skipped a bare HTML anchor with both Tab and Alt+Tab. The app skip link and an open menu link handled Enter and Escape as expected once focused. The iPhone 13 WebKit profile also opened the menu at 390 × 664 through Playwright input. It reported zero hardware touch points. Native Safari keyboard and touch behavior still requires Apple-device verification. [Playwright WebKit keyboard discussion](https://github.com/microsoft/playwright/issues/44323)

The Chromium matrix includes 320–2,560 CSS pixels, both orientations and checks around the 576, 768, 992, 1,200, 1,400 and 1,700 breakpoints. Eight representative screens were checked at 320 CSS pixels for reflow, with increased line/word/letter spacing and separately at 200% root text size. Chromium's native tab zoom ran at 100%, 200% and 400% across nine representative public and admin pages, for 27 passing cases. The content width at 400% was 320 CSS pixels. Admin sign-in's skip link also moved focus to main at 400%. Assistive-technology font settings and broader native zoom coverage remain open. The named table panels and story strip have intentional local scrolling. Automated DOM checks covered main landmarks, headings, labels, IDs, image `alt` attributes and link names. An AX-tree check verified the admin skip link and main landmark.

An isolated axe-core 4.14.1 scan ran applicable WCAG A/AA rules across 34 public and admin states at 320 and 1,440 CSS pixels. The final stable-state scan found zero rule violations. Sixteen states had items marked for manual review, including color contrast and pagination labels. The first picker scan sampled Bootstrap's fade while the text and background were partly transparent. The two contrast flags cleared after the modal became fully opaque and focus reached its close button. The scan used an ignored QA directory and a browser test script. The app's Content Security Policy stayed enabled.

### Keyboard, localization, contrast and target samples

Seven supplemental Chromium checks passed. They covered reduced motion, a Bengali 404 page and its document language, FAQ question/answer semantics, keyboard scrolling in the media table, shared CMS error focus and its field description, CSRF expiry recovery and editor denial on an owner settings route. The FAQ fixture initially used the wrong locale scope and rendered no questions. The corrected fixture exercised the real published-page query. The English/Bengali article switch reached the equivalent verified translation. Page language and the alternate language button were checked in the rendered document.

Solid-color ratios were 6.03:1 for brand red on white, 18.42:1 for white text against the hero base color, 18.88:1 for the search button and 6.47:1 for the active admin label. The updated admin input border measured 4.54:1 against white. The hero gradient and artwork require separate visual review. Sampled targets were 44 × 44 CSS px for the mobile menu, approximately 80 × 36 for the locale button, 90 × 44 for search and 366 × 46 for an admin navigation link. Keyboard walkthroughs were scripted with real input events. Complete manual screen-reader journeys remain open.

### Mobile performance regression

Phase 18.1 and Phase 19 used the isolated Apache 2.4.68 loopback profile and Chromium 159.0.8154.6. The viewport was 390 × 844 at DPR 2, with 3× CPU slowdown, 40 ms configured latency, 1.6 Mbit/s downstream and 0.75 Mbit/s upstream. There were three cold contexts and corresponding warm reloads per route. Table values are medians. The request count covers the document and recorded resources.

| Route | Cold TTFB, ms | Cold FCP, ms | Cold LCP, ms | Warm LCP, ms | Cold requests | Cold SQL | Phase 19 DOM nodes |
|---|---:|---:|---:|---:|---:|---:|---:|
| Home | 84.7 → 102.3 | 1,016 → 1,032 | 1,016 → 1,032 | 180 → 164 | 12 → 13 | 18 → 18 | 504 |
| Category | 58.5 → 65.3 | 904 → 916 | 904 → 916 | 140 → 152 | 8 → 8 | 18 → 18 | 268 |
| News article | 55.4 → 60.3 | 812 → 832 | 812 → 832 | 144 → 148 | 8 → 8 | 19 → 19 | 139 |
| Search | 73.9 → 64.0 | 892 → 960 | 892 → 960 | 152 → 148 | 11 → 11 | 16 → 16 | 290 |
| Bengali article | 50.2 → 55.2 | 824 → 876 | 824 → 876 | 136 → 140 | 8 → 8 | 19 → 20 | 114 |

All five cold mobile LCP medians were below 2.5 seconds. The initial Phase 19 search LCP changed from a text candidate to the first result image and measured 1,096 ms. The retest prioritized that image and measured 960 ms. No unexpected layout shift or post-FCP blocking was observed in these samples. The five public gzip CSS/JS bodies totaled 88,552 → 88,797 bytes. The extra home request was an image resource. Bengali cold SQL ranged from 19 to 22 across three runs and included one settings cache miss. Warm Bengali SQL stayed at 18. Phase 19 cold Chromium script duration medians were 44–49 ms across these routes. Phase 18.1 did not record DOM node count or script duration. The observed results are local lab measurements. Production field Core Web Vitals and Lighthouse measurements remain open. [Web Vitals](https://web.dev/articles/vitals)

| Interaction | Click-to-ready median, ms | Median of maximum Event Timing entry, ms |
|---|---:|---:|
| Open mobile menu | 980 → 957 | 32 → 40 |
| Submit search | 457 → 423 | — |
| Switch article language | 368 → 362 | — |
| Submit admin sign-in | 315 → 335 | — |
| Open media picker | 312 → 325 | 24 → 32 |
| Close modal | 277 → 281 | 24 → 16 |

Each interaction had three comparable samples per revision. Click-to-ready includes automation, navigation or UI transition time. The Event Timing comparison uses entries with a 16 ms reporting threshold in the same document. It leaves field INP open.

### WCAG 2.2 A and AA criterion acceptance

Each status applies to the stated scope and evidence. Partial criteria still require broader complete-process or manual evidence. [WCAG 2.2](https://www.w3.org/TR/WCAG22/) · [WAI evaluation guidance](https://www.w3.org/WAI/test-evaluate/) · [ARIA authoring patterns](https://www.w3.org/WAI/ARIA/apg/) · [Bootstrap modal behavior](https://getbootstrap.com/docs/5.3/components/modal/) · [Playwright emulation](https://playwright.dev/docs/emulation)

| WCAG criterion | Applicable scope | Test method and evidence | Status | Remaining action |
|---|---|---|---|---|
| 1.1.1 Non-text Content | News cards, branding, media and ads | Rendered scan verified `alt` attributes and named links. Sampled captions and fallback. | PARTIAL — COVERAGE INCOMPLETE | Review alt quality for actual editorial and provider assets. |
| 1.2.1 Audio-only and Video-only | Time-based media | Reviewed rendered templates and authorized image-only fixtures. | NOT APPLICABLE — JUSTIFIED | Reassess when audio or video is introduced. |
| 1.2.2 Captions (Prerecorded) | Prerecorded media | No prerecorded media in the implemented page scope. | NOT APPLICABLE — JUSTIFIED | Reassess when prerecorded media is introduced. |
| 1.2.3 Audio Description or Media Alternative | Prerecorded video | No prerecorded video in the implemented page scope. | NOT APPLICABLE — JUSTIFIED | Reassess when prerecorded video is introduced. |
| 1.2.4 Captions (Live) | Live media | No live media player in the implemented page scope. | NOT APPLICABLE — JUSTIFIED | Reassess when live media is introduced. |
| 1.2.5 Audio Description (Prerecorded) | Prerecorded video | No prerecorded video in the implemented page scope. | NOT APPLICABLE — JUSTIFIED | Reassess when prerecorded video is introduced. |
| 1.3.1 Info and Relationships | Landmarks, forms, tables, FAQ | DOM scan, named scroll regions, form error associations and fixture FAQ. | PARTIAL — COVERAGE INCOMPLETE | Verify all populated tables and views with assistive technology. |
| 1.3.2 Meaningful Sequence | Page reading, cards and forms | Keyboard observations and visual review of shared layouts at sample widths. | PARTIAL — COVERAGE INCOMPLETE | Verify screen-reader order on complete pages and live ad states. |
| 1.3.3 Sensory Characteristics | Instructions | Inspected named navigation, form descriptions and text instructions for media scrolling. | PARTIAL — COVERAGE INCOMPLETE | Review all managed content and error forms. |
| 1.3.4 Orientation | Representative public/admin screens | Portrait plus 844 × 390 emulated landscape passed geometry checks. | PASS — VERIFIED | Physical rotated devices remain untested. |
| 1.3.5 Identify Input Purpose | Email and password fields | Sign-in has `username` and `current-password` autocomplete. | PARTIAL — COVERAGE INCOMPLETE | Check completed recovery and autofill on supported devices. |
| 1.4.1 Use of Color | Navigation, statuses and validation | Active links have state markup. Errors and ad/form statuses have text. | PARTIAL — COVERAGE INCOMPLETE | Review additional badges and live states. |
| 1.4.2 Audio Control | Auto-playing audio | No player or automatically playing audio in the tested app. | NOT APPLICABLE — JUSTIFIED | Reassess future audio and approved ad formats. |
| 1.4.3 Contrast (Minimum) | Text and essential controls | Computed known solid colors on selected controls and backgrounds. | PARTIAL — COVERAGE INCOMPLETE | Check all states, imagery and gradients. |
| 1.4.4 Resize Text | Representative screens | Chromium root text at 200% with 320 px reflow. | PASS — VERIFIED | Broader browser text-only enlargement remains open. |
| 1.4.5 Images of Text | Artwork, ads, text UI | Public headlines and UI are HTML text. Fixtures include image-based ad artwork. | PARTIAL — COVERAGE INCOMPLETE | Review actual advertiser artwork and accessible alternatives. |
| 1.4.10 Reflow | Public/admin templates | Narrow geometry, local scroll regions and native Chromium zoom to 400% across nine pages. | PARTIAL — COVERAGE INCOMPLETE | Native zoom across other engines and additional populated screens. |
| 1.4.11 Non-text Contrast | Inputs, borders and focus | Updated administrative control outline and checked representative border contrast. | PARTIAL — COVERAGE INCOMPLETE | Measure every required focus, selected and invalid state. |
| 1.4.12 Text Spacing | Eight page layouts | Applied line, letter, word and paragraph spacing overrides at 320 px. | PASS — VERIFIED | Check more long editorial and administrative content. |
| 1.4.13 Content on Hover or Focus | Focus-revealed skip links and browser UI | Keyboard bypass and dismissible existing disclosures examined. | PARTIAL — COVERAGE INCOMPLETE | Review remaining transient states and live provider UI. |
| 2.1.1 Keyboard | Menus, forms, dialog and tables | Tab, Enter, Space, Escape and horizontal arrow navigation on fixtures. | PARTIAL — COVERAGE INCOMPLETE | Repeat all complete processes with keyboard alone. |
| 2.1.2 No Keyboard Trap | Bootstrap picker and embedded media list | Escape within same-origin frame, close and focus restoration passed. | PASS — VERIFIED | Verify additional browser-engine and assistive-technology combinations. |
| 2.1.4 Character Key Shortcuts | App-level printable key shortcuts | No printable shortcut implemented in the inspected public or admin scripts. | NOT APPLICABLE — JUSTIFIED | Review any future shortcut. |
| 2.2.1 Timing Adjustable | Session and transient operations | Expired-session recovery exercised. Existing time limits preserved. | PARTIAL — COVERAGE INCOMPLETE | Review session duration, advance warnings and any applicable exception. |
| 2.2.2 Pause, Stop, Hide | Moving or updating content | Reduced-motion and static fixture render tested. | PARTIAL — COVERAGE INCOMPLETE | Verify actual provider ad motion or updates. |
| 2.3.1 Three Flashes or Below Threshold | Public effects and media | No flashing observed in the inspected interface and tested fixtures. | PARTIAL — COVERAGE INCOMPLETE | Check production artwork and provider creatives. |
| 2.4.1 Bypass Blocks | Public and admin shells | Public and admin sign-in keyboard activation moved focus to main. Admin landmarks were exposed in the AX tree. | PASS — VERIFIED | Screen-reader landmark navigation remains open. |
| 2.4.2 Page Titled | 60 representative responses | Scanned rendered titles including error pages. | PASS — VERIFIED | New or unpublished states still need title checks. |
| 2.4.3 Focus Order | Menu, sign-in, modal and forms | Measured focus destination on bypass, dismiss and validation. | PARTIAL — COVERAGE INCOMPLETE | Review long complete workflows and platform variations. |
| 2.4.4 Link Purpose (In Context) | Article cards and navigation | Corrected empty names, rendered DOM scan. | PARTIAL — COVERAGE INCOMPLETE | Review owner-configured and editorial links. |
| 2.4.5 Multiple Ways | News discovery | Verified navigation, category routes and search. | PASS — VERIFIED | Check discoverability of production-authored legal and custom pages. |
| 2.4.6 Headings and Labels | Public/admin templates and forms | One main heading in sampled responses and visible control label scan. | PARTIAL — COVERAGE INCOMPLETE | Review all headings and labels with real content. |
| 2.4.7 Focus Visible | Controls and scroll regions | CSS focus ring and browser keyboard operation. | PARTIAL — COVERAGE INCOMPLETE | Inspect all focus states, including high-contrast themes. |
| 2.4.11 Focus Not Obscured (Minimum) | Dialog, local story strip and platform navigation | Focus restored after dismissal and last story scrolled into view. | PARTIAL — COVERAGE INCOMPLETE | Repeat across all focusable controls and live ad states. |
| 2.5.1 Pointer Gestures | Navigation and scrolling | Native tap and keyboard alternatives in device emulation. | PASS — VERIFIED | Physical gestures and third-party widgets remain untested. |
| 2.5.2 Pointer Cancellation | Buttons and persistent forms | Action handlers use clicks and native form submission. | PARTIAL — COVERAGE INCOMPLETE | Verify cancelled touches on physical devices. |
| 2.5.3 Label in Name | Menu, picker and form controls | Visible control text is retained in sampled spoken names. | PARTIAL — COVERAGE INCOMPLETE | Review all icon-only and custom controls. |
| 2.5.4 Motion Actuation | App controls | No device-motion trigger found in the inspected application scripts. | NOT APPLICABLE — JUSTIFIED | Reassess future motion-controlled UI. |
| 2.5.7 Dragging Movements | App controls | No drag-required operation found in the inspected interfaces. | NOT APPLICABLE — JUSTIFIED | Reassess any future drag-to-reorder UI. |
| 2.5.8 Target Size (Minimum) | Mobile navigation, auth and admin | Measured representative controls against 24 × 24 CSS pixels. | PARTIAL — COVERAGE INCOMPLETE | Confirm all targets or applicable spacing/inline exceptions. |
| 3.1.1 Language of Page | English and Bengali pages | Verified both `lang` values including article and localized error. | PASS — VERIFIED | Check published articles and policy routes on the approved host. |
| 3.1.2 Language of Parts | Locale selector and editorial content | Native locale labels mark their own language. | PARTIAL — COVERAGE INCOMPLETE | Mixed-language articles and managed text require review. |
| 3.2.1 On Focus | Bypass, forms and menu | Tab navigation did not submit or switch language. | PASS — VERIFIED | Check additional form controls and states. |
| 3.2.2 On Input | Filters, preferences and CMS settings | Explicit submits and expected input changes observed. | PARTIAL — COVERAGE INCOMPLETE | Review linked selectors and other administration forms. |
| 3.2.3 Consistent Navigation | Shared public/admin shells | Same navigation order inspected across responsive views. | PASS — VERIFIED | Verify permission-dependent variants throughout. |
| 3.2.4 Consistent Identification | Repeated controls | Sampled menu, picker and submission labels. | PARTIAL — COVERAGE INCOMPLETE | Compare all equivalent actions and localized terms. |
| 3.2.6 Consistent Help | Footer and shared templates | Existing contact navigation and help associations reviewed. | PARTIAL — COVERAGE INCOMPLETE | Evaluate approved help content and order on all page types. |
| 3.3.1 Error Identification | Sign-in, CMS and session expiry | Verified server feedback and associated invalid inputs. | PARTIAL — COVERAGE INCOMPLETE | Verify the remaining error states and all inline fields. |
| 3.3.2 Labels or Instructions | Rendered form fields | Checked sampled visible inputs for labels and required properties. | PARTIAL — COVERAGE INCOMPLETE | Review every dynamically populated form step. |
| 3.3.3 Error Suggestion | Authentication and editorial forms | Validation text and 419 recovery message checked. | PARTIAL — COVERAGE INCOMPLETE | Review all correction suggestions where allowed without information disclosure. |
| 3.3.4 Error Prevention (Legal, Financial, Data) | CMS publication/deletion and consent | Existing confirmation, editorial review, retry and RBAC regression. | PARTIAL — COVERAGE INCOMPLETE | Verify all consequential processes end to end. |
| 3.3.7 Redundant Entry | Multi-step forms | Inspected retained values and synthetic editorial paths. | PARTIAL — COVERAGE INCOMPLETE | Review all repeated inputs and exceptions. |
| 3.3.8 Accessible Authentication (Minimum) | Sign-in and optional recovery | Native named fields, paste permitted, autocomplete and keyboard sign-in. | PARTIAL — COVERAGE INCOMPLETE | Exercise password managers and enabled recovery across platforms. |
| 4.1.2 Name, Role, Value | Links, controls, dialogs and landmarks | Rendered DOM scan, AX tree and state/focus checks. | PARTIAL — COVERAGE INCOMPLETE | Complete AT and provider-specific interaction testing. |
| 4.1.3 Status Messages | Validation, submission and consent | Inspected alert/status markup and browser feedback. | PARTIAL — COVERAGE INCOMPLETE | Verify actual announcements using available screen readers. |

### Controls, persistence, security and regression

The isolated CMS Chromium harness passed 17 workflow groups and 78 geometry cases. It exercised login/logout, invalid and successful category save, filtered lists, pagination, rich-text and source controls, draft and private preview, verification, publication, correction, withdrawal, legal-page review and archive, FAQ changes, scheduled publication, and permitted deletion. Five expected 404 network events and matching resource messages occurred for unavailable or withdrawn destinations. Successful mutations and public visibility were checked against the resulting state. The current picker interaction was retested in the performance harness after the final form-status update.

Advertising passed 10 workflows, 42 geometry cases and 54 lab timing samples. The run exercised the master switch, all five placement types, consent grant/decline/withdrawal, delayed and failed creatives, blocked script behavior, synthetic CMP, an inert provider fixture and synthetic reporting. It recorded zero unexpected HTTP, console or external requests. The full suite also covers authentication, authorization, CSRF, private metadata, media, editorial gating, advertising, search and discovery, scheduling, provider adapters and retention policy. Live provider controls and wider browser coverage of administrative functions remain open.

The final isolated MySQL suite exited successfully with **252 tests and 4,016 assertions** in 58.99 seconds, with zero failures, errors or skips. Composer strict validation, platform verification and locked dependency audit, npm audit, scoped Pint, PHP/JavaScript syntax, static asset fingerprints, route and configuration caching and syntax for 154 compiled Blade templates passed. Laravel registered 157 routes. Database checks confirmed 24 migrations, 52 physical tables, matching development/isolated definitions, 76 foreign keys and zero orphans in both schemas. The `APP_KEY` fingerprint and all 91 original development record fingerprints matched. The additional runtime session already observed at preflight was still the only addition to that original set. Fixture cleanup found zero Phase 19 advertising, synthetic login or reporting rows from its fixture set. QA listeners had stopped.

### Phase 19 test inventory and remaining coverage

| Test IDs | Verified evidence | Remaining coverage |
|---|---|---|
| P19-T01–T08 | Public shell, listings, articles, search, footer, errors and emulated orientation | Physical orientation and production editorial content |
| P19-T09–T16 | Admin matrix, keyboard table scroll, forms, filters, paging, picker, sampled settings and content operations | Complete browser walkthroughs across every admin permission and action |
| P19-T17–T24 | Chromium, branded Chrome, Edge and Firefox, Playwright Firefox and WebKit on Windows, plus mobile emulation | Native Safari, physical Android/iOS and WebKit sequential keyboard link reachability |
| P19-T25–T32 | DOM, AX tree, axe-core scan, titles, landmarks, headings, skip link and language checks | Manual review flags and complete assistive-technology reading order |
| P19-T33–T40 | Sampled contrast, text resize and spacing, narrow reflow, native Chromium zoom, reduced motion and text feedback | Additional native zoom coverage and contrast across gradients, imagery and all states |
| P19-T41–T48 | Keyboard navigation, skip focus, story-strip reachability, sample targets and picker Escape return | Full focus, Tab containment and pointer matrix across all supported environments |
| P19-T49–T56 | Named sign-in fields, autocomplete, invalid/successful submissions, associated errors and form status markup | Actual password-manager flows, AT announcements, full redundant-entry and consistent-help review |
| P19-T57–T64 | Image alternatives, English/Bengali equivalence, bilingual locale control and synthetic ads | Screen readers, actual editorial alternatives and live creative accessibility. Caption and media-alternative criteria are inapplicable to the sampled image-only scope. |
| P19-T65–T72 | Sampled controls and MySQL persistence, RBAC, CSRF, private preview, lab performance, integrity and full PHP regression | Every permission-dependent browser control and live acceptance |
| P19-T73–T80 | Real browser runs, WCAG criterion mapping, static design comparison, defect retests and synchronized documentation | Physical devices, assistive technology, interactive design comparison and final overall acceptance |

### File and evidence inventory

- Added `lang/{en,bn}/interface.php`, `resources/views/errors/419.blade.php` and `tests/Feature/Phase19AccessibilityTest.php`.
- Updated `resources/css/app.css`, `resources/js/app.js`, the generated public CSS/JS and `config/asset_versions.php`. Updated `public/assets/css/admin-foundation.css` and `public/assets/js/admin-foundation.js`.
- Updated public Blade layouts and the header, category pills, article cards, search, article and error templates. Updated admin layouts, sign-in, shared CMS field, media views and the wide lists in CMS, advertising, dashboard, navigation and SEO settings.
- Updated `tests/Feature/AuthenticationAndRbacTest.php`, `README.md` and the existing project docs. Git records exact paths. Private test logs, browser results and screenshots are in `storage/app/phase19/`.

**PHASE 19 INDEPENDENT IMPLEMENTATION — COMPLETED.** The corrections and available isolated verification are complete. The remaining criteria and browser, device, assistive-technology, owner-policy and production work are in the [consolidated dependency register](#u-consolidated-phase-0920-dependency-register). Phase 20 verification is recorded above.

**PHASE 19 — PARTIALLY COMPLETE**

## Phase 18.1 targeted performance validation

The fresh pre-change run in `E:\news new` passed 248 tests and 3,986 assertions in 63.70 seconds. The historical comparison used isolated copies of `26272a7` and `517f5aa` with PHP 8.5.13, Laravel 13.45.0, MySQL 8.4.9 and the rebuilt Phase 18 fixture of 377 articles, 740 translations, 13 categories and 17 media records. Both copies used the same test database, synthetic media files, database sessions, private file cache and PHP worker configuration. Each load trial started a fresh single worker and warmed the five-route workload. Three trials per revision and mode were interleaved. Each level ran 50 requests at 1, 5 or 10 clients with a 5-second request and 15-second level bound. PHP listened on loopback and the active checkout stayed in place.

### Matched historical throughput and route checks

| Clients | Untraced requests/s | Untraced p50, ms | Untraced p95, ms | Untraced p99, ms | Traced requests/s | Traced p95, ms | Traced p99, ms |
|---|---:|---:|---:|---:|---:|---:|---:|
| 1 | 13.77 → 14.60 | 64.2 → 61.3 | 103.6 → 91.1 | 113.1 → 95.2 | 13.65 → 14.69 | 102.5 → 88.8 | 131.4 → 92.4 |
| 5 | 14.20 → 15.26 | 353.8 → 326.1 | 364.5 → 343.4 | 374.7 → 351.5 | 14.07 → 14.96 | 380.1 → 354.5 | 381.2 → 359.5 |
| 10 | 14.44 → 15.38 | 686.0 → 652.6 | 716.2 → 671.5 | 727.2 → 682.4 | 14.01 → 14.86 | 733.1 → 684.7 | 740.9 → 687.9 |

The cells compare medians of the three trials. The reported Phase 18 slowdown did not reproduce under these matched conditions. At 10 clients the untraced ranges were 14.32–14.47 and 15.17–15.44 requests/s. The traced ranges were 13.98–14.03 and 14.31–15.25. One traced Phase 18 trial still reached 755.8 ms p95. Each mode served 900 requests across both revisions with zero errors. Untraced worker CPU per 150 measured requests was 6.91 → 6.27 s. The corresponding traced CPU was 7.06 → 6.48 s. SQL tracing includes listener work and trace-file writes. The difference between modes does not isolate the cost of writes alone.

Traced requests used a 6 MiB PHP peak. The five-route median moved from 22 to 18 SQL statements, 28.55 to 26.88 ms in SQL and 62.25 to 58.83 ms in total instrumented PHP. Session SQL remained about 22 ms per request. The small bootstrap sample remained near 2 ms. Remaining PHP time includes middleware, model hydration, Blade and filesystem work and was not apportioned across those paths. The single worker serializes execution and includes waiting time at higher client counts. Production worker, cache and queue capacity remain unmeasured.

Chromium retested both revisions by direct loopback. Public cold SQL counts matched Phase 18 for home (37 → 18), category (22 → 18), news and Bengali articles (23 → 19 each), search (19 → 16) and blog (18 → 14). Desktop latest-news LCP increased from 140 to 184 ms in this run, despite similar TTFB. Category and search paint improved and other route timings moved in both directions. The measured mobile bottleneck was clearer. Phase 18 home cold LCP was 2,668 ms on the main heading, with the blocking stylesheet completing at 2,513 ms. Image and text candidates on category and search still exceeded 2.5 s. The previously reported Bengali overage did not recur in this sample. The image-based article and Bengali pages measured 2,400 and 2,420 ms.

### Cache correction, asset delivery and retests

The isolated Phase 18 eviction probe made a stale `initial` bundle reachable again after the generation marker disappeared. The corrected code creates a new UUID atomically on a generation miss and uses the database projection if the cache cannot provide a valid generation or read. Newly created markers last one hour. The bundle remains limited to 15 minutes. Committed changes discard the marker and retire its bundle. A late writer can populate only its old key. Tests also cover language reassignment, rollback and exclusion after a public-to-private setting edit.

The same Apache loopback configuration delivered the five stylesheet and script files as 410,252 bytes before gzip and 88,552 bytes with gzip. Bootstrap CSS fell from 232,360 to 31,270 body bytes. Identity and gzip responses decoded to identical files, and the gzip responses returned `Vary: Accept-Encoding`. Admin sign-in and advertising preferences kept their private cache headers and were outside the compression rule. Asset fingerprints, style order, deferred scripts and the system font stack stay in place. [Static delivery runbook](DEPLOYMENT.md#phase-181-static-asset-compression)

The separate Phase 18-to-Phase 18.1 load comparison used the same bounded sequence. The PHP server was direct loopback for these runs, so the table measures the application and cache path apart from Apache static compression.

| Clients | Untraced requests/s | Untraced p95, ms | Untraced p99, ms | Traced requests/s | Traced p95, ms | Traced p99, ms |
|---|---:|---:|---:|---:|---:|---:|
| 1 | 14.71 → 14.69 | 89.3 → 90.8 | 95.5 → 93.5 | 11.05 → 10.33 | 128.1 → 137.0 | 151.5 → 150.9 |
| 5 | 15.33 → 15.19 | 341.5 → 355.1 | 348.2 → 359.8 | 11.23 → 10.94 | 470.2 → 493.7 | 486.2 → 502.0 |
| 10 | 14.74 → 14.70 | 712.7 → 702.8 | 714.6 → 704.2 | 11.10 → 10.81 | 984.8 → 989.9 | 996.4 → 1,000.8 |

All 1,800 corrective requests across both modes completed without errors. The untraced 10-client ranges were 11.29–15.29 and 11.49–14.99 requests/s. Untraced CPU was 6.47 → 6.44 s per trial and traced CPU was 9.84 → 10.72 s. Median traced SQL stayed at 18 statements and 6 MiB peak PHP memory. Instrumented PHP took 80.96 → 83.94 ms. For the 360 warm responses that read the public bundle in each build, Phase 18 had 360 marker misses and 360 bundle hits. Phase 18.1 had 360 marker hits and 360 bundle hits. The untraced throughput medians differed by less than 1%. The traced comparison showed slower medians. The measured marker read overhead accounts for only part of the instrumented gap, and these short loopback runs leave the source of the remaining variability unresolved.

| File-cache operation, median ms over 30 separate cycles | Phase 18 | Corrected |
|---|---:|---:|
| Resolve a missing generation | 0.060 | 1.921 |
| Warm generation lookup | 0.088, marker miss | 0.208, marker hit |
| Bundle hit | 0.226 | 0.182 |
| Bundle miss | 0.033 | 0.060 |
| Bundle write | 1.621 | 1.611 |
| Cold bundle with database fallback | 4.576 | 5.066 |
| Warm bundle with locale lookup | 1.190 | 1.132 |
| After-commit invalidation outside a transaction | 2.102 | 0.755 |

The generation cost applies when the marker is first created or recovers from invalidation or expiry. The warm bundle trace confirms one generation lookup and one bundle lookup per applicable response. Counts for these keys are separate from session or rate limiter cache events. Three independent PHP process trials overlapped a privacy edit and a second invalidation while an old reader held the original bundle. The value stayed excluded after the late write and after eviction. The first historical admin interaction run used an archive-local media root and saw unavailable synthetic previews. Both revisions completed with the same shared fixture media root.

`EXPLAIN ANALYZE` used read-only fixture queries with a three-second execution cap. The category listing kept its bounded 12-row plan, and Latest News and All News retained existing publication and locale keys. Search kept the direct verified-translation join and the 12-row ranked selection changed from 1.99 to 1.86 ms while its count moved from 1.60 to 1.90 ms. The News part returned the same 600 rows in 2.99 → 2.27 ms and RSS returned 50 in 2.25 → 2.09 ms. The standard sitemap counts stayed near 1 ms per locale. These are plan-node timings. Query counts and output eligibility stayed consistent, so no index or schema change was warranted.

### Mobile and desktop browser results

Chromium 159.0.8154.6 ran 102 navigations per revision for the Apache comparison, with three cold contexts and matching reloads. The mobile profile was 390 × 844, DPR 2, 3× CPU slowdown, 40 ms configured latency, 1.6 Mbit/s download and 0.75 Mbit/s upload. Desktop used 1,440 × 940 and DPR 1 without added delay. The mobile medians below compare the uncompressed Phase 18 archive and the corrected build through the same local Apache 2.4.68 proxy.

| Cold route | Mobile TTFB, ms | Mobile blocking CSS end, ms | Mobile LCP, ms | Desktop LCP, ms |
|---|---:|---:|---:|---:|
| Home | 84.0 → 84.7 | 2,503 → 859 | 2,644 → 1,016 | 156 → 168 |
| Category | 59.2 → 58.5 | 2,378 → 773 | 2,504 → 904 | 136 → 120 |
| News article | 51.9 → 55.4 | 2,266 → 665 | 2,400 → 812 | 120 → 112 |
| Search | 69.1 → 73.9 | 2,353 → 763 | 2,484 → 892 | 148 → 144 |
| Bengali article | 57.4 → 50.2 | 2,278 → 664 | 2,416 → 824 | 132 → 124 |

All five corrected mobile medians met 2.5 seconds. CSS completion and FCP moved together with similar document response times. The home LCP candidate stayed the main heading. Article and category LCP candidates stayed image elements. The system/Bengali font stack made no web-font requests. The navigation samples recorded zero unexpected CLS and no post-FCP blocking in the observed window. Desktop outcomes were mixed, including a 12 ms increase on home. Latest News used the same WebP candidate in both builds. In the initial Apache samples the image finished at a median 109 → 123 ms and LCP was 136 → 180 ms, with the larger change after image transfer.

Seven more cold desktop Latest News runs measured 176 → 200 ms LCP, with overlapping ranges of 148–212 and 180–220 ms. Warm medians were 132 → 128 ms. The same lead image finished at 136 → 154 ms while its transfer took 5.2 → 4.8 ms. Median document TTFB was 69.6 → 78.4 ms and image discovery 130.4 → 149.0 ms. The timing change was concentrated in document and image discovery milestones. The measured image transfer did not justify a listing-specific rewrite.

| Throttled mobile interaction | Median click-to-ready, ms | Median of maximum observed Event Timing entry, ms |
|---|---:|---:|
| Open mobile menu | 944.8 → 980.1 | 24 → 32 |
| Submit search | 464.1 → 457.4 | — |
| Switch article language | 349.3 → 367.7 | — |
| Submit admin sign-in | 362.2 → 315.3 | — |
| Open media picker | 319.0 → 311.6 | 24 → 24 |
| Close modal | 268.0 → 277.0 | 16 → 24 |

There were three observations for each interaction in each build. Click-to-ready includes browser automation, navigation or UI transition completion. Event Timing was recorded at a 16 ms reporting threshold for same-document interactions. Navigation measurements used the destination milestone. The results cover lab interaction and leave field INP open. [Event Timing and INP guidance](https://web.dev/articles/inp)

**Lighthouse — NOT RUN.** An approved local Lighthouse CLI or installed measurement package was unavailable. Chromium supplied navigation, resource, layout shift, Event Timing and bounded long-task observations. Field INP and production Lighthouse measurements remain open. [Lighthouse blocking-time definition](https://developer.chrome.com/docs/lighthouse/performance/lighthouse-total-blocking-time)

### Regression, integrity and acceptance

The public and admin Chromium run passed nine workflows, 112 responsive geometry cases from 320 through 1,920 CSS pixels, five XML destinations and four no-JavaScript pages. The separate ad run passed 10 workflows, 42 geometry cases and 54 timing samples. It checked master-off, consent grant/decline/withdrawal, all five placements, delayed and failed creatives, blocked script behavior, one inert provider loader and synthetic CMP/reporting. No outside requests, console exceptions or unexpected HTTP failures occurred. Browser runs used synthetic content and an emulated viewport.

Composer strict validation, platform requirements and dependency audit, npm audit, scoped Pint, PHP and JavaScript syntax, static asset fingerprint checks, Laravel route/configuration/Blade compilation and syntax checks for all 153 compiled views passed. Laravel registered 157 routes. Development HTTP smoke checks passed all nine expected responses with disabled ad and retention controls.

The final isolated MySQL suite passed **250 tests and 4,001 assertions** in 65.60 seconds, with zero failures, errors or skips. It includes the new generation expiry, eviction and cache-outage assertions and prior editorial, multilingual, discovery, permissions, media codec, advertising and scheduling regressions. The development and isolated schemas matched at 24 migrations, 52 physical tables and 76 foreign keys with no orphans. The `APP_KEY` fingerprint and all 91 original development record fingerprints matched. The extra development session observed at preflight remained the only runtime addition outside that original set. The QA listeners and synthetic fixture login records were removed.

The managed changes are `app/Services/SiteConfigurationService.php`, `tests/Feature/CoreBackendFoundationTest.php`, the new `public/assets/.htaccess` and the applicable existing documentation in `docs/`. The phase commit lists all changed files. Private run data stays under `storage/app/phase18-1/`. Temporary test configuration in the revision copies was retired after their last run.

**PHASE 18.1 — TARGETED PERFORMANCE VALIDATION COMPLETED.** Phase 18 overall remains **PARTIALLY COMPLETE** pending production cPanel, R2/CDN, HTTP/2 and HTTP/3, worker/cache behavior, live advertising and field Core Web Vitals. Phase 19 is ready for separate authorization and has not started. [Consolidated Phase 09–18.1 dependency register](#u-consolidated-phase-09181-dependency-register)

## Phase 18 performance optimization

**PHASE 18 INDEPENDENT IMPLEMENTATION — COMPLETED.** Production acceptance remains open. Phase 19 is ready for separate authorization and has not started. Phases 09–17.1 keep their existing live and policy dependencies. [Consolidated Phase 09–18 dependency register](#u-consolidated-phase-0918-dependency-register)

### A–C. Scope, baseline and corrections

The authorized workspace was `E:\news new` on PHP 8.5.13, Laravel 13.45.0, MySQL 8.4.9 and Chromium 159.0.8154.6. The fresh pre-change run passed 246 tests and 3,965 assertions in 58.161 seconds. Benchmarking used `news_app_test` and loopback with 377 articles, 740 translations, 13 categories and 17 media items. The 12 generated image sets included 96 real JPEG/WebP files. Named sources, ad assets, publisher data and login were synthetic.

Homepage sections repeated related-row reads and storefront branding fetched its managed media separately. Four bounded section selections now eager-load relations together. The presenter reuses the image set and batches branding reads. The existing active-locale relation is resolved once per request. Search now uses the verified translation join for eligibility and rank. The first search retest found an ambiguous `verification_status` column and returned 503. Qualifying the shared article scope restored 200, and the final tests cover both languages, ranking, pagination and draft exclusion.

The previous configuration service continued serving a warmed synthetic value after the setting became private. The same isolated probe confirmed immediate exclusion with the current service. Configuration-only caching now rotates a locale generation on commit. Locale reassignment, rollback and a late request writing an obsoleted key have dedicated regression coverage. Generated assets retain the existing stylesheet, script and local vendor dependencies, with a build-time content fingerprint and compact output. Lead images use the existing responsive variants with eager priority. Secondary images use native lazy loading and automatic slot sizing with a compatibility fallback. [Implementation and operations](PERFORMANCE.md#phase-18-optimization-scope-and-evidence)

### D–E. Matched benchmark and MySQL plans

Each build ran 132 measured navigations with three independent contexts per route and a reload in each context. Desktop used 1,440 × 940 CSS pixels at DPR 1, with no injected delay. Mobile used 390 × 844 at DPR 2, 3× CPU slowdown, 40 ms configured latency, 1.6 Mbit/s download and 0.75 Mbit/s upload. Cold and warm refer to browser context and reload. The loopback server and MySQL had running buffers. Medians describe these fixture runs. XML and text timings have no comparable article-paint metric.

| Desktop cold route | SQL queries | SQL time, ms | TTFB, ms | FCP, ms | LCP, ms | Decoded HTML/XML bytes | Requests |
|---|---:|---:|---:|---:|---:|---:|---:|
| Home | 37 → 18 | 36.5 → 33.4 | 107 → 93 | 188 → 160 | 188 → 160 | 54,726 → 55,027 | 24 |
| Category | 22 → 18 | 21.5 → 28.1 | 56.7 → 63.1 | 116 → 156 | 136 → 156 | 34,032 → 34,590 | 8 |
| Latest News | 19 → 16 | 29.5 → 27.8 | 62.7 → 62.7 | 124 → 136 | 140 → 152 | 36,239 → 36,797 | 19 |
| All News page 2 | 19 → 16 | 24.8 → 27.5 | 57.8 → 63.4 | 120 → 136 | 136 → 152 | 36,302 → 36,860 | 18 |
| News article | 23 → 19 | 32.1 → 22.8 | 62.1 → 50.7 | 124 → 112 | 124 → 112 | 13,432 → 13,609 | 8 |
| Blog article | 18 → 14 | 32.7 → 26.3 | 60.7 → 51.8 | 152 → 104 | 152 → 104 | 6,746 → 6,845 | 7 |
| Search | 19 → 16 | 36.7 → 38.6 | 77.5 → 74.4 | 140 → 132 | 156 → 156 | 36,869 → 37,112 | 19 |
| Bengali article | 23 → 19 | 33.8 → 30 | 61.6 → 61.8 | 148 → 128 | 148 → 128 | 12,276 → 12,453 | 8 |
| About | 13 → 10 | 31.3 → 28.1 | 54.9 → 49.6 | 108 → 100 | 108 → 100 | 5,418 → 5,517 | 7 |
| Admin dashboard | 25 → 25 | 32.6 → 26.7 | 55.8 → 53.8 | 128 → 120 | 128 → 120 | 12,059 | 6 |
| Admin News CMS | 24 → 24 | 21.6 → 26 | 53.7 → 56.9 | 168 → 156 | 168 → 156 | 21,934 | 6 |
| Admin Media Library | 20 → 20 | 32.4 → 32.8 | 281.4 → 258.8 | 368 → 348 | 368 → 348 | 18,574 | 21 |
| Standard sitemap index | 10 → 10 | 21.8 → 31.7 | 40 → 53 | — | — | 437 | 1 |
| News sitemap index | 4 → 4 | 27.7 → 28.3 | 45.6 → 47.8 | — | — | 191 | 1 |
| News sitemap part | 6 → 6 | 33.5 → 33.9 | 84 → 90.3 | — | — | 216,587 | 1 |
| RSS | 8 → 6 | 29.1 → 29.9 | 52.2 → 55 | — | — | 20,052 | 1 |
| Robots | 3 → 3 | 28.2 → 27.9 | 41.7 → 42.3 | — | — | 47 | 1 |

Single values were equal before and after. Public CSS and JS transfer decreased from 415,139 to 411,752 bytes for a cold HTML navigation, including resource headers. Homepage image transfer was 60,772 bytes desktop and 21,436 bytes mobile in both builds. A warm desktop reload had zero image transfer. Per-request PHP peak memory was 4–6 MiB in both builds. The responsive hints and version query strings increased cold public HTML by 99–558 bytes. Warm desktop home measured 36 → 17 queries, 97.3 → 85.5 ms TTFB and 144 → 128 ms LCP. Warm news article measured 22 → 18 queries and 50.6 → 46.3 ms TTFB. Warm search measured 18 → 15 queries and 71.2 → 59.2 ms TTFB. Some other route timings increased in the short runs.

`EXPLAIN ANALYZE` confirmed the homepage publication indexes and the article/locale uniqueness key. The four app selections stayed bounded to 12, 1, 6 and 80, and relations were loaded together. Search still ranked the same 333 eligible rows. The count changed from 2.39 to 1.53 ms and the 12-row ranked selection from 2.77 to 1.81 ms under plan instrumentation. Standard sitemap counts remained about 0.9 ms per locale. The News part selected 600 rows in 2.24 to 2.44 ms, and RSS selected 50 in 1.69 to 1.70 ms. These are plan-node execution times. The queue probe used `jobs_queue_index` and had no pending fixture work. The reviewed schema already has the needed publication, locale, queue and duplicate keys. No index migration was justified. [Database notes](DATABASE.md) · [MySQL optimization reference](https://dev.mysql.com/doc/refman/8.4/en/optimization.html)

### F–I. Cache, resources, Web Vitals and Lighthouse

Each locale has a 15-minute bundle of allowlisted public setting values and public navigation. The generation changes after commit for a locale write, for both languages after navigation moves, and for affected locales after global or locale configuration changes. Rollback retains the current generation. Old in-flight readers can write only their original key. Publication, corrections, withdrawal, expiry, RSS and sitemaps read current state. Existing private previews, sessions, admin, advertising and consent keep their response safeguards. [Cache boundary](SECURITY.md)

The browser navigation run counted 110 hits and four misses before, and 113 hits and 91 misses after. The generation lookup can miss until the first invalidation for that locale. In that state it uses `initial` and can still hit the cached bundle. Aggregate framework events include the extra generation reads and are unsuitable as a bundle-only hit rate.

The application stylesheet decreased from 11,034 to 7,997 bytes and application JavaScript from 1,400 to 1,050 bytes. Bootstrap and jQuery bytes and order were preserved. Content-query fingerprints are generated from the served files. Browser tests exercised Bengali text with the existing system font stack and selected real WebP media. Earlier managed-media codec and fallback tests are included in regression. Phase 18 did not simulate AVIF delivery in a browser that lacks support.

| Throttled mobile cold route | TTFB, ms | FCP, ms | LCP, ms | CLS |
|---|---:|---:|---:|---:|
| Home | 115.9 → 93.6 | 2,708 → 2,684 | 2,708 → 2,684 | 0 → 0 |
| Category | 60.3 → 66.8 | 2,500 → 2,512 | 2,588 → 2,512 | 0 → 0 |
| News article | 58.3 → 58.9 | 2,428 → 2,416 | 2,428 → 2,416 | 0 → 0 |
| Search | 69.6 → 84.5 | 2,504 → 2,528 | 2,504 → 2,528 | 0 → 0 |
| Bengali article | 54.8 → 74.4 | 2,444 → 2,548 | 2,444 → 2,548 | 0 → 0 |

The homepage LCP candidate was the main heading. Article LCP used the lead image. Four mobile route medians remained above 2.5 seconds. All sampled HTML navigations logged zero unexpected layout shift and zero post-FCP blocking within the lab observation window. The post-change menu interaction produced six Event Timing entries at the 16 ms reporting threshold. A matched pre-change interaction sample was unavailable, so no interaction improvement is inferred.

**Lighthouse — NOT RUN.** The local CLI/package was unavailable. The lab recorded a bounded long-task estimate and interaction observations. Field INP and production 75th-percentile LCP/CLS are pending. [Measurement definitions](PERFORMANCE.md#phase-18-optimization-scope-and-evidence)

### J–L. Controlled load, ad behavior and hosting

| Clients | Completed | Requests per second | p50, ms | p95, ms | p99, ms |
|---|---:|---:|---:|---:|---:|
| 1 | 38 → 30 | 12.47 → 9.99 | 71.9 → 85.1 | 118.1 → 160.0 | 142.4 → 185.6 |
| 5 | 46 → 38 | 13.83 → 11.31 | 356.4 → 436.8 | 378.1 → 466.6 | 378.8 → 469.1 |
| 10 | 51 → 43 | 13.87 → 11.13 | 711.5 → 891.7 | 734.5 → 944.4 | 738.4 → 952.4 |

The five-route mix used a single local PHP worker, scheduled at most 120 requests per concurrency level in three seconds and stopped on error, five-second request timeout or 192 MiB PHP allocation. Both traced runs had zero request errors and a 6 MiB per-request PHP peak. Median SQL calls fell from 22 to 18. PHP process CPU over the three levels was 6.55 → 8.05 seconds. The traced retest was slower at all three levels. A second after-only run without SQL trace-file writes produced 14.20–14.98 requests per second and 93–712 ms p95 across the same levels. This variation leaves throughput improvement unverified. The runs used an idle synthetic queue. They did not measure production worker interference, cross-worker lock contention or sustainable concurrency.

The advertising browser run passed 10 workflows, 42 geometry checks and 54 timing samples across home, category and article. It covered all five placement controls, no consent, grant and withdrawal, failed or delayed creatives, a blocked provider script, one fixture loader, nonce CSP and synthetic CMP/reporting. On the homepage, median LCP was 196 ms with ads off, 152 ms with direct consent, 140 ms with consent declined, 148 ms with mobile consent, 456 ms with the 350 ms creative delay and 172 ms with the inert provider fixture. Ads-off and declined screens mounted zero slots and made no ad-script requests. All 54 samples recorded zero CLS. The browser saw zero outside requests, console errors or HTTP failures. Times reflect synthetic content and three observations per condition and route.

Loopback used HTTP/1.1 with PHP 8.5.13 OPcache enabled for CLI, 128 MiB of shared cache, 10,000 file slots and timestamp validation. PHP zlib is available. A loopback request that accepted gzip and Brotli received uncompressed CSS. Production HTTP/2 or HTTP/3, web-server compression, CDN HIT/MISS and purge, R2 reachability, cPanel PHP settings and shared worker/cache behavior require the authorized host. The runbook gives cache/bypass rules and monitoring checks for those tasks. [cPanel, CDN and monitoring readiness](DEPLOYMENT.md#phase-18-production-performance-readiness)

### M–Q. Regression, browser, safeguards and preservation

The final isolated MySQL run passed **248 tests and 3,986 assertions** in 80.37 seconds, with zero failures, errors or skips. New assertions cover public-to-private invalidation, rollback, an obsolete generation written by a late reader and navigation moving between locales. The full suite covered previous publishing, revisions, expiry, search, XML/RSS, permissions, host validation, security headers, private media, queues and retention gates. Composer strict validation, platform requirements, dependency audit, npm audit, scoped Pint, PHP and JS syntax, asset fingerprints, 157 route registrations and configuration, route and Blade cache compilation passed. All 153 compiled Blade files linted successfully. `schedule:list` showed both existing minute ticks and the daily retention preview. Development HTTP smoke checks passed all nine responses, including private headers, disabled ads and retention controls.

Chromium 159.0.8154.6 passed nine public/admin workflows plus the advertising suite above. Public routes passed 104 geometry cases across 320–1,920 CSS pixels. Dashboard, CMS, Media Library and SEO settings passed eight additional cases. The browser verified the media picker dialog, image priority and lazy loading, reciprocal locale navigation, English and Bengali search, canonical NewsArticle, five discovery destinations and four JavaScript-disabled URLs. No page exceptions, outside requests or HTTP 5xx responses occurred. The run used emulation on Chromium. Physical devices and other engines are pending.

Development and isolated MySQL match at 24 migrations, 52 tables and 76 foreign keys and passed orphan checks. The 91 original development records and `APP_KEY` fingerprints matched. The development session table had one additional runtime row. A read-only check against the existing recovery snapshot verified all 25 original session rows individually as a set. No migration was needed for this phase. The loopback QA listener, synthetic records and temporary fixture login state were removed.

### R–T. Files, inventory and acceptance

Created `scripts/sync-assets.mjs` and `config/asset_versions.php`. Modified the public controller and locale middleware, article model and provider hooks, public resolver/configuration/presenter services, six Blade views, npm manifests, two generated public assets, the core feature regression suite, README and the existing phase/runbook documentation. `git show --stat` on the phase commit lists the managed changes. Private results, SQL traces and screenshots stay under `storage/app/phase18`.

| Submitted items | Acceptance evidence | Status |
|---|---|---|
| 01–07. Baseline, populated profiling, SQL and integrity | Matched navigations, query traces, `EXPLAIN ANALYZE`, migration and orphan checks | Isolated verification |
| 08–16. Cache isolation and freshness | Commit/rollback, locale movement, public-to-private regression, response safeguards and existing publication/expiry tests | Isolated verification |
| 17–26. Assets, media and Bengali rendering | Asset digests, responsive browser checks, real image bytes and existing media regression | Isolated verification. Live media and CDN checks open |
| 27–34. Paint, interaction, CLS and hosting | Browser lab, local cache compilation, OPcache and runbook | Lab results recorded. Lighthouse unavailable and field/host checks open |
| 35–43. Ads, search, discovery, queues and load | Ad and privacy fixtures, route benchmarks, complete worker/scheduler regression, bounded loopback load and monitoring runbook | Isolated verification. Live delivery and worker capacity open |
| 44–50. Controls, layout, security, previous phases and preservation | Browser interactions, responsive geometry, full suite, fingerprint and relationship checks | Isolated verification |

**PHASE 18 — PARTIALLY COMPLETE.** Production hosting, R2/CDN, field performance and previously pending owner/provider acceptance require separate verification. Phase 19 has not started. [Current dependencies](#u-consolidated-phase-0918-dependency-register)

## Phase 17.1 News, Discover and international SEO audit

**PHASE 17.1 — INDEPENDENT ACCEPTANCE COMPLETED.** Phase 17 overall remains **PARTIALLY COMPLETE** for production and owner decisions. The audit used the submitted inventory and the current official provider guidance. The fresh pre-change MySQL run passed 242 tests and 3,856 assertions in 66.082 seconds with zero failures, errors or skips. Phase 17's stored browser evidence was reviewed before the new run. [Provider rules and route inventory](SEO.md#phase-171-discovery-audit)

### Google News acceptance

| Requirement | Existing implementation | Evidence | Correction | Final status | Remaining action |
|---|---|---|---|---|---|
| 01–02. Dedicated XML and namespaces | Root News index, numbered parts and XMLWriter | PHP and Chromium parsed both namespaces and followed the index | — | Isolated pass | Verify production rewrites and XML access |
| 03. Publication name | Configured publisher with News-specific normalization | Verified escaping, parenthetical removal and empty/oversized values | — | Isolated pass | Confirm the name approved for the production publisher |
| 04. Publication language | Uses the enabled verified en/bn translation | Parsed both locale tags and encoded Bengali URL | — | Isolated pass | Validate actual published languages |
| 05–06. Original date and 48-hour window | Original article publication time defines the window | Exact cutoff included. One second older omitted even with a new correction. CMS republish retained the timestamp | — | Isolated pass | — |
| 07–08. Size, index and splitting | Parts contain at most 1,000 eligible entries from each candidate page | 1,001 valid fixtures split 1,000 and one. Byte count passed the uncompressed limit | — | Isolated pass | Check production inventory |
| 09. Trusted HTTPS canonical origin | Configured origin and production Host guard | Pre-fix HTTP-configured production returned 200. Retest returned 404 for both News endpoints and preserved local HTTP | Require a configured HTTPS origin for production News routes | Isolated pass | Verify actual HTTPS and trusted proxy settings |
| 10. Unique and routable canonical URLs | Canonical overrides exclude duplicates | Valid canonical found once. A legacy slash in the translated slug created an unreachable link before correction | Reuse CMS slug checks for discovery, alternates and language switching. Exclude nested article slugs from public card queries | Isolated pass | — |
| 11–12. Verified public news and exclusion | Existing article visibility scope | Verified stories included. Draft, future, scheduled, withdrawn, expired and pending stories omitted | — | Isolated pass | Apply existing editorial review to real articles |
| 13–15. Type, indexing and translation exclusions | News-only query, indexable translation and active locale checks | Blog, noindex, disabled locale and unverified copy omitted | — | Isolated pass | — |
| 16–17. Empty and missing files | First part supports an empty result. Unavailable numbered parts return 404 | Publisher-empty and removed-content responses parsed. Invalid and missing parts returned 404 | — | Isolated pass | — |
| 18–19. Publication, correction and withdrawal | Reads current published article state per request | Actual CMS publication added the URL. Staged correction stayed private. Approved republish changed the title. Withdrawal removed the URL and served 404 for the public story | Added CMS lifecycle assertions | Isolated pass | Verify any production cache or proxy behavior |
| 20. Approved robots advertisement | Explicit toggle, trusted HTTPS production origin and valid publisher | Off/staging stays unadvertised. Simulated production and wrong-host boundaries verified | — | Isolated pass | Authorize and check deployed advertisement separately |

### International SEO acceptance

| Requirement | Existing implementation | Evidence | Correction | Final status | Remaining action |
|---|---|---|---|---|---|
| Reciprocity, self-links and valid language IDs | Same article/category relation in en and bn | Tested both directions, each self-link, and rendered HTML lang in Chromium | Filter invalid stored slugs in both groups | Isolated pass | — |
| Canonicals, slugs and approved relationships | Trusted absolute canonical, translated slug and active indexes | Checked encoded Bengali slug, same-slug different locale and distinct article/blog/category slugs. Unknown, pending and noindex variants omitted | Ineligible paths excluded | Isolated pass | Verify real published pairs |
| Session independence and default language | Explicit locale and session-independent bare article, blog detail and category routes | Pre-fix fallback canonical incorrectly appended the default locale. New tests and Chromium matched the bare canonical, qualified translation, News XML and opposite session | Resolve and mark the effective default once, with stable sort order | Isolated pass | — |
| x-default and route applicability | Annotations limited to eligible detail and category relationships | Verified blog pair; no unexpected tags on home, archives, search, preferences, FAQ, legal, policy or custom page fixtures | Published route inventory | Isolated pass | Approve a specific fallback before adding x-default |
| Canonical overrides and pagination | Canonical duplicates excluded. Category page 2 has its own page URL | Cross-canonical aliases excluded and localized search pagination/regression passed | — | Isolated pass | — |
| Language switching and HTML lang | Existing language control, CSRF and SSR templates | Real browser clicked Bengali, observed lang=bn and verified a default-language URL with the alternate session. An invalid destination fell back to the selected-language homepage. Four article/category routes rendered without JavaScript | Validate the target slug before redirecting | Isolated pass | — |

### Discover, publisher transparency and policy acceptance

| Requirement | Existing implementation | Evidence | Correction | Final status | Remaining action |
|---|---|---|---|---|---|
| Accurate headlines, helpful original reporting and representative image | Approved working copy, evidence checks and editor-selected image | Fixture headline and approved article copy match rendered markup. Exact-revision tests protect public output | — | Editorial acceptance open | Review the actual newsroom corpus, headlines, artwork and rights |
| Large-image eligibility, dimensions and aspect ratio | Opt-in indexable canonical news page, ready raster image, HTTPS, width and area thresholds | Verified bytes of a real 1,200 × 675 PNG, opt-in directive, opt-out, the exact area threshold, width, staging, noindex and media rights | Replaced the placeholder test object with a real image fixture | Isolated pass | Verify production CDN, formats, crops and representative artwork |
| Rights, attribution and public/private media | Existing cleared media and visible captions | Private and pending assets were ineligible. Browser rendered the fixture caption, source attribution and byline | — | Isolated pass | Confirm actual creator and rights data |
| NewsArticle, dates and AI provenance | Stored byline, publisher, original/modified dates and original-content marker | Browser parsed canonical NewsArticle, publisher and sources. Lifecycle and previous metadata tests verified original date, correction and provenance | — | Isolated pass | Review actual publisher and any author profile copy |
| Editorial approval, mobile reading, ads and consent | Existing review/approval, responsive layouts and serving/consent gates | Full CMS, editorial and advertising regression plus fresh mobile geometry, consent response and disabled seller checks | — | Isolated pass | Verify production consent and field performance |
| Publisher configuration and approved author information | Publisher config, actual byline and existing informational pages | Fixture publisher appeared in XML/JSON-LD with the real fixture author's name. Protected user details stayed private | — | Technical pass, owner inputs open | Approve actual publisher and public author information |
| About, Contact, Editorial Policy, Corrections, Privacy, Terms and FAQ | Published page templates and existing policy controls | All named pages and a custom page rendered approved synthetic copy in the feature test. Existing CMS draft exclusion covered | — | Technical pass, owner inputs open | Supply and approve actual publisher, contact and policy copy |
| Search Console ownership, submission and measurements | HTTPS-origin configuration and deployment runbook | Reviewed official ownership methods and distinct News, Discover and Search News reports. Site and account actions await authorization | Documented Domain versus URL-prefix verification | External verification pending | Verify owner access, report availability and authorized sitemap submission |
| D09 retention and HTTP 410 | Permanent retention remains gated and public withdrawal uses 404 | Existing retention regression and fresh CMS withdrawal test passed | — | Isolated pass, owner decision open | Approve policy, executor and protected-data recovery before enabling |
| D10 crawler purposes | Disabled default settings with explicit production opt-in | Robots test isolated the approved tokens, rejected malformed/unknown tokens and preserved normal search rules | Documented traditional search, AI retrieval, training and grounding choices | Isolated pass, owner decision open | Decide each token and verify deployed robots after approval |

**Targeted evidence.** Three failure causes were reproduced before the corrections. Follow-up verification exposed the same legacy-slug problem in the language switch and related cards. The staged-correction lifecycle test passed during reproduction. The corrected focused suite passed 46 tests and 816 assertions, including Phase 16 search relevance, Phase 15 canonical and discovery checks and existing CMS/privacy controls.

**Final regression.** Isolated MySQL passed 246 tests and 3,965 assertions in 75.613 seconds with zero failures, errors or skips. Changed PHP syntax, scoped Pint, Composer validation, platform checks, dependency audit and route, view and configuration compilation passed. Development smoke checks also passed.

**Real browser and preservation.** Chromium 159.0.8154.6 passed nine workflows, 108 responsive geometry checks at 320–1920 CSS pixels, five valid News XML destinations and four no-JavaScript URLs. The fixture had no locale flagged as default and included an invalid stored translation slug. The browser confirmed matching locale canonicals, the language-switch fallback and omission of the unreachable destination from News XML, alternates and related cards. It also exercised admin login, CSRF, translated news/section navigation, NewsArticle, English/Bengali search and consent. There were zero page exceptions, outside requests or HTTP 5xx responses. Physical devices and other engines were outside the run. Private results and the mobile screenshot are under storage/app/phase17-1. The QA listener and temporary records and login states were removed, and the isolated default locale was restored.

Development and isolated MySQL use matching schemas with 24 migrations, 52 tables and 76 foreign keys. Both passed the orphan checks. The earlier 91 development record fingerprints and the APP_KEY fingerprint matched. No migration, production change, Search Console connection or sitemap submission occurred. Phase 18 is ready for separate authorization and has not started. [Consolidated Phase 09–17 dependency register](#u-consolidated-phase-0917-dependency-register)

## Phase 17 news discovery and international SEO

**PHASE 17 — PARTIALLY COMPLETE.** The owner authorized independent implementation and isolated testing in `E:\news new`. The separate Phase 17 Master Implementation Prompt was unavailable. Work followed the supplied conditional scope and current official guidance. Laravel 13.45.0, PHP 8.5.13, MySQL 8.4.9 and the existing Blade/Bootstrap/jQuery templates remain in use. Phase 16 stays partial for live and owner-policy acceptance. Phase 18 has not started. [Phase 17 scope and sources](SEO.md#phase-17-news-and-international-discovery)

| Acceptance item | Isolated verification | Outstanding evidence |
|---|---|---|
| Dedicated News XML | Parsed the index and namespaced parts. Verified canonical English and Bengali URLs, XML escaping, language, approved publication name and exact original publication datetime. The 48-hour boundary was included and one second older was excluded even with a recent correction. | Confirm publisher identity and authorized live sitemap processing. |
| Sitemap eligibility and size | Draft, withdrawn, expired, scheduled, future, unverified, noindex, duplicate canonical, non-news and inactive locale fixtures were excluded. 1,001 eligible rows split into 1,000 and one, and the first part stayed below the uncompressed file limit. Missing or oversized publisher configuration left the first part empty. Nonexistent parts returned 404. | Verify production origin, dynamic XML rewrites and actual inventory. |
| Reciprocal language links | Compared each pair in both directions with self-references. Verified the localized slug, explicit Bengali locale, same-slug collision with the opposite session, disabled or unverified translations and canonical overrides. Verified first-page category annotations and independent pagination. | Inspect actual published language pairs and canonical selection after deployment. |
| Search and editorial privacy | Both languages returned the expected fixture search result. Draft was 404 and private evidence was absent from article HTML. Locale switching validated real CSRF and rejected a malformed language request in the feature suite. Earlier exact-revision, source, ranking and pagination tests are included in regression. | Genuine editorial validation remains required for each published story. |
| Discover and structured data | In the simulated production configuration, a ready, cleared, public 1,200 × 675 image enabled the optional large preview. Width, area, rights, private media, opt-out and staging tests preserved the restrictive behavior. Chromium parsed NewsArticle with the actual fixture byline, publisher, provenance and public citation. | Verify the deployed image URL, actual copyright, representative crop, Google indexing and Discover exposure. |
| Crawler and environment boundaries | The feature suite verified the configured Host, HTTPS-only sitemap advertisement, unchanged wildcard access rules, gated approved tokens and rejection of invalid tokens. The browser exercised staging noindex and unpublished exclusion. Production settings and policy were outside this run. | Owner D10 decision and authorized verification of served directives. |
| Schema, interface and acceptance | Development and isolated databases match at 24 migrations, 52 physical tables and 76 foreign keys, with no orphan relationships. All 91 original record fingerprints and the APP_KEY fingerprint matched. The schema, ERD and visual design remain in place. | See the consolidated production register below. |

**Automated regression.** The fresh isolated MySQL baseline passed 236 tests and 3,691 assertions in 58.879 seconds. The final suite passed 242 tests and 3,856 assertions in 58.097 seconds, with zero failures, errors or skips. The six new feature tests cover the Phase 17 cases above. PHP syntax, scoped Pint, Composer validation, platform requirements, dependency advisory audit, Blade compilation, configuration cache and the two route registrations passed. The existing development HTTP smoke checks passed. Private evidence is under `storage/app/phase17/`.

**Browser.** Chromium 159.0.8154.6 used the isolated loopback host at `http://127.0.0.1:8014`. Eight workflows covered NewsArticle and citations, actual language switching, reciprocal article and category URLs, News XML parsing and six sitemap destinations, no-JavaScript SSR with a Googlebot-News user agent, both languages in search, consent privacy, admin sign-in and locale CSRF. Eight public URL variants passed 104 geometry checks at 320, 360, 375, 390, 414, 430, 768, 820, 1024, 1280, 1366, 1440 and 1920 CSS pixels. Dashboard and SEO settings passed four checks at 375 and 1440 pixels. Four article/category URLs rendered correctly with JavaScript disabled. The run logged zero page errors, third-party requests or HTTP 5xx responses. The browser results, screenshot and XML checks used synthetic records. Physical devices and other engines were outside the run. The QA listener, data and temporary login files were removed.

**Execution boundary.** The separate News sitemap can be inspected locally and its public advertisement is opt-in. D10 crawler selections and production activation await the owner. No Search Console property was connected and no sitemap was submitted. News or Discover inclusion, indexing, traffic and ranking remain unverified. [Deployment controls and measurement](DEPLOYMENT.md#phase-17-production-discovery) · [Consolidated Phase 09–17 dependencies](#u-consolidated-phase-0917-dependency-register)

## Phase 16 advanced search and editorial quality

**PHASE 16 — PARTIALLY COMPLETE.** The owner authorized Phase 16 in `E:\news new`. The local stack is Laravel 13.45.0, PHP 8.5.13, MySQL 8.4.9 and the existing Blade, Bootstrap and jQuery frontend. Phase 15.1 was accepted for isolated technical SEO. Its production origin, crawler policy and account-level verification remain open. [Implementation and official references](SEARCH_OPTIMIZATION.md#phase-16-advanced-search-and-editorial-quality)

### Optimization and editorial evidence

| Requirement | Existing implementation | Correction | Evidence and status |
|---|---|---|---|
| AEO and article clarity | Published summaries, sanitized body and exact-revision claim review | Warn on missing or repeated lead copy and skipped heading levels. Keep the direct explanation in visible copy. | Saved-copy warnings and page rendering passed with fixtures. Factual accuracy, original reporting, uncertainty, language quality and factual context require human assessment. FAQ markup requires suitable approved content. |
| AIO, GEO and provenance | Server-rendered articles, configured canonicals, source rows and AI-origin disclosure | Publish only verified publisher references that pass URL validation. Base citations on the same links visible to readers. | The browser with JavaScript disabled read article content. HTTP assertions excluded pending sources, protected paths, credential-bearing URLs, evidence excerpts and drafts. Live retrieval and citations remain unmeasured. |
| Semantic SEO and links | Localized articles, category taxonomy and existing duplicate safeguards | Search verified titles and summaries plus active localized category labels. Advisory checks generic link text and the first 20 distinct internal destinations using local data. | Localized ranking, heading/link fixtures and a browser link crawl passed. Entity names, category description quality and other editor-authored links require editorial assessment. |
| E-E-A-T and editorial trust | Stored byline, conditional publisher identity, verified dates, corrections and human endorsement | Keep provenance visible. Advise on source attribution and featured-image alt text in the existing editorial screen. | Rendered author, chronology, AI-origin and missing-identity cases plus unchanged revision hash and approval regressions. Publisher identity and production policy copy await approval. |
| SXO and search | Eligibility, noindex, navigation, language choice and consent | Rank by exact, prefix or partial headline, then summary and active category. Break ties by recency and stable ID. Preserve locale and normalized query on subsequent pages. | MySQL corpus, pagination and browser journeys passed. Relevance across a real newsroom archive and search satisfaction remain unmeasured. |
| Structured data | `NewsArticle`, `BlogPosting` and `BreadcrumbList` | Add matching absolute `url`, `inLanguage`, eligible `articleSection` and public `citation`. | Parsed article JSON-LD and public breadcrumbs. Private evidence and invented reviewer or publisher identities are excluded. |
| Crawler and preview controls | Environment-aware robots, noindex, route protections and canonical Host | Preserve the approved behavior and document owner decisions for search, retrieval and training. | Local crawler and host regressions passed. D10, deployed robots, site ownership and live indexing remain open. |

The private warnings use saved copy and local queries. The fixture caught repeated lead copy, a skipped level, generic link text and an unavailable destination. Sources and alt text are inspected as advisory input. Running the check left the saved snapshot, lock and content hash intact. The existing evidence-bound AI draft and factual advisory flows remain the available AI controls. Standalone SEO rewrite, translation-quality scoring and semantic fact-checking are outside this implementation. The full regression exercises unsupported claims, malicious input, independent endorsement and exact-revision invalidation through existing workflows. No provider was called.

### Search relevance and browser evaluation

All 17 synthetic English and Bengali corpus cases matched their expected status and ordered headlines. The fixture recorded zero incorrect results and zero missing expected results, with HTTP kernel measurements of 5.1–22.4 ms. A separate 13-result case verified the localized second page and normalized pagination links. These deterministic cases evaluate literal relevance and eligibility on MySQL, with no production archive or field sample.

| Query cases | Expected | Observed |
|---|---|---|
| `Bridge renewal`, repeated spaces, `renewal` | Exact and prefix matches lead. Substrings rank ahead of summary and category. Recency breaks ties. | Expected ordered lists matched. |
| `renewal timeline`, `committee considered`, `hearing` | Select the relevant partial headline or summary. | Each returned its expected story. |
| `সেতু` in Bengali and English | Return the verified Bengali item in Bengali. Exclude it from English. | One Bengali match and zero English matches. |
| `Pending notice`, `Withdrawn update`, `Future update`, `Expired update`, `Unverified headline`, `absent topic` | Return an empty eligible result list. | All six lists were empty. |
| `100%`, 121 characters, array query | Match the literal percent sign. Reject the oversized and array inputs with 422. | One literal match and both 422 responses. |

Chromium 159.0.8154.6 at `http://127.0.0.1:8014` passed nine workflows. It exercised the home, category, article, blog, About, search, paginated listing and Bengali article. It also exercised the SEO settings/media modal and saved exact-revision validation form, scoped editor access, guest rejection, consent privacy and real CSRF rejection. Public templates passed 104 geometry checks at 320, 360, 375, 390, 414, 430, 768, 820, 1024, 1280, 1366, 1440 and 1920 CSS pixels. Four admin checks at 375 and 1440 pixels passed. The link crawl checked 29 same-origin destinations, and eight public URLs rendered with JavaScript disabled and a crawler user agent. There were zero page exceptions, external requests or HTTP 5xx responses. Desktop article, 375-pixel translation and editorial review screenshots are private under `storage/app/phase16/`. Chromium was the browser used. Physical devices and other engines were outside the run. The QA listener, synthetic records and login-state files were removed.

### Laboratory performance and database preservation

Each baseline and current result is the median of three fresh desktop Chromium navigations per route, with identical isolated data for the paired measurement. Six requests and zero CLS were recorded per route in both runs. HTML size is the response body. The article query count was 18, 19 and 19 after the change. This small run establishes the observed difference, with causality and production load unresolved. INP and field traffic were unavailable.

| Route | Queries before → after | HTML bytes before → after | TTFB ms before → after | Response ms before → after | LCP ms before → after |
|---|---:|---:|---:|---:|---:|
| Home | 27 → 27 | 9,538 → 9,538 | 78.0 → 93.3 | 136.5 → 120.7 | 136 → 164 |
| Category | 17 → 17 | 6,644 → 6,644 | 57.0 → 47.4 | 91.7 → 98.8 | 120 → 104 |
| News article | 18 → 19 | 7,623 → 7,732 | 58.1 → 53.8 | 107.6 → 104.1 | 108 → 112 |
| Search | 16 → 16 | 6,886 → 6,886 | 61.4 → 57.9 | 112.2 → 87.9 | 144 → 116 |

Development and isolated testing use separate MySQL databases. Both schemas have 24 applied migrations, 52 tables and 76 foreign keys with zero orphan relationships. The Phase 14.2 comparison matched all 91 original development record fingerprints and the saved application-key fingerprint. The schema and ERD require no change.

### Defects, acceptance and security regression

The clean baseline passed 232 tests with 3,616 assertions in 57.213 seconds. The final isolated MySQL suite passed 236 tests with 3,691 assertions in 57.659 seconds, with zero failures, errors or skips. The focused search, editorial and public regression passed 38 tests with 507 assertions. The full suite covers authentication, CMS, exact publication review, research, automation, media, retention, social, ads, consent and Phase 15 SEO. Changed PHP syntax, scoped Pint, Composer validation, platform requirements, locked advisory audit, route listing, migration status, Blade compilation and route compilation passed. Private evidence includes the baseline and final JUnit files, per-query results, browser results and paired timing samples.

| Defect | Root cause | Correction and retest |
|---|---|---|
| A newer weaker match displaced an exact headline | All matching results used publication order | Explicit relevance ranks and deterministic tie-breaks. The ordered fixture matched all tiers. |
| Pagination carried unrelated query input and could lose the active language | Search reused the raw request query | Keep normalized `q` and the resolved locale only. The subsequent Bengali page and out-of-range 404 passed. |
| Legacy source rows could expose unverified or unsafe links | Public rendering read source rows without an explicit verification filter | Require verification, a real publisher label and safe HTTPS. Reader/crawler HTML and JSON-LD agreed and private fixture markers were absent. |
| The private review gave no feedback about copy structure or links | Existing review focused on claim evidence and lifecycle gates | Add read-only warnings inside the authorized screen. Actual form, authorization and exact-revision assertions passed. |

| Acceptance items | Result | Evidence and limitation |
|---|---|---|
| P16-T01–T08 | Isolated pass for technical checks. Editorial acceptance is partial. | Headline/summary rendering, exact-review tests and heading warnings. Approve factual summaries, context and any genuine FAQ copy through editorial review. |
| P16-T09–T18 | Isolated pass | SSR with JavaScript disabled, approved-source rendering, chronology, private evidence and ineligible content coverage. Live retrieval remains unverified. |
| P16-T19–T26 | Isolated pass for managed routes and relationships. Editorial acceptance is partial. | Locale and category precision, bounded contextual link checks and the previous duplicate safeguards. Entity and description accuracy require review of actual articles. |
| P16-T27–T36 | Isolated pass for implemented safeguards. Production identity and editorial acceptance remain open. | Actual fixture byline, conditional publisher, no generated reviewer, approved About fixture, correction dates, AI-origin marker, high-risk review and exact revisions. |
| P16-T37–T48 | Isolated pass | Ordered relevance, both locales, malformed and oversized query handling, excluded articles, pagination, locale switching, advertising and consent regressions. |
| P16-T49–T58 | Isolated pass. D10 and deployed behavior remain pending. | JSON-LD matches public fields. Test and browser cover private exclusions, robots, noindex and canonical-host safeguards. |
| P16-T59–T68 | Isolated pass for existing AI and security workflows | Evidence-bound request and response validation, exact revisions and live AI gates. Existing prompt-injection and unsafe-rich-text cases, bound search, real CSRF 419, role checks and private-source tests ran. |
| P16-T69–T80 | Isolated pass for implemented controls and regression. Editorial and production acceptance remain partial. | Metadata, XML and RSS, redirects, locales, responsive controls, search corpus, private advisory, schema and documentation verification. Actual journalism, field performance and live provider behavior remain unevaluated. |

### Changed files and handover

| Action | Files |
|---|---|
| Created | `app/Services/EditorialContentQuality.php`, `app/Support/PublicSource.php`, `tests/Feature/AdvancedSearchOptimizationTest.php` |
| Modified runtime and views | `app/Http/Controllers/Admin/EditorialValidationController.php`, `app/Http/Controllers/Public/SearchController.php`, `app/Http/Requests/Admin/Cms/SaveArticleRequest.php`, `app/Services/PublicContentResolverService.php`, `app/Support/PublicArticlePresenter.php`, `resources/views/admin/cms/articles/validation.blade.php` |
| Modified tests | `tests/Feature/EditorialValidationTest.php`, `tests/Feature/PublicFrontendTest.php` |
| Modified documentation | `README.md`, `docs/AI_ENGINE.md`, `docs/ARCHITECTURE.md`, `docs/BACKEND.md`, `docs/CHANGELOG.md`, `docs/DATABASE.md`, `docs/DEPLOYMENT.md`, `docs/EDITORIAL_POLICY.md`, `docs/FRONTEND.md`, `docs/PERFORMANCE.md`, `docs/SEARCH_OPTIMIZATION.md`, `docs/SECURITY.md`, `docs/SEO.md`, `docs/TASKS.md`, `docs/TESTING.md`, `docs/UI_UX.md` |

Production cPanel, Cloudflare and CDN checks, publisher and policy approval, D09 and D10, authorized search-console access and verification of live crawl, indexing and AI citations remain in the [consolidated Phase 09–16 dependency register](#u-consolidated-phase-0914-dependency-register). Phase 17 is ready for separate authorization for Google News eligibility, News XML sitemap, Discover, international search and reciprocal hreflang work. Production publisher and crawler decisions still govern those deployment checks.

## Phase 15.1 technical SEO completeness audit

The local audit applies the 55-item owner inventory. Phase 15 overall remains partial pending live origin, Search Console and policy verification. Google News sitemap and reciprocal hreflang remain Phase 17 work.

| Baseline | Fresh Phase 15.1 result |
|---|---|
| Runtime and schema | Laravel 13.45.0, PHP 8.5.13 and MySQL 8.4.9. Development and isolated test matched at 24 migrations, 52 tables and 76 foreign keys. Zero orphan relationships detected. |
| Pre-change full regression | 226 tests and 3,567 assertions passed in 57.820 seconds on isolated MySQL. |
| Final full regression | 232 tests and 3,616 assertions passed in 57.467 seconds on isolated MySQL. Changed PHP syntax, scoped Pint, Composer validation and platform requirements, Blade and route compilation passed. |
| Defect reproduction | Four focused tests failed before correction. A trusted proxy's forwarded host affected request-derived links. The language switch reused the previous locale and slug. Discovery accepted an impossible correction date. Public navigation linked to an unpublished page. Retests also covered invalid locale input in a session, alternate-port returns, RSS control characters, and visible-copy metadata. The legacy menu fixture was updated to supply a published translation before asserting the public link. |
| Development preservation | No schema or ERD change. The development comparison retained the same 91 pre-migration record fingerprints and application key fingerprint from the Phase 14.2 evidence. Browser fixtures used the isolated test schema and did not activate live providers. |

**Real browser.** Chromium 159.0.8154.6 passed nine workflows, 16 responsive checks at 320–1920 CSS pixels, and a same-origin crawl of 15 fixture links. It verified saved SEO fields in public output, the media controls, redirect creation and disablement, external redirect rejection, locale switching, discovery, noindex, ads.txt, consent cache headers and HTTP 419 without a CSRF token. There were zero JavaScript errors, external requests or HTTP 5xx responses. Browser evidence is private under `storage/app/phase15-1/`. The QA listener and fixtures were cleaned up. Firefox and WebKit were unavailable. Physical devices were outside the run.

“Tested” means isolated or local evidence for the specified application scope. “Partial” identifies a remaining scope boundary or an editorial input requirement. [Implementation and official sources](SEO.md#phase-151-audit-corrections)

| Requirement | Existing Implementation | Correction | Verification Evidence | Final Status | Remaining Action |
|---|---|---|---|---|---|
| 01. Trusted canonical origin | `APP_URL` origin centralizes document and discovery links. | Use the same exact origin for locale returns and the production request boundary. | Canonical and host regression. | Tested | Supply and verify the production HTTPS origin. |
| 02. Host-header injection | Canonical tags were protected. Request-derived links still depended on Host. | Reject a mismatched production host with 400. | Accepted configured host and rejected mismatched direct Host. | Tested | Verify upstream host handling on the authorized deployment. |
| 03. Forwarded-host validation | Framework could consume forwarded authority for trusted proxies. | Exclude forwarded host and standardized forwarded authority from trusted header flags. | Trusted-proxy spoof fixture confirmed approved URL and rejected forged authority. | Tested | Verify deployed proxy addresses and HTTPS forwarding. |
| 04. Canonical normalization | Same-origin overrides and supported query keys. | Custom page canonicals use the persisted localized slug. | Case-variant custom URL and tracking-free pagination assertions. | Tested | — |
| 05. Self-referencing canonicals | Eligible routes emit fallback canonicals and validate public override targets. | Retain validated editorial exceptions. | Article, custom page, listing and malicious override fixtures. | Tested | — |
| 06. Unique titles | Stored titles and content fallbacks. | Distinguish pagination titles by page number. | Rendered metadata and pagination tests. | Tested for generated titles | Review intentionally repeated editorial overrides. |
| 07. Unique descriptions | Stored SEO descriptions and article summaries. | Use visible published body copy for missing descriptions on supported pages and articles. | About-page HTML supplied a distinct description. | Partial for editorial coverage | Supply distinct copy for empty categories or repeated editorial descriptions. |
| 08. Article metadata | Article, byline and content metadata. | Use visible body fallback and eligible image alt for social preview. | News/blog, private-image and social metadata regressions. | Tested | — |
| 09. Category metadata | Active translation supplies title and description. | Exact localized slug takes precedence over a legacy base-slug collision. | Localized routing and category rendering tests. | Tested | Editorial description where needed. |
| 10. Homepage metadata | Approved page, site defaults and brand fallbacks. | Preserve existing settings and cache behavior. | SEO settings save then read public metadata. | Tested | — |
| 11. Legal and informational metadata | Published translations supply heading and SEO. | Use visible body fallback and remove links to unpublished entries. | Draft versus published About and public legal regressions. | Tested | Publish approved legal copy when available. |
| 12. Slug generation and validation | CMS validates localized slug syntax and reserves published URLs. | Normalize rendered canonical casing to the persisted value. | CMS slug, revision and custom URL tests. | Tested | — |
| 13. Duplicate URL prevention | Canonical, uniqueness constraints and explicit locale queries. | Resolve localized category conflicts deterministically. | Alias, duplicate canonical, query and category fixtures. | Tested | Host aliases need authorized deployment configuration. |
| 14. Secure internal redirects | Stored redirects validate type, locale and public destination. | Locale return also validates exact origin, safe path and published equivalent. | External, alternate-port, private, missing and valid redirects. | Tested | — |
| 15. Redirect loop prevention | Source-to-self rejection. | Preserve direct public target requirement. | Self-loop and recursive mapping fixtures. | Tested | — |
| 16. Redirect chain prevention | Missing targets cannot resolve through other redirects. | Preserve direct lookup. | Chain fixture returns 404. | Tested | — |
| 17. Pagination | Real links and separate page canonicals. | Add per-page titles. | Valid pages, 400 for malformed values and 404 for out-of-range pages. | Tested | — |
| 18. Search noindex | Search metadata excludes index. | Preserve search query behavior. | Production search fixture checks noindex/follow while canonical omits search term. | Tested | — |
| 19. Robots metadata | Route and editorial directives. | Preserve private and non-production restrictions. | Production/non-production, search and preview regression. | Tested | — |
| 20. Environment-aware robots.txt | Dynamic route advertises HTTPS sitemap only in production. | Apply the same host boundary as other production routes. | Local and production-mode robots tests. | Tested | Verify the served production file. |
| 21. Non-production indexing | Meta and response headers, with protected previews. | Preserve noindex even when discovery is reachable for local QA. | Browser metadata, header and route checks. | Tested | Keep deployed staging access restricted. |
| 22. XML sitemap | Existing locale/resource index and chunks. | Keep discovery on eligible live records. | Real XML parse for index and children. | Tested | — |
| 23. Sitemap XML validity | XMLWriter and escaped URL output. | Guard missing parents and clean legacy XML text for RSS. | Parsed namespaced sitemap and RSS with reserved characters. | Tested | — |
| 24. Sitemap splitting | 1,000 URLs per shard. | Exercise the boundary with a populated fixture. | 1,001 URLs split into 1,000 and one. An unavailable third shard returned 404. | Tested | Monitor actual volume in production. |
| 25. Sitemap lastmod | Publication and significant correction dates. | Reject correction dates outside publication-to-now. | Persisted real correction and malformed future date fixtures. | Tested | Non-article entries omit lastmod where change evidence is unavailable. |
| 26. Sitemap eligibility | Shared public scope excludes unpublished and nonindexable material. | Recheck public parent during eager load. | Draft, future, unverified, withdrawn, expired, noindex and duplicates absent. | Tested | — |
| 27. RSS | Up to 50 recent indexable articles in selected locale. | Base feed resolves default language independently of session. | Default and translated feeds parsed under a non-default session. | Tested | — |
| 28. RSS XML and discovery | RSS 2.0 endpoint and HTML alternate. | Strip XML-invalid controls from text. | XML escaping, parser and browser response. | Tested | — |
| 29. Stable locale URLs | Explicit non-default `?locale=CODE` links. | Switch between verified localized slugs and update links from localized category configuration. | Bengali link and cross-language article navigation. | Tested | Reciprocal hreflang stays Phase 17. |
| 30. Session-independent access | Explicit locale overrides session. | Reject malformed locale even with a valid stored preference. | Locale array, wrong locale, cookie-free and explicit English/Bengali tests. | Tested | — |
| 31. HTML language | Resolved locale sets the document language and direction. | Preserve renderer. | Chromium and feature assertions on `lang`. | Tested | — |
| 32. NewsArticle | Server-rendered article JSON-LD. | Shared validated correction timestamp. | Parsed real browser and feature JSON-LD. | Tested | — |
| 33. BlogPosting | Blog article type drives JSON-LD. | Preserve type and visibility check. | Parsed BlogPosting and private canonical fixture. | Tested | — |
| 34. Publisher information | Explicit owner-confirmed publisher setting. | Preserve omission when unset. | Both configured and omitted publisher cases. | Tested | Owner to supply verified production identity when available. |
| 35. Author attribution | Real stored author is visible and supplies JSON-LD. | Preserve identity source. | Visible byline and parsed matching author. | Tested | — |
| 36. Breadcrumbs | Article/category breadcrumb from visible hierarchy. | Suppress ineligible category targets. | Public breadcrumb and private preview regression. | Tested | — |
| 37. Publication/modification dates | Stored publication and significant correction fields. | Share chronology checks across HTML, JSON-LD and XML. | Valid correction and future-date rejection tests. | Tested | — |
| 38. JSON-LD consistency | Approved copy, canonical and visible public fields. | Keep breadcrumb destinations and dates aligned. | Parsed metadata, draft-exclusion and private-preview tests. | Tested | — |
| 39. Open Graph | Canonical OG URL, titles, descriptions and images. | Include eligible image alt metadata when available. | Canonical-to-OG agreement and media regression. | Tested | — |
| 40. Social cards | Twitter card type with OG fallback. | Emit explicit title, description and eligible image fields. | Rendered social metadata and SEO settings checks. | Tested | External social preview behavior needs its own authorization. |
| 41. Alternative text | Stored alt text for rights-cleared images. | Reuse eligible alt text in social tags. | Media and public image tests. | Tested | — |
| 42. Dimensions and variants | Existing responsive picture component and derivative manifest. | Preserve existing delivery. | Media variant and responsive checks. | Tested locally | Live R2/CDN verification remains pending. |
| 43. LCP image loading | Existing eager/high-priority lead image and lazy secondary images. | Preserve current strategy. | Rendered priority attributes and responsive regressions. | Tested for markup | Field LCP stays in Phase 18. |
| 44. Image metadata/attribution | Approved captions and attribution in visible figures. | Preserve media rights and visibility gates. | CMS and media renderer checks. | Tested | — |
| 45. Internal linking | SSR anchors and stored navigation. | Hide unavailable legal pages and disabled category targets. Resolve translated category destinations. | Draft/published navigation fixture and Chromium link crawl. | Tested for managed links | — |
| 46. Broken-link detection | Manual local smoke coverage. | Crawl fixture links from homepage, category and article. | Same-origin link responses and archived/unavailable route tests. | Tested for the isolated fixture | Production and arbitrary editor-authored links require a live audit. |
| 47. Crawlable SSR | Blade renders visible copy without JavaScript. | Preserve baseline. | HTTP body assertions and real Chromium. | Tested | — |
| 48. HTTP response codes | Framework error views and explicit routes. | Add audit coverage for mismatched production host, locale and pagination. | 200, redirect codes, 400, 403, 404, 419, 429, 500 and 503 across existing and targeted tests. | Tested | — |
| 49. Soft 404 prevention | Ineligible articles and absent pages return 404. | Remove corresponding managed navigation entries. | Browser and fixture missing routes return HTTP 404. | Tested | D09 permanent removal and HTTP 410 stay deferred. |
| 50. Admin authorization | Existing settings permission and session middleware. | Preserve role boundary. | Guest rejection, editor denied and owner accepted. | Tested | — |
| 51. Form validation and audit | Validated SEO settings and redirect upsert audited. | Retest real forms and reject external destinations. | Form and redirect create/disable evidence, plus database audit assertion. | Tested | — |
| 52. Persistence and cache | Existing settings, navigation and redirects tables. | Invalidate public menu cache after category writes or deletion. | Database persistence, public readback and cache fixture. | Tested | — |
| 53. Search Console readiness | HTTPS environment, sitemap and operator instructions. | Document exact origin, ownership, XMLWriter, proxy and validation steps. | Local routes and release checklist verified. | Live verification blocked | Owner ownership/access and approved production validation. |
| 54. Ads and consent | Existing master and provider gates plus private preferences. | Preserve advertising and cache behavior. | Full regression and local ads.txt/consent browser checks. | Tested locally | Live advertising and CMP remain separate dependencies. |
| 55. Publication and retention | Existing revision boundaries, eligibility and D09 gate. | Recheck eligibility when serializing discovery. | Draft/future/withdrawn/expired and full publication/retention regressions. | Tested locally | D09 executor remains deferred. |

**Files and boundaries.** The database and ERD require no changes. Owner and live dependencies remain in the [Phase 09–15 dependency register](#u-consolidated-phase-0914-dependency-register).

| Action | Files |
|---|---|
| Created | `app/Http/Middleware/EnsureCanonicalHost.php` |
| Runtime | `bootstrap/app.php`, public `ArticleController.php`, `CategoryController.php`, `DiscoveryController.php`, `ListingController.php`, `LocaleController.php`, `PageController.php`, `EnsureLocaleContext.php`, `Article.php`, `AdminWebsiteSettingsService.php`, `CategoryCmsService.php`, `PublicContentResolverService.php`, `SiteConfigurationService.php`, `PublicArticlePresenter.php`, `PublicNavigation.php`, `PublicSitePresenter.php`, `PublicUrl.php`, `resources/views/layouts/frontend.blade.php` |
| Regression | `tests/Feature/TechnicalSeoTest.php`, `PublicFrontendTest.php`, `AdminDashboardTest.php` |
| Documentation | `SEO.md`, `SEARCH_OPTIMIZATION.md`, `ARCHITECTURE.md`, `FRONTEND.md`, `BACKEND.md`, `SECURITY.md`, `DATABASE.md`, `TESTING.md`, `TASKS.md`, `CHANGELOG.md`, `DEPLOYMENT.md` |

## Phase 15 technical SEO

Phase 15 implements the independently authorized local technical SEO scope. Live crawl, indexing and production acceptance remain open. The separately referenced Master Implementation Prompt was unavailable. Implementation follows the supplied technical priorities and project documentation, which assigns RSS to Phase 15.

| Pre-change check | Verified basis |
|---|---|
| Application and database | Laravel 13.45.0, PHP 8.5.13 and MySQL 8.4.9. `news_app_dev` and `news_app_test` matched at 24 migrations, 52 tables and 76 foreign keys, with zero orphan relationships. |
| Isolated regression | 220 tests and 3,491 assertions passed in 55.309 seconds before editing. |
| Development smoke | Homepage, latest news, preferences and guest administration routes behaved as expected. An unavailable article and the disabled seller endpoint returned 404. |

Final isolated regression passed 226 tests and 3,567 assertions in 57.924 seconds. The six SEO tests cover host and forwarded-host input, canonical/OG/JSON-LD agreement, author and publisher provenance, news and blog types, breadcrumbs, sitemap and RSS parsing, locale and editorial eligibility, noindex and duplicate exclusions, pagination status, and redirect permission, validation and audit behavior. The full suite includes preview privacy, public error contracts, advertising, consent, CSRF, media, publication, retention and reporting controls.

Real Chromium 159.0.8154.6 passed six workflows with 16 responsive checks across 320–1920 CSS pixels. The browser exercised article metadata, locale-stable internal links, robots and feed discovery, expected 400/404 responses, the seller gate, administration access, SEO form validation, rejection of external redirects and Cancel. It recorded zero JavaScript errors, external requests or HTTP 5xx responses. The test server was stopped and synthetic articles, users and ad/reporting fixtures were cleaned up. Other browser engines, physical devices and live search-engine indexing were outside this run. Private evidence is under `storage/app/phase15/`.

The implementation uses existing tables. [URL and discovery implementation](SEO.md#phase-15-technical-seo) · [Outstanding dependencies](#u-consolidated-phase-0914-dependency-register)

## Phase 14.2 development synchronization and handover

**PHASE 14.2 — DATABASE SYNCHRONIZATION & HANDOVER COMPLETED.** At this handover, Phase 14 remained **PARTIALLY COMPLETE** for live, policy and production acceptance, and Phase 15 had not started.

### Current verification

| Check | Phase 14.2 evidence |
|---|---|
| Fresh preflight | The local Laravel connection and MySQL server identity both resolved to `news_app_dev` on loopback `127.0.0.1:3307`, MySQL 8.4.9. The development-only grant, InnoDB and `utf8mb4_unicode_ci`, table definitions, constraints, and both exact migration paths were verified. Only reference data and local operational records were present. Users, articles, media, ad configurations and provider data were empty. The baseline was 22 applied migrations, 48 tables, 91 records and 71 foreign keys with zero orphans. The Laravel dry run showed additive inventory and article changes, two inactive sidebar inserts and four reporting tables. |
| Backup and independent restore | A single-transaction logical backup of all 48 tables completed at 99,160 bytes. The SHA-256 `0352fbaef6eb653b4493cf23cf4f6e45303dfef9ad3c0ac55aa7984929e720d1` matched before restore and again before migration. The backup and manifest are in the owner-restricted local recovery vault outside the repository. The restore used MySQL 8.4.9 on a different loopback port, server UUID and data directory, in `news_app_dev_recovery_p142`. All 48 table definitions and column metadata, 91 record fingerprints, 22 migration records and 71 foreign keys matched. MySQL's DDL printer represented some equivalent character sets explicitly on the recovery instance. Column metadata showed identical actual character sets and collations. |
| Migration application and preservation | Only `000119_extend_advertising_inventory` and `000120_create_adsense_reporting_tables` ran, both in batch 10. Comparison of the old column projections before and after matched all 91 records, including the original migration history and placement rows. Only `ad_configurations` and `articles` gained columns or indexes. The application key fingerprint matched. [Schema and ERD verification](DATABASE.md#phase-142-verified-development-schema) |
| Development and isolated test comparison | Both schemas had 24 applied migration names, 52 physical tables and 76 foreign keys with zero orphans. Normalized `SHOW CREATE TABLE` definitions matched across all tables with only auto-increment counters excluded. This compares physical columns, defaults, collations, indexes and foreign-key actions. Scoped isolated lifecycle checks retained populated legacy inventory after `000119` and retained the populated campaign when `000120` was rolled back and reapplied, restoring 24 migrations and 52 tables. |
| Advertising and reporting | Both new sidebar banners were inactive and all seven stored placements were inactive. The campaign table and all four new reporting tables had zero records. The `AdSenseConnection` model loaded against the schema and retained its hidden encrypted credential cast. Runtime master and provider controls, advertising host and fixture switches, seller publication, site verification, reviewed CSP enablement and reporting were OFF. The existing CMP contract denied consent. The Google AdSense and Google Privacy & Messaging proposal retains vignettes OFF and read-only reporting. Live account connection, tracking and production activation remain disabled. |
| Development application and security smoke | A read-only Laravel HTTP-kernel check returned 200 on `/`, `/latest-news`, `/admin/login` and `/advertising-preferences`, a guest redirect to login on `/admin`, `/admin/ads` and `/admin/ads/reporting`, and 404 on an unavailable article and `/ads.txt`. It confirmed non-production robots metadata, private no-store preferences, same-origin script policy on the preferences route, login frame protection, and absence of live advertising and CMP scripts on the homepage. Sessions and cache were in memory for this check. |

**Recovery procedure exercised.** Verify the manifest and SHA-256 of the private SQL dump. Restore to a new empty database on a separate loopback MySQL instance of the same version. Load the table definitions and rows with foreign-key checking enabled, deferring creation of foreign keys for cyclic relationships until after inserts. Add every foreign key with MySQL validation, then verify schema, actual column metadata, migration history, record fingerprints and zero orphans. Preserve the existing Laravel application key. If a future migration fails, retain the original and the partially changed schema and inspect both. Use the isolated restore as the recovery source and obtain authorization for any repair or replacement of the active database.

**Automated regression.** PHPUnit 12.5.45 ran against the isolated `news_app_test` schema on MySQL 8.4.9 at `127.0.0.1:3307`. PHP 8.5.13 and Laravel 13.45.0 passed **220 tests and 3,491 assertions** in 56.535 seconds. Composer strict validation and platform checks passed. The full suite covers the previous frontend, CMS, AI, research, media, social, publication and retention safeguards. Advertising coverage includes the local configuration, serving and consent contracts, reporting authorization and credential encryption, synchronization, RBAC and CSRF.

**Browser smoke.** Real Chromium 159.0.8154.6 passed **10 workflows and 42 responsive geometry checks** at 320–1920 CSS pixels with zero unexpected HTTP errors, JavaScript errors or external requests. The isolated run covered public and Bengali layouts, ads OFF, owner/editor access, CSRF, inventory, preview, consent denial/grant/withdrawal, blocked creative or loader, seller behavior, editorial review, and keyboard reporting authorization through fixture sync and disconnect. Cleanup confirmed zero remaining fixture users, articles, campaigns, ad controls, active placements and reporting data. Private browser evidence is under `storage/app/phase14-2/`. Firefox and WebKit were unavailable. Physical devices and assistive technologies were not tested.

### Phase 15 readiness

Separate authorization can start local technical SEO work. The read-only audit found no outstanding Phase 09–14 dependency that blocks that scope.

| Area | Current implementation and remaining work |
|---|---|
| Canonical and article metadata | Public templates render canonical, robots and Open Graph tags. Article metadata uses headline, summary and eligible media fallbacks. Request-derived canonicals, paginated URLs, a trusted canonical origin and consistency with JSON-LD remain Phase 15 work. |
| Robots and discovery | Non-production HTML is noindex/nofollow. Production search and opted-out articles use noindex/follow. Private and error responses have noindex. The tracked static `robots.txt` is permissive. XML sitemap, news sitemap, RSS and hreflang output were absent. The Phase 17 roadmap retains news sitemap and reciprocal hreflang. D10 crawler policy remains an owner decision. |
| Structured data and media | NewsArticle and BlogPosting output includes publication and significant correction dates, eligible image and author when present. Publisher markup is absent. Public media requires cleared rights and supports alt text, dimensions, variants, caption and attribution. Actual CDN delivery requires live verification. |
| Routing and visibility | Named category, news, blog, listing and page routes exist. Article visibility requires published, due, verified and unexpired content with a verified translation. Locales currently use query/session context. Locale-qualified URLs and stable canonical links for sessionless crawlers remain unresolved. Missing or ineligible content returns 404. Regression covers 403, 404, 429, 500 and 503 responses. |
| Ads, cache and retention | Sponsored links mark outbound links with `rel="sponsored noopener noreferrer"`. `/ads.txt` publishes one authorized Google seller row or returns 404. Consent-related responses use private/no-store where applicable. Withdrawal returns 404 and removes articles from listings and search while retaining history. D09 still gates permanent removal and HTTP 410. |

Live crawl/index checks depend on an approved production origin and host configuration and access to the site's verification tools. Existing approvals for regional consent, sponsorship and legal copy, live Google and social accounts, source verification, D09 retention and production cache/hosting remain in the [current dependency register](#u-consolidated-phase-0914-dependency-register).

### Historical evidence

| Recorded run | Full regression | Chromium workflows | Geometry checks |
|---|---:|---:|---:|
| Initial Phase 14 | 212 tests / 3,324 assertions | 8 | 35 |
| Initial Phase 14.1 | 220 tests / 3,472 assertions | 9 | 42 |
| Phase 14.1 configuration and Chromium follow-up | 220 tests / 3,491 assertions | 10 | 42 |

The [115-item technical matrix](#phase-14-acceptance-matrix), [65-item owner checklist](#phase-14-owner-checklist) and [current Phase 09–14 dependency register](#u-consolidated-phase-0914-dependency-register) define the acceptance record.

## Phase 14.1 AdSense and reporting execution report

**Phase 14.1 was partially complete at handover.** The proposal specified Google AdSense as the primary ad network, Google Privacy & Messaging as the proposed CMP, vignettes disabled and read-only reporting. Additional networks were unapproved. Live ads, actual account connection, tracking and production activation stayed disabled. At the end of Phase 14.1 the development migration, live CMP validation, approved disclosures, publisher and site verification, and hosting were outstanding. [Owner configuration proposal](ADS_MANAGEMENT.md#owner-configuration-proposal)

| Area | Evidence and outstanding scope |
|---|---|
| Fresh baseline | Before changes, Laravel 13.45.0, PHP 8.5.13 and MySQL 8.4.9 were confirmed. The isolated baseline passed 212 tests and 3,324 assertions in 55.41 seconds. |
| Development migration difference at handover | A read-only inspection confirmed local `news_app_dev` at 22 migrations and 48 tables. The `000119_extend_advertising_inventory` dry run emitted the expected additive SQL and inactive sidebar inserts. Both `000119` and `000120_create_adsense_reporting_tables` were pending in development at the end of Phase 14.1. |
| Isolated schema lifecycle | `news_app_test` rolled the new reporting migration back and reapplied it, 24 → 23 → 24 migrations and 52 → 48 → 52 physical tables. The populated ad configuration was preserved. A separate pre-Phase-14 fixture retained all legacy campaign values after applying `000119`, with its new index and restrictive creative FK confirmed. The reporting row identity index and restrictive connection FK were also confirmed. [Reporting ERD](ERD.md#phase-141-adsense-reporting) |
| Serving contract | Existing eligibility and placement controls protect the trusted responsive display template. Google loading is scoped to approved publisher, site, placements, consent and CSP. The local browser uses a deterministic loopback script. A shared script promise, per-unit initialization guard, current viewport and failure fallback protect the article surface. |
| CSP and consent | Public Google fixture pages use a scoped nonce, strict-dynamic and exact frame, image and connection origins. Administrative script CSP stays same-origin. The proposed Google Privacy & Messaging path uses synthetic browser events in isolated QA. The live consent contract continues to deny. Consent-dependent HTML stays private and no-store. Production resource inventory and Cloudflare behavior remain unverified. |
| Vignette scope | Disabled by the owner proposal. Any future format or frequency verification requires separate authorization. [Google vignette guidance](https://support.google.com/adsense/answer/16531962) |
| OAuth and keys | Fixed Google endpoints, readonly scope, S256 by default, single-use hashed state, verified administrator and session, exact callback, explicit account selection, and encrypted credentials. Disconnect supports local removal and separately authorized revocation. Browser authorization is exercised with an isolated token exchange. |
| Synchronization | Manual bounded reports for date/unit with account timezone, provider currency, zero/missing separation and estimated earnings. Per-owner lock serializes refresh and sync. Rate-limit backoff and atomic upserts retain previously valid metrics on failure. No scheduled external reporting. [Provider contract](ADS_MANAGEMENT.md#phase-141-serving-and-reporting) |
| Scope and files | Added `AdSenseServing`, `AdSenseConsent` and the `Advertising/Reporting` services, `AdSenseConnection` model and additive 000120 migration. Updated ad delivery, admin/public controllers and views, nonce/header middleware, one local JavaScript loader, environment defaults, isolated QA and linked project documents. |
| Owner decisions and live dependencies at handover | Development authorization and tested recovery arrangements were pending. Approve regional consent, retention, disclosures and sponsor/sensitive-content eligibility. Separate authorization applies to actual Google account connection, live ads and tracking. Confirm publisher and site approval, the real CMP bootstrap, the CSP resource inventory, R2/CDN and production hosting under the applicable authorization. [Current dependency register](#u-consolidated-phase-0914-dependency-register) |
| Phase 15 | Technical SEO can proceed independently after separate authorization. Retain ads.txt, sponsored links, consent and provider gates as regression cases. |

### Phase 14.1 QA evidence

The following evidence records the initial Phase 14.1 implementation run.

**Automated regression.** The final isolated MySQL run passed 220 tests and 3,472 assertions in 58.33 seconds, with zero failures, errors or skips. The two advertising feature suites contributed 19 tests and 388 assertions. PHP and JavaScript syntax, targeted Pint, Blade compilation, Composer validation, platform requirements and dependency advisories checks passed.

**Browser and accessibility.** Chromium 159.0.8154.6 passed 9 workflows and 42 geometry checks at 320–1920 CSS pixels, with zero unexpected HTTP failures, JavaScript errors or external request attempts. The browser used keyboard focus and Enter to start reporting authorization, then completed a local simulated callback, account selection, synchronization, filtering and disconnect with fixture revocation. It verified a clear fixture data label, nonce policy, one loopback loader for two initialized units, resize deduplication, no loader after declining consent, and readable content after a delayed or blocked loader. Firefox and WebKit were unavailable in the local Playwright installation. Physical devices and assistive technologies were outside this run. Eleven screenshots and the machine evidence are private under `storage/app/phase14-1`. Cleanup confirmed zero fixture users, articles, campaigns, active placements, reporting connections, reporting rows, report runs and OAuth attempts.

**Performance.** The table reports local medians across 54 samples, three navigations for each homepage, category and article in six scenarios. The ads-off and declined cases loaded zero advertising scripts. The loopback loader deduplication check is separate from the HTTP request medians.

| Condition | LCP ms | TTFB ms | CLS | HTTP requests | Creative requests | MySQL queries |
|---|---:|---:|---:|---:|---:|---:|
| Master off | 120 | 60.8 | 0 | 6 | 0 | 18 |
| Direct consented | 116 | 65.1 | 0 | 12 | 4 | 21 |
| Consent declined | 92 | 51.0 | 0 | 6 | 0 | 17 |
| Mobile consented | 108 | 54.9 | 0 | 10 | 2 | 21 |
| Slow creatives | 460 | 57.6 | 0 | 12 | 4 | 21 |
| Inert AdSense loader | 108 | 58.8 | 0 | 11 | 2 | 21 |

The final loopback scenario made a median of one fixture script request. The Phase 14 median query counts of 18 with ads off and 21 for consented direct banners held in this run. Maximum CLS was 0 and median observed long-task time was 0 ms in every scenario. These are local laboratory measurements. Field INP and live provider or CDN performance remain unmeasured.

**Debugging.** The initial OAuth assertions exposed a missing test-session cookie. Carrying the response cookie through the simulated browser flow completed session-bound state verification. A separate Playwright startup failure occurred because the fixture resolved the callback route before route registration. Supplying the known loopback callback in the isolated router fixed bootstrap. Retests exercised both fixes.

### Owner configuration follow-up

The Advertising Controls proposal is read-only. Its isolated verification covers the proposed Google Privacy & Messaging consent contract with synthetic browser events and read-only reporting with an authorization link on the fixture origin. Actual Google message delivery, provider-side configuration, regional behavior and tracking are outside this authorization. [Consent and deployment boundaries](ADS_MANAGEMENT.md#consent-and-cache)

The full `news_app_test` regression passed 220 tests and 3,491 assertions in 54.87 seconds. Tests checked fixture-only consent script emission under the page nonce, denial on the configured live-host path, and the read-only OAuth scope and S256 challenge. PHP and JavaScript syntax, the edited Blade templates and targeted Pint passed. All seven effective advertising host and fixture switches in the normal local runtime resolved to false.

Chromium 159.0.8154.6 passed 10 workflows and 42 geometry checks at 320–1920 CSS pixels, with zero external request attempts, JavaScript errors or unexpected HTTP failures. Pending, invalid and denied CMP signals left the loader idle. A valid synthetic grant loaded one loopback script for two units. Withdrawal removed mounted fixtures and stopped initialization while the loader was in flight. The browser followed the local authorization link through reporting account selection, sync and disconnect. Cleanup confirmed zero fixture ads, controls, articles, users, active placements, reporting connections, rows, runs and OAuth attempts.

### Phase 14.1 acceptance reconciliation

The [115-item technical matrix](#phase-14-acceptance-matrix) and [65-item owner checklist](#phase-14-owner-checklist) below retain the original acceptance criteria and recorded audit counts. Their pre-change counts were 95 / 6 / 14 and 46 / 10 / 9 respectively. Verified provider rows cover the isolated contract. The live criteria still require separate authorization and owner decisions. Vignettes are disabled in the current proposal.

## Phase 14 advertising execution report

**PHASE 14 — PARTIALLY COMPLETE.** Direct sponsorship and the AdSense preparation workflows are isolated from live advertising. Live delivery, approved CMS disclosures, provider reporting, the certified CMP path and production hosting remain open. The work uses the two existing ad tables, managed media and the current administration and frontend templates.

The initial owner proposal selected Google AdSense with master OFF, five responsive placements and consent pending. A read-only local check confirmed the master and AdSense switches were OFF, the publisher was unset, and all four ad runtime flags were false. The provider requirements were reviewed against Google's documentation. The isolated advertising regression was rerun with 11 tests and 255 assertions passing. Browser evidence below is from the recorded Phase 14 run. [Current owner proposal](ADS_MANAGEMENT.md#owner-configuration-proposal)

| Report section | Result |
|---|---|
| A–B. Scope and providers | Registry contains direct sponsorship image banners and AdSense responsive display preparation. Google vignettes remain a provider-controlled possibility. No additional ad networks are approved. [Capability matrix](ADS_MANAGEMENT.md#approved-providers-and-formats) |
| C–E. Inventory, placement and schedule | Owner permission, filters, pagination, validated create/edit, optimistic versions, preview, archival and history. Five responsive placements, UTC storage from Asia/Dhaka entry, exact scope and time eligibility, plus deterministic placement precedence. [Inventory and controls](ADS_MANAGEMENT.md#inventory-and-controls) |
| F–I. Google, vignette, privacy and code | Structured trusted template with inert import and preview. First-party encrypted preference, cache isolation and focused CSP. A Google CMP, policy and serving integration remain open. [Provider and consent details](ADS_MANAGEMENT.md#consent-and-cache) |
| J–L. Seller, media and reporting | Gated canonical seller output and separate homepage verification. Rights and MIME validation, release checks and restrictive FK. Operational history shows disconnected provider reporting with unavailable metrics. [Seller verification](ADS_MANAGEMENT.md#seller-record-and-site-verification) · [Reporting](ADS_MANAGEMENT.md#reporting-and-production-acceptance) |
| N. Security | RBAC before record lookup, session authentication and active account check, CSRF, bounded writes, version conflicts, restricted format/import, escaped output, HTTPS destination validation and no application-side sponsor fetch. Public ads exclude held content, do not share consent HTML, and load no Google JavaScript. |
| Q. Defects corrected in verification | Ads authorization now precedes record lookup, preventing unauthorized existence disclosure. The structural seeder regression reflects the two new inactive sidebars. Explicit select labels fixed missing exact control names in Chromium. The browser harness isolates and resets its own rate-limit store between benchmark batches. Candidate lookup now combines bounded placement/device branches and preloads creatives once, after the first benchmark identified repeated queries. |
| R. Schema and ERD | Isolated MySQL 8.4.9, PHP 8.5.13 and Laravel 13.45.0. Scoped rollback and reapply recorded 23 → 22 → 23 migrations and 48 tables throughout. Creative FK is RESTRICT and the eligibility index is present. Read-only development inspection showed 22 migrations / 48 tables and all four ad runtime flags false. [ERD](ERD.md#phase-14-advertising) |
| S. Files | Updated advertising services, controllers, web/admin routes, existing Blade views, local assets, one additive migration, isolated feature/browser QA, README and all affected project docs. No new runtime packages. |
| T–U. Live results and dependencies | No live requests, impressions, clicks, revenue, Google approval, R2/CDN verification or cPanel deployment. Required owner decisions cover sponsor eligibility and disclosures, publisher and authorized seller, CMP/region/privacy, vignette scope, reporting authorization, budgets and activation. [Consolidated Phase 09–14 register](#u-consolidated-phase-0914-dependency-register) |
| V–W. Acceptance and handover | [Phase 14 acceptance inventory](#phase-14-acceptance-matrix) remains open. Phase 15 technical SEO can proceed independently after separate authorization using existing public content, canonical, robots metadata and NewsArticle boundaries. Keep the ads.txt, sponsored-link and consent regressions. Phase 15 was not started. |

### Phase 14 test and performance evidence

**O. Automated verification.** The fresh pre-change baseline passed 201 tests and 3,052 assertions. The final isolated advertising suite passed 11 tests and 255 assertions. The full regression passed 212 tests and 3,324 assertions in 55.16 seconds, with zero failures, errors or skips. It covers Phase 01–13 behavior and the new advertising cases. Composer strict validation, platform checks and security audit, targeted Pint, PHP and JavaScript syntax, and Blade compilation passed.

**P. Browser verification.** Chromium 159.0.8154.6 passed 8 workflow groups and 35 geometry checks spanning 320–1920 CSS pixels. The run had zero JavaScript errors, unexpected HTTP failures or external request attempts. The deliberate RBAC denial, missing-CSRF rejection and blocked-image scenario are expected checks. Ten screenshots and the detailed results are private under `storage/app/phase14`. Fixture cleanup verified zero campaign records, controls, test articles, test users and active placements in the isolated scope.

**M. Performance.** Each row summarizes nine fresh Chromium navigations, three per homepage, category and article. Counts and durations are medians. The script count refers to the local advertising script. The transfer column includes the HTML document and timed resources. An injected 350 ms delay applies to creative image responses only.

| Scenario | LCP ms | TTFB ms | CLS | HTTP requests | Creative requests | Ad scripts | MySQL queries | Transferred bytes |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| Master off | 112 | 54.5 | 0 | 6 | 0 | 0 | 18 | 422399 |
| Direct consented | 116 | 58.2 | 0 | 12 | 4 | 1 | 21 | 436639 |
| Consent declined | 88 | 47.0 | 0 | 6 | 0 | 0 | 17 | 422565 |
| Mobile consented | 116 | 61.8 | 0 | 10 | 2 | 1 | 21 | 434354 |
| Slow creative | 460 | 56.8 | 0 | 12 | 4 | 1 | 21 | 436639 |
| Inert Google fixture | 112 | 54.1 | 0 | 11 | 3 | 1 | 21 | 435313 |

The candidate optimization reduced the consented-direct median from 41 to 21 queries. All 54 final samples recorded CLS 0. The article mounted five desktop slots or three mobile slots, including one inline banner. Slow creatives increased the overall LCP sample, while the article median was 92 ms in that condition. The median observed long-task time was 0 ms in each scenario. Raw per-route timing and requests are in `browser-results.json`, alongside the earlier comparison JSON. These are local lab measurements. Live provider and CDN performance, field INP, physical devices and other desktop browsers remain unmeasured. [Web Vitals methodology](https://web.dev/articles/vitals)

### Phase 14 acceptance matrix

The 115 test IDs are grouped by common evidence or dependency. The reconciled matrix records **108 verified, 3 partial and 4 blocked**. Verification covers the implemented scope. Google live transport and production acceptance require their own evidence. See the [Phase 14.2 handover evidence](#phase-142-development-synchronization-and-handover).

| IDs | Status | Evidence or dependency |
|---|---|---|
| P14-T01–T18 | Verified | Owner/admin security, inventory and controls, version handling, archive, filters, pagination and audit |
| P14-T19–T31, T33–T34 | Verified | Structured AdSense data, valid identifiers, restricted canonical import, code safety, inert preview and readiness states |
| P14-T32 | Verified | Controlled AdSense loader and script deduplication exercised with the loopback fixture. |
| P14-T35–T62 | Verified | Public banner placement, content/scope gates, local schedule, duplicate initialization control and first-party preference/cache |
| P14-T63 | Blocked for live validation | The deny-by-default consent contract is implemented. Google Privacy & Messaging is proposed and isolated consent handling uses synthetic events. Approved regional policy and a live CMP deployment remain open. |
| P14-T64–T66 | Verified | No fabricated signals, interstitial rejected at campaign input and no custom popup rendering |
| P14-T67–T68 | Blocked, format disabled in current scope | The owner proposal disables Google-managed vignettes. Any later format and frequency validation requires separate approval and authorized access. |
| P14-T69 | Verified | Bilingual preference control, mobile and desktop layout and withdrawal |
| P14-T70 | Partial | Local editorial/commercial holds are implemented. Owner policy and provider acceptance remain open. |
| P14-T71–T84, T86–T88 | Verified | Rights, file/URL checks, media references, seller output, no-store, layout/responsive and local creative failure checks. Upload validation regressed through the existing Media Library tests. |
| P14-T85 | Verified | Controlled blocked/slow direct creatives and failed AdSense loader fixtures preserve readability. |
| P14-T89 | Verified | Protected read-only authorization with explicit account selection exercised in isolation. |
| P14-T90–T99 | Verified | Isolated single-use state, encrypted credentials, redaction, typed rows, missing/zero semantics, currency/timezone, bounded upserts and backoff. Estimated earnings are labeled and unavailable finalized earnings are excluded. |
| P14-T100–T107 | Verified | Scoped CSP, CSRF, RBAC, escaping, destination safety, redaction and real responsive browser runs |
| P14-T108 | Partial | Implemented inventory, controls, preview, filtering, archive, review and preference actions exercised. Complete accessibility/browser and provider-action coverage remains open. |
| P14-T109–T113 | Verified | Full isolated automated regression including frontend, CMS, media, social, AI, research, publication events and retention preview |
| P14-T114 | Blocked, external configuration and provider approval | Live authorization, Google account/site approval, live CMP and regional policy validation, R2 delivery and production host verification are outstanding. |
| P14-T115 | Partial | Phase 14 acceptance open |

### Phase 14 owner checklist

The reconciled checklist records **51 verified, 9 partial and 5 pending**. A checkmark covers the implemented scope with supporting local or isolated evidence. The separate 115-test acceptance matrix above retains its original test IDs.

The [historical run table](#historical-evidence) identifies earlier automated and browser results by phase. Phase 14.2 evidence is recorded in the [current handover](#phase-142-development-synchronization-and-handover).

- [x] **1. Phase 13.1 baseline verification.** Recorded pre-change baseline passed 201 tests and 3,052 assertions.
- [x] **2. Previous phase conditional acceptance.** The Phase 13.1 handover established independent readiness. The subsequent Phase 14 authorization allowed isolated work while outstanding live dependencies stayed open.
- [x] **3. Existing advertisement schema inspection.** Inspected the existing placements, configurations, permission and public rendering boundaries.
- [x] **4. Official advertising policy verification.** Reviewed Google's responsive display, placement, invalid traffic, consent and site approval documentation. See the [configuration proposal](ADS_MANAGEMENT.md#owner-configuration-proposal).
- [x] **5. Approved network registry.** Direct sponsorship and AdSense preparation are allowlisted. The current owner proposal selects AdSense.
- [ ] **6. Google AdSense integration.** *Partial.* The validated public serving contract, isolated loader and proposed CMP fixture are implemented. Live CMP, account and site verification remain open.
- [x] **7. Multi-network architecture.** The registry and eligibility pipeline distinguish direct and AdSense inventory in isolation.
- [x] **8. Secure ad-code import.** The canonical responsive template import rejects arbitrary markup, script and attributes.
- [x] **9. Trusted advertisement rendering.** Owned direct templates and the inert AdSense fixture are verified.
- [x] **10. Advertisement database and ERD.** Phase 14.2 matched 24 applied migrations, 52 tables and 76 foreign keys in development and isolated QA after verified backup and recovery. The creative and report-history foreign keys are restrictive. [Physical schema and ERD](DATABASE.md#phase-142-verified-development-schema)
- [x] **11. Centralized admin advertisement management.** Inventory, filters, edits, preview, archive and history were exercised.
- [x] **12. Global advertisement ON/OFF.** Switch precedence was tested. The Phase 14.2 runtime check confirmed local master OFF.
- [x] **13. Network-level ON/OFF.** Provider switch exclusions were tested in the isolated renderer.
- [x] **14. Placement-level ON/OFF.** Per-placement eligibility and disabled rendering were tested with fixtures.
- [x] **15. Individual advertisement ON/OFF.** Campaign activation, disablement and archival were tested.
- [x] **16. Top banner.** Verified in isolated browser rendering below site navigation.
- [x] **17. Left sidebar banner.** Verified in the wide layout and omitted in narrow layouts.
- [x] **18. Right sidebar banner.** Verified in the wide layout and omitted in narrow layouts.
- [x] **19. Bottom banner.** Verified in isolated browser rendering above the footer.
- [x] **20. Inline advertisement.** Verified between eligible article paragraphs with fixtures.
- [ ] **21. Policy-compliant interstitial readiness.** *Partial against the original checklist.* The proposal disables Google vignettes and the application rejects custom popup inventory.
- [ ] **22. Supported frequency controls.** *Pending against the original checklist.* Vignettes remain disabled. Frequency verification requires separate format approval.
- [x] **23. Direct sponsorship banners.** Synthetic Media Library creatives, sponsor disclosures and sponsored links were verified.
- [ ] **24. Media and R2 integration.** *Partial.* Managed media selection and reference safety are verified. Live R2/CDN delivery and access verification remain pending.
- [x] **25. Advertisement scheduling.** Asia/Dhaka input, UTC storage and exact start and end boundaries were tested.
- [x] **26. Page and category eligibility.** Public routes, category targeting and listing sufficiency were tested.
- [x] **27. Language eligibility.** English/Bengali targeting and default behavior were tested.
- [x] **28. Responsive device visibility.** Desktop, tablet and mobile behavior and narrow rail exclusion were tested.
- [x] **29. Placement conflict prevention.** Priority and deterministic tie-breaking were tested.
- [x] **30. Consent management.** First-party allow, decline, expiry and withdrawal were verified for the implemented sponsorship flow.
- [ ] **31. Google-certified CMP integration where required.** *Pending live validation.* The proposal names Google Privacy & Messaging. Synthetic events exercise the isolated consent path. Consent policy, regional rules and deployment of actual Google signals remain open.
- [ ] **32. Privacy and legal page integration.** *Partial.* Public preferences and the privacy-page link exist. Approved disclosures, consent retention and regional behavior remain pending.
- [x] **33. Consent cache isolation.** Eligible pages use private, no-store. Isolated consent-state and request exclusion checks passed.
- [ ] **34. Content monetization eligibility.** *Partial.* Exact-copy approval, holds and insufficient-content exclusions are verified. Owner commercial policy and provider acceptance remain open.
- [ ] **35. Invalid traffic prevention.** *Partial.* Controlled tests attempted zero external requests and checked duplicate initialization and safe placement. Live provider traffic controls remain unverified.
- [x] **36. Advertisement labeling.** Sponsor labeling and paid-link markup were verified for direct fixtures. Live Google placement review is tracked under AdSense integration.
- [x] **37. Ads.txt authorized seller management.** Canonical Google DIRECT output, publisher confirmation and independent gates were tested with an isolated publisher fixture.
- [x] **38. Controlled provider script loading.** The trusted Google source, nonce boundary and once-per-page loader were verified through the local fixture. Live resource compatibility remains part of authorized verification.
- [x] **39. Performance optimization.** The combined candidate lookup reduced the consented-direct median from 41 to 21 database queries.
- [ ] **40. Core Web Vitals benchmarking.** *Partial.* Local LCP and CLS were measured. Field INP and production Core Web Vitals remain unmeasured.
- [ ] **41. Cloudflare cache compatibility.** *Pending.* Origin cache behavior was verified in isolation. Authorized Cloudflare cache bypass and CDN behavior require host testing.
- [x] **42. Ad-blocker resilience.** A blocked synthetic creative lost its click target while article content remained readable.
- [x] **43. CSP security.** Same-origin script policy was verified for the advertising admin and preference routes. Production provider CSP is tracked under script loading.
- [x] **44. XSS and injection protection.** Escaping, rejected unsafe imports and HTTPS destination validation were tested.
- [x] **45. Reporting API authorization.** The read-only OAuth flow and explicit account selection were verified in isolation. A live grant requires separate authorization.
- [x] **46. Encrypted reporting credentials.** Encrypted storage, refresh, disconnection and fixture revocation were exercised.
- [x] **47. Accurate advertisement reporting.** Validated provider fixtures preserve dates, account, timezone, currency, missing values, zero and estimated earnings.
- [x] **48. Report synchronization.** Bounded manual upserts, concurrency guard, rate-limit deferral and historical preservation were verified with provider fixtures.
- [x] **49. Authentication and RBAC.** Owner access, editor denial and CSRF rejection were verified.
- [x] **50. Audit history.** Inventory, control, archive and review actions were recorded and displayed.
- [x] **51. Shared media protection.** Restricted creative foreign key and usage checks protect active and archived references.
- [x] **52. Previous AI and social integration compatibility.** The automated regression covered AI, research and social distribution alongside publication and retention safeguards.
- [ ] **53. All buttons and functions audit.** *Partial.* Core inventory, controls, preview, filtering, archive, review and preference actions passed. Full accessibility, browser and provider-action coverage remains open.
- [ ] **54. Responsive and accessibility checks.** *Partial.* Phase 14.2 Chromium passed 42 geometry checks across 320–1920 CSS pixels. Explicit labels and keyboard activation were exercised. Firefox, WebKit, physical devices and assistive technology still require coverage.
- [x] **55. Automated tests.** The Phase 14.2 rerun passed 220 tests and 3,491 assertions. The [historical run table](#historical-evidence) records the initial and follow-up runs separately.
- [x] **56. Isolated end-to-end testing.** Phase 14.2 Chromium used isolated MySQL, synthetic creatives and consent events, and a local Laravel server for reporting authorization, account selection, sync and disconnect.
- [x] **57. Real browser testing.** Phase 14.2 Chromium passed 10 workflows and 42 geometry checks with zero unexpected HTTP failures, JavaScript errors or external requests.
- [x] **58. Performance benchmarking.** Recorded 54 local navigations across six scenarios, including mobile, consent denial, slow creative and inert Google fixtures.
- [ ] **59. Authorized live verification.** *Pending.* Publisher and site approvals, consent, host verification and explicit live authorization remain open.
- [x] **60. Systematic debugging and bug fixing.** Corrected record authorization order, seeding assertions, responsive form labels, QA rate-limit isolation and candidate query overhead.
- [x] **61. Full previous phase regression.** The Phase 14.2 isolated rerun passed 220 tests and 3,491 assertions across the implemented phase scope.
- [x] **62. cPanel compatibility planning.** The [cPanel preflight](DEPLOYMENT.md#phase-14-advertising-preflight) documents runtime, backup, migration, cache and activation requirements.
- [x] **63. Documentation synchronization.** Advertising guide, execution report, roadmap, change record and affected technical documentation are synchronized.
- [x] **64. Consolidated dependency register.** The [Phase 09–14 register](#u-consolidated-phase-0914-dependency-register) records outstanding approvals and verification.
- [ ] **65. Final acceptance gate.** *Pending.* Phase 14 remains partially complete while live serving, privacy, reporting and production acceptance are open.

## Phase 13.1 final scope audit and Phase 14 handover

**Phase 13 remains partially complete.** The later [Phase 14 advertising report](#phase-14-advertising-execution-report) records the independent work authorized after this handover.

- [Current 54-item checklist](#owners-54-item-phase-13-checklist-2026-12-05) records **42 verified, 6 partial, 5 pending, and 1 not applicable**.
- [Provider capability matrix](SOCIAL_AUTOMATION.md#provider-capabilities-and-authorization) defines the tested operation, remaining implementation or policy gap, and live acceptance path for each adapter.
- [Consolidated dependency register](#u-consolidated-phase-0914-dependency-register) tracks independent software, provider access, owner decisions and production verification.
- [Phase 14 prerequisite assessment](#w-phase-14-readiness) records the read-only ads inspection and its limits.

| Evidence | Final handover finding |
|---|---|
| Newly executed read-only checks | Runtime commit 9d8b298 matched GitHub main before documentation changes. Development reported Laravel 13.45.0, PHP 8.5.13, MySQL 8.4.9, 22 migrations and 48 tables. The registry returned seven adapters. The social master, live transport, X media, automation, destructive retention and R2 verification were OFF, with zero linked social destinations. |
| Recorded test evidence | Archived Phase 13.1 baseline 187 tests and 2,921 assertions. Final JUnit 201 tests and 3,052 assertions, with zero failures, errors or skips. The new corrective suite contributed 14 tests and 131 assertions. |
| Recorded browser, scheduler and concurrency evidence | 12 Chromium workflows, 65 responsive checks, zero console errors and zero unexpected failed page responses. Real isolated scheduler recovery queued three deliveries. Worker artifacts show one LinkedIn receipt and one staged Threads receipt. Two workers raced one delivery and made a total of one Telegram fixture request. |
| Security source review and recorded checks | Session-bound OAuth state, X S256 PKCE, encrypted grants, permission checks, fixed HTTPS provider targets, redirect blocking, request bounds, editorial eligibility, ID-only jobs and durable duplicate guards are in the runtime. Fixtures cover replay, masking, admin access, CSRF/RBAC, rate-limit and unknown-outcome handling. Production host, egress and provider behavior remain unverified. |

This handover changed documentation. No automated or browser tests ran during the audit. The development database inspection used a read-only transaction. Production was outside the inspection.

## Phase 13.1 social integration (2026-12-05)

**PHASE 13.1 — PARTIALLY COMPLETE**

**PHASE 13 — PARTIALLY COMPLETE**

Phase 13.1 delivered four new priority provider adapters and expanded Facebook and X in the existing distribution path. The owner authorized implementation and isolated QA. Development has the social master, live transport and X-media switch off and zero linked destinations. Actual provider approvals, grants, publishing and CDN fetches require separate authorization and verification.

### Baseline and final evidence

| Check | Observed result |
|---|---|
| Fresh pre-change baseline | 187 passed, 2,921 assertions, zero failures. Development had 21 migrations and 48 tables before the corrective migration. |
| New automated coverage | 14 tests and 131 assertions passed. |
| Full regression | 201 tests and 3,052 assertions passed in 58.98 seconds. Zero failures, errors or skips. |
| Real Chromium | Chromium 159.0.8154.6 at http://127.0.0.1:8013. Twelve workflow groups and 65 responsive checks across five pages at thirteen widths from 320 to 1920 px. Zero console errors and zero unexpected failing page responses. |
| Scheduler and worker | Actual isolated schedule:run recovered one publication event and queued three existing-provider deliveries. Database workers produced the fixture receipts. The priority handoff produced one LinkedIn receipt in one attempt and one Threads receipt in two attempts. The second Threads worker pass advanced the isolated clock to exercise scheduling of the persisted preparation. No failed social jobs. |
| Race and replay | Concurrent workers made a total of one Telegram request. Event replay produced zero duplicate deliveries. A 429 retry reused the original Threads container. A missing Facebook post ID and an interrupted send stayed unknown. |
| MySQL and ERD | MySQL 8.4.9, 22 migrations, 48 tables. Isolated rollback 22 → 21 removed only the preparation column. Reapply restored 22. Information schema confirmed unique identities, due and stale-recovery indexes, and restricted publication and retention references. Development applied the additive migration and reached 22/48. |
| Tooling | Laravel 13.45.0 and PHP 8.5.13. Pint, Node syntax, Blade compilation and Composer strict validation/platform checks passed. Composer lock audit returned zero advisories. 128 total routes and 11 social routes. |
| Cleanup | The isolated browser server stopped and temporary users, accounts, deliveries and OAuth attempts were verified at zero. Private screenshots and test artifacts are under storage/app/phase13-1. |

### Capability and acceptance matrix

| Provider or gate | Implemented and tested scope | Remaining limitation |
|---|---|---|
| Facebook Pages | Up to five cursor pages of 25 records. A later eligible Page explicitly selected through OAuth confirmation. Duplicate Pages and cursor loops excluded. One public photo with caption, credit and confirmed Page-qualified post ID. | Reviewed app, Page grant, live CDN fetch and final live receipt pending. Multi-attachment/album workflows remain outside the implementation. |
| X | One managed JPEG or PNG uploaded with separate media permission. Validated size, checksum and decoded MIME. Persisted media ID and expiry, with a distinct final post receipt. Existing text and refresh/revocation contracts passed regression. | Actual media scope, account and billing approval pending. Attachment-aware reconciliation remains an implementation gap. Known-post verification covers text/link. |
| Telegram | Existing channel identity, sendMessage and sendPhoto passed regression. | Actual authorized channel and live photo fetch pending. |
| Instagram | Consent, professional identity, verified publishing permission, encrypted grant and one JPEG with persisted container state and final post ID. Supports eligible long-lived token refresh. | App access, CDN fetch and live rights/permissions pending. Video, carousel and multi-asset publishing remain implementation gaps. |
| LinkedIn | Consent, scoped token introspection, matched member identity and article posting. A 201 with validated x-restli-id confirms the fixture publication. | Organization authority, image upload and programmatic refresh remain outside the implemented member contract. Actual app entitlement and member permission pending. |
| Threads | Consent, scoped same-app token debug, identity matching, refresh, text or one approved JPEG and final thread ID. Preparation persists and publishes separately. | App review, approved account and live media access pending. Other media types remain independent implementation gaps. |
| Pinterest | Consent, business profile, owned public board selection, encrypted refresh rotation and board-matched image Pin receipt. | Actual app grant, account and live asset pending. Video/multi-asset publishing and generated-image disclosure under the approved policy remain gaps. |
| Other platforms | Policy evaluation for Bluesky, Mastodon, Discord, Reddit, YouTube, TikTok and WhatsApp. | Additional adapters remain pending. YouTube’s Community Posts API is a partner pilot. TikTok’s owner-only unattended flow conflicts with Direct Post policy. Other operations require an approved scope and platform-specific verification. |
| Existing safeguards | Exact editorial revision and eligibility checks at each stage, ID-only jobs, account version/watermark, unique delivery and attempt keys, restricted relations and safe unknown states. | Actual shared-host scheduler, lock and worker persistence remain production verification tasks. |
| UI and public site | Existing card/list design, connection controls, permission checking and refresh, disabled-by-default linking, media requirement, payload preview, history, reconciliation and footer profile regression covered in the browser. | The fixture runs establish the reported workflows and geometry. Live operation and unexercised provider paths remain outside that evidence. |

See the [official capability and policy matrix](SOCIAL_AUTOMATION.md#provider-capabilities-and-authorization) for the provider-specific sources and blocked classifications.

### Defects and security verification

- The initial pagination fixture tried to read an optional GET cursor using body-style request access. Explicit parsing of the fixture request URL fixed the failing test. The verified path follows the cursor on the fixed Graph host, selects the later Page and rejects duplicates, excessive pages and provider-supplied next URLs.
- The earlier Facebook target_ids comparison accepted strings only. The comparison now normalizes integer IDs without broadening the authorized target set.
- Preparation results never mark a delivery as published. A prepared Instagram delivery stopped after destination disconnection, and a staging loop reached its processing limit without recreating the container. X rejected changed managed bytes without upload.
- OAuth state remains single-use and bound to the actor, session and provider. New provider hosts are fixed, redirects are disabled, and credentials use the matching OAuth host. Browser replay, masking, CSRF and RBAC checks passed. Live server egress, platform audits and cPanel worker verification remain outside the isolated environment.

### Remaining dependencies and Phase 14

The [Phase 09–14 register](#u-consolidated-phase-0914-dependency-register) remains authoritative. Open work includes live R2/CDN, live AI and publisher access, D09 and external-post lifecycle, actual platform approvals and credentials, separately authorized real delivery and shared-host production verification. Optional provider coverage and additional formats require software work as well as any applicable approvals. The owner configuration proposal remains OFF. There were no live provider requests or published external posts.

This audit identified the independent ad-placement and rendering boundaries before authorization. See [Phase 14](#phase-14-advertising-execution-report) for subsequent implementation and pending dependencies.

### File inventory

| Change | Path |
|---|---|
| Modified | .env.example |
| Modified | app/Enums/SocialAttemptResult.php |
| Modified | app/Http/Controllers/Admin/SocialController.php |
| Modified | app/Models/SocialDelivery.php |
| Modified | app/Services/Social/FacebookPages.php |
| Modified | app/Services/Social/SocialAccounts.php |
| Modified | app/Services/Social/SocialDistribution.php |
| Modified | app/Services/Social/SocialPayload.php |
| Modified | app/Services/Social/SocialRegistry.php |
| Modified | app/Services/Social/SocialTransport.php |
| Modified | app/Services/Social/TelegramChannels.php |
| Modified | app/Services/Social/XPosts.php |
| Modified | config/social.php |
| Modified | docs/API.md |
| Modified | docs/ARCHITECTURE.md |
| Modified | docs/BACKEND.md |
| Modified | docs/CHANGELOG.md |
| Modified | docs/DATABASE.md |
| Modified | docs/DEPLOYMENT.md |
| Modified | docs/ERD.md |
| Modified | docs/FRONTEND.md |
| Modified | docs/PERFORMANCE.md |
| Modified | docs/SECURITY.md |
| Modified | docs/SOCIAL_AUTOMATION.md |
| Modified | docs/TASKS.md |
| Modified | docs/TESTING.md |
| Modified | docs/UI_UX.md |
| Modified | resources/views/admin/social/delivery.blade.php |
| Modified | resources/views/admin/social/index.blade.php |
| Modified | routes/admin.php |
| Modified | tests/Browser/social-fixtures.php |
| Modified | tests/Browser/social.cjs |
| Modified | tests/Support/SocialFixtures.php |
| Modified | tests/bootstrap.php |
| Created | app/Services/Social/InstagramPosts.php |
| Created | app/Services/Social/LinkedInPosts.php |
| Created | app/Services/Social/MetaContainerPosts.php |
| Created | app/Services/Social/PinterestPins.php |
| Created | app/Services/Social/RefreshableSocialProvider.php |
| Created | app/Services/Social/SocialCaption.php |
| Created | app/Services/Social/StagedSocialProvider.php |
| Created | app/Services/Social/ThreadsPosts.php |
| Created | database/migrations/2026_12_05_000118_add_social_delivery_preparation.php |
| Created | tests/Feature/ExtendedSocialDistributionTest.php |
| Created | tests/Support/Phase131SocialFixtures.php |

## Phase 13 social distribution (2026-12-05)

**PHASE 13 — PARTIALLY COMPLETE**

The [owner configuration proposal](SOCIAL_AUTOMATION.md#owner-configuration-proposal-2026-12-05) records activation OFF with Facebook Pages and Telegram channels as proposed destinations. Live account, delivery and production acceptance remain pending.

See the [54-item checklist audit](#owners-54-item-phase-13-checklist-2026-12-05) for the verified scope and open items.

### A. Phase summary

Workspace E:\news new. Laravel 13.45.0, PHP 8.5.13 and MySQL 8.4.9. Fresh baseline was 171 tests and 2,761 assertions. Phase 12 remains 44/52 passed within its isolated scope. The Phase 13 implementation covers the first-publication consumer, Facebook Pages, X, Telegram and the existing public footer. The complete platform backlog, live delivery and production acceptance remain open. All live transport, R2, live AI, source retrieval, production automation and D09 operations were outside this isolated execution.

### B–C. Capability and account authorization

| Destination | Working provider operation | Account authorization and verification | Result and limitation |
|---|---|---|---|
| Facebook Pages | Page feed text/link, returned Page post ID | Owner consent code, explicit authorized Page selection, verified app/Page token, content creation task, page scopes and applicable target grants | Fixture passed. Live app review, Page consent and delivery remain pending. No Facebook media upload or inferred post URL. |
| X | Text/link, credential rotation/revocation, known-post lookup | Confidential OAuth code with PKCE S256, authenticated account ID, read/write/users/offline scopes | Fixture passed. Live account, write/billing entitlement and delivery remain pending. No media upload or open-ended timeline search. |
| Telegram channels | Text/link and eligible public photo, returned chat/message ID | Explicit bot token and channel, verified bot identity, channel type and posting admin privilege | Fixture passed for both forms. Live channel consent and photo fetch remain pending. No token refresh or platform revocation. |

The [provider matrix and official sources](SOCIAL_AUTOMATION.md#provider-capabilities-and-authorization) describe the implemented adapters and candidate gaps. The current Meta flow inspects the first 25 Page records. Larger Page portfolios may require additional selection support.

### D–E. OAuth and credential lifecycle

| Control | Tested result |
|---|---|
| State and callback binding | State hash bound to actor, session, provider and redirect. Expired, denied, wrong-provider, replay and changed-session callbacks fail before code exchange. Meta and X browser fixtures completed callback and confirmation through the real routes. |
| PKCE and confirmation | X sends an S256 challenge. A consumed state can stage only authorized destinations, and explicit confirmation consumes the selection. The account starts with posting disabled. |
| Secret storage | Server-side APP_KEY encryption protects grants and staged OAuth data. Test inspected ciphertext, hidden model field and no credential in the account screen. OAuth state rows expire after 10 minutes. |
| Permission loss and expiry | Eligibility requires a current active actor and valid permission state. Definite re-verification loss disables the destination. Expired non-refreshable grants block sending. |
| Refresh and revoke | X rotates the encrypted credential set behind a lease. Concurrent refresh is rejected. Local disconnect clears the stored grant. X attempts remote revocation and records confirmed or unconfirmed status. |

### F–H. Publication event, delivery and duplicates

| Requirement | Evidence |
|---|---|
| Atomic first-publication event | Existing CMS transaction writes the exact approved revision event. Successful commit queues fan-out by ID. Isolated queue recovery processed an event whose initial enqueue was deliberately interrupted. |
| Editorial and site independence | Browser showed the published article before scheduler recovery. Draft, revoked authorization, withdrawal, changed revision and expired credential tests prevented sends. No correction creates another first-publication event. |
| Payload | An allowlisted news category and active locale, approved copy, fixed HTTPS origin and locale-qualified article route. The worker re-derives and checks the payload hash before dispatch. Long fields are omitted whole. |
| Delivery | Three real database-worker fixture sends produced one confirmed receipt each. Receipt types were a Facebook Page post ID, a public Telegram message ID/URL and an X post ID/URL. These were synthetic receipts. |
| Unique identity | Database keys protect event, delivery and attempt identity. Replaying the event created zero deliveries. Two PHP processes raced one Telegram row and produced exactly one send, with one confirmed outcome. |
| Lifecycle | Account/master event watermarks prevent historical fan-out. Reconnect and scope changes require newly eligible events. Unknown delivery has no replay action. |

### I–J. Scheduler, queue and failure handling

The actual scheduled invocation ran on local MySQL with the child command bootstrapped into the isolated fixture transport. Laravel schedule:run recovered one pending event and queued three deliveries; three queue:work --once invocations completed those rows. The later article queued its fan-out automatically after commit. The database queue payload is an ID, the delivery timeout is 75 seconds, visibility timeout 120 seconds and Laravel worker tries one. A shared scheduler cache handles singleton and overlapping runs. Application controls cover retry-after, three-attempt cap, UTC day caps, a local posting window and per-account single-flight.

A confirmed 429 enters retry wait. A permanent permission failure blocks the grant. An ambiguous 5xx, invalid success receipt or interrupted send becomes unknown. An isolated interruption produced an attempt record and stayed unknown after operator investigation. X lookup required the existing expected account, text, expanded link and time; a wrong author was rejected. cPanel worker persistence and hard timeout enforcement were outside the Windows fixture environment.

### K–M. Media, public frontend and retention

The Telegram sendPhoto test used a rights-cleared public manifest and a synthetic HTTPS CDN URL. Invalid/absent manifests and private media were excluded. No external R2/CDN request or remote provider fetch was exercised. Facebook and X use links in this implementation.

The browser verified existing Website Settings can save an eligible profile link and the public footer renders it. The public article kept its canonical link and article Open Graph metadata. The existing reference design has no implemented public article-share control in this scope. No additional sharing widget was inserted. Public profile configuration provides no publishing authority.

D09 remains pending. Expiry, withdrawal and revision checks prevent queued distribution of ineligible content. Existing confirmed external posts are not automatically changed or removed. Publication and delivery histories retain their restrictive relationships.

### N. Security

The real browser proved CSRF rejection and an authenticated editor without social.manage was denied on read and mutation. Existing administrator authentication, active-account checks and no-store middleware serve all social admin routes. Production transport is allowlisted, fixed-host, TLS-verified, public-DNS checked, cURL pinned and nonredirecting. Platform requests have time and response size ceilings. The fixture transport rejects stray requests. Only sanitized statuses and confirmed identifiers enter delivery records. Queue payloads carry IDs. No inbound webhook is required for the implemented operations. No live provider or hosting security certification is implied.

### O–P. Automated and browser evidence

| Check | Observed result |
|---|---|
| Fresh pre-change regression | 171 tests passed, 2,761 assertions |
| Phase 13 automated and full regression | 187 tests passed, 2,921 assertions, zero failures, errors or skips. Social tests contributed 16 passes and 143 assertions. Full runtime 48.42 seconds. |
| Chromium real browser | 159.0.8154.6 on http://127.0.0.1:8013. Ten workflow groups and 65 geometry checks across five pages at 13 widths from 320 to 1920 px. One main heading and no horizontal overflow. Zero console errors and zero failing page responses. Intentional CSRF 419 and RBAC 403 were verified separately through the browser session. |
| Responsive evidence | Private screenshots destinations-375.png, destinations-1440.png, deliveries-375.png and deliveries-1440.png under storage/app/phase13. No credential fixture or screenshot is committed. |
| Scheduler/worker/race | Isolated scheduler 1 event and 3 queued deliveries. Three initial successful workers, zero remaining rows in the queue after the scenario and zero failed social jobs. The simultaneous workers made 1 and 0 requests for the same delivery. |
| Cleanup | Temporary fixture actors, destinations, deliveries and OAuth attempts verified at zero. Private login and state files removed. Loopback QA server stopped. |
| Tooling | Composer validate --strict, check-platform-reqs and audit --locked exited 0. No advisory was returned for the audited lock. Node syntax passed. 128 routes including 11 social routes and the scheduled social tick were verified. Pint passed for application PHP and new tests. The existing PublicFrontendTest.php has baseline concat-spacing deviations and passed PHP lint and regression. Blade cache compile/clear exited 0. |

Run php artisan test for automated regression. For browser QA, require a clean isolated news_app_test database, run php tests/Browser/social-fixtures.php setup, serve php -S 127.0.0.1:8013 -t public tests/Browser/social-server.php, run node tests/Browser/social.cjs with existing Playwright, stop that server, then run php tests/Browser/social-fixtures.php cleanup. The fixture command is not a production provider mode.

### Q. Live integration

Facebook, X and Telegram actual connection, permissions and posting remain unverified. Owner authorization covered development and isolated fixtures. No actual social accounts, developer apps, paid features, remote posts or external R2 operations were initiated. Any actual account consent and separate minimal live delivery must be approved before production.

### R. Defects found and corrected

| Finding | Root cause | Correction and retest |
|---|---|---|
| Callback/retry/RBAC fixture assertions initially failed | Missing test session-cookie continuity, HTTP fixture override order and a test identity without a matching pinned session | Explicit session handling and a fresh isolated HTTP factory. Browser used a separate real authenticated editor with a temporary editorial-only grant. Callback replay, rate limit and RBAC passed. |
| First responsive run stopped at footer form | Public navigation has two distinct Group controls and the test selector matched both | Bound the test selector to the navigation edit form. The profile rendered in the footer and all 65 geometry checks passed. |
| Two prior footer tests used non-provider fixture links | Arbitrary HTTPS links had been accepted by the social navigation group | Use supported profile URLs and verify rejection of unapproved and legacy webhook URLs. Both tests passed in full regression. Existing unsupported social entries are hidden until corrected. |
| Verified destination could retain authority after a definite reverification rejection | Failure returned before closing the stored authorization | Invalidate the same authorization version and block pending work. Verified with Telegram permission-loss fixture. |
| A long headline or summary could be sliced mid-statement | Length limit was applied by truncating copy | Whole-field omission within provider bounds. The trusted article link remains in the payload. |

### S. Database and ERD

The existing event, destination, delivery and attempt tables and restrictive relationships were inspected. Additive migration 000117 creates OAuth attempt state and adds delivery recovery and account authority fields. In isolated MySQL, rollback removed the new table and columns (21 to 20 migrations) and reapply restored them (21 migrations, 48 tables). Information schema confirmed the unique keys, due/recovery indexes and RESTRICT, SET NULL and CASCADE rules. Development independently reported 21 applied migrations and 48 tables. Its social, AI, research, automation and D09 gates were off. See the [updated ERD](ERD.md#phase-13-social-distribution-2026-12-05).

### T. File modification report

| Change | Paths |
|---|---|
| Modified | .env.example |
| Modified | README.md |
| Modified | app/Enums/SocialAttemptResult.php |
| Modified | app/Models/SocialAccount.php |
| Modified | app/Models/SocialDelivery.php |
| Modified | app/Services/AdminWebsiteSettingsService.php |
| Modified | app/Services/ArticleCmsService.php |
| Modified | app/Support/PublicSitePresenter.php |
| Modified | bootstrap/app.php |
| Modified | config/queue.php |
| Modified | docs/AI_ENGINE.md |
| Modified | docs/API.md |
| Modified | docs/ARCHITECTURE.md |
| Modified | docs/BACKEND.md |
| Modified | docs/CHANGELOG.md |
| Modified | docs/DATABASE.md |
| Modified | docs/DEPLOYMENT.md |
| Modified | docs/EDITORIAL_POLICY.md |
| Modified | docs/ERD.md |
| Modified | docs/FRONTEND.md |
| Modified | docs/PERFORMANCE.md |
| Modified | docs/SECURITY.md |
| Modified | docs/SEO.md |
| Modified | docs/SOCIAL_AUTOMATION.md |
| Modified | docs/TASKS.md |
| Modified | docs/TECH_STACK.md |
| Modified | docs/TESTING.md |
| Modified | docs/UI_UX.md |
| Modified | resources/views/admin/settings/navigation.blade.php |
| Modified | resources/views/layouts/admin.blade.php |
| Modified | routes/admin.php |
| Modified | routes/console.php |
| Modified | tests/Feature/AdminDashboardTest.php |
| Modified | tests/Feature/PublicFrontendTest.php |
| Modified | tests/bootstrap.php |
| Created | app/Console/Commands/SocialTickCommand.php |
| Created | app/Http/Controllers/Admin/SocialController.php |
| Created | app/Jobs/DeliverSocialPost.php |
| Created | app/Jobs/FanOutSocialPublication.php |
| Created | app/Services/Social/FacebookPages.php |
| Created | app/Services/Social/OAuthProvider.php |
| Created | app/Services/Social/SocialAccounts.php |
| Created | app/Services/Social/SocialConfiguration.php |
| Created | app/Services/Social/SocialDistribution.php |
| Created | app/Services/Social/SocialFailure.php |
| Created | app/Services/Social/SocialOAuth.php |
| Created | app/Services/Social/SocialPayload.php |
| Created | app/Services/Social/SocialProvider.php |
| Created | app/Services/Social/SocialRegistry.php |
| Created | app/Services/Social/SocialTransport.php |
| Created | app/Services/Social/TelegramChannels.php |
| Created | app/Services/Social/XPosts.php |
| Created | app/Support/PublicSocialProfile.php |
| Created | config/social.php |
| Created | database/migrations/2026_12_05_000117_activate_social_distribution_schema.php |
| Created | resources/views/admin/social/deliveries.blade.php |
| Created | resources/views/admin/social/delivery.blade.php |
| Created | resources/views/admin/social/index.blade.php |
| Created | resources/views/admin/social/nav.blade.php |
| Created | resources/views/admin/social/settings.blade.php |
| Created | tests/Browser/social-fixtures.php |
| Created | tests/Browser/social-server.php |
| Created | tests/Browser/social.cjs |
| Created | tests/Feature/SocialDistributionTest.php |
| Created | tests/Support/SocialFixtures.php |

<a id="u-consolidated-phase-0913-dependency-register"></a>

<a id="u-consolidated-phase-0914-dependency-register"></a>

<a id="u-consolidated-phase-0917-dependency-register"></a>

<a id="u-consolidated-phase-0918-dependency-register"></a>

<a id="u-consolidated-phase-09181-dependency-register"></a>

<a id="u-consolidated-phase-0919-dependency-register"></a>

<a id="u-consolidated-phase-0920-dependency-register"></a>
<a id="u-consolidated-phase-09211-dependency-register"></a>
<a id="u-consolidated-phase-0922-dependency-register"></a>
<a id="u-consolidated-phase-09221-dependency-register"></a>

### U. Consolidated Phase 09–22.2 dependency register

The [Phase 22.2 traceability matrix](#requirements-and-implementation-traceability), [Phase 22.1 host status](#phase-221-host-preflight-and-staging-acceptance) and [Phase 21.1 blocker matrix](#release-blocker-matrix) identify when each dependency blocks staging, public launch or feature activation. Earlier phase registers are historical snapshots.

| Requirement | Current classification | Required action | Phase |
|---|---|---|---|
| R2 private/public buckets and CDN lifecycle | External configuration and live verification pending | Approve credentials, access, HTTPS CDN and actual lifecycle tests | 09 |
| AI credentials, capabilities, live billing and fallback | External configuration and cost/privacy authorization pending | Select approved model pair, verify encrypted credentials, budgets and capabilities, separately approve paid retry/fallback | 10–12 |
| Authentic news feeds, search and live fact-checking | Publisher, live retrieval and independent corroboration pending | Approve verified publisher identities, terms, feeds/search access, and bounded independent live corroboration | 11–12 |
| Semantic fact-checking | Editorial workflow and isolated service contracts are verified. Broader semantic fact-checking acceptance remains partial. | Agree acceptance scope and independently adjudicated examples. Verify against authorized sources while retaining human editorial approval. | 11–12/22.1 |
| Long-tail duplicate detection | Independent scope is partial | Review measured limitations in the Phase 12.2 evaluation and collect more adjudicated cases | 12.2 |
| AI image generation, rights and ingest | Implementation/live provider and storage dependencies remain | Select approved model, cost, rights and verified media operation | 10–12 |
| Automated production publication | Host and activation authorization pending | Verify operational gates before separate production start | 12 |
| D09 permanent retention and 410 | Owner decision, recovery evidence and executor pending | Explicitly approve exact policy, protect linked records and verify backup/restore and production behavior | 12 |
| Additional social adapters | Software backlog and eligible-scope decision. TikTok owner-only unattended Direct Post is restricted by policy. YouTube Community API writes remain partner-pilot gated. | Approve supported operations and access per candidate before building. The seven implemented adapters retain their documented limits. | 13–13.1 |
| Additional media formats and LinkedIn organization posting | Software backlog. Organization posting separately requires LinkedIn entitlement, scope and an eligible Page role. | Define approved formats and organization destinations, then implement and verify the matching contracts. | 13–13.1 |
| X attachment-aware reconciliation | Software backlog. Known-ID verification currently covers approved text/link only. | Verify attachment identity and remote published payload before advancing an unknown delivery. | 13.1 |
| Configurable social post templates and public article sharing | Software backlog. Owner template is documented. The article-share control requires design and scope approval. | Implement template validation without permitting executable content. Confirm whether article-share controls belong in the approved layout. | 13 |
| Authorized social provider analytics | Software backlog and consent/access requirement. Local delivery history is implemented. | Decide approved metrics and provider scopes. Implement the matching reports after authorization. | 13 |
| Applicable AI-generated media disclosure | Software and provenance-policy gap. Instagram/Threads native flags have fixture evidence. Pinterest rejects marked generated images. | Define authoritative provenance, platform-specific disclosure and policy for unsupported cases. Confirm label behavior in authorized live verification. | 13–13.1 |
| Social app registrations, OAuth and destination authorization | External access, provider review and owner consent pending | Supply approved apps, exact callback registrations, appropriate grants and destination authority. The proposed Facebook Pages and Telegram configuration stays OFF. | 13–13.1 |
| Live social publishing, media and cost | External verification and separate authorization pending for all seven adapters | Approve minimal provider-specific requests, confirm budgets and actual CDN visibility, and verify live receipts. | 13–13.1 |
| External-post correction, removal and expiration | Owner lifecycle policy pending | Decide whether and when to correct or remove external posts. Implement and authorize applicable provider operations separately from D09. | 13 |
| Direct sponsorship activation and creative R2/CDN | External delivery verification and owner decision pending. Local and failure fixtures implemented. | Approve sponsors, creative, destinations, policy and public media origin. Verify managed derivatives, cache and scope before enabling independently. | 09/14 |
| Google publisher/site/ads.txt | External account and site approval pending. Inert identifier/preview and gated seller/meta supported. | Confirm approved publisher, site ownership, site-review receipt, seller authorization and root host verification. | 14 |
| Google CMP and display activation | Google AdSense is primary and Google Privacy & Messaging is proposed. The controlled loader, isolated CMP fixture and CSP contract are implemented. Live ads and vignettes remain disabled. | Approve regional policy, then verify the deployed CMP, five placements and production resource requirements under separate live authorization. | 14–14.1 |
| AdSense reporting | The owner requests read-only reporting. Isolated OAuth, encrypted grants, typed reports and manual synchronization are implemented. Actual account connection is disabled. | Obtain live authorization and verify dedicated OAuth credentials, exact callback, approved account and readonly scope. | 14.1 |
| Advertising privacy, sponsor disclosures and production acceptance | Owner policy and host verification pending | Approve legal/sponsor disclosures, sensitive-content eligibility, regional preferences and consent retention. Verify cPanel, consent-specific cache bypass, production CSP resource origins, recovery and live field performance. | 14 |
| cPanel staging access and deployment | Blocked. Approved endpoint, private staging hostname and usable account access are missing. Host mutations await separate authorization. | Complete read-only host checks, then obtain explicit authority for private staging provisioning and deployment. | 22–22.1 |
| cPanel runtime, cron, workers and backups | Local evidence available. Target verification pending. | Verify actual PHP web and CLI, patched build tooling, egress, shared cache, retry/timeout behavior, credentials, host backup and rollback, monitoring and approved RPO/RTO. | 09–14/22 |
| Technical SEO production origin and evidence | Owner-approved HTTPS origin, publisher identity and production crawl/index verification pending | Verify the canonical Host, actual trusted proxies, HTTPS, rewrite/cache behavior and discovery endpoints. Supply the verified publisher name and verify Search Console ownership before authorized submission. | 15–15.1 |
| D10 crawler policy | Owner decision pending. Explicit crawler selection is implemented and disabled by default. | Approve each selected token and verify the authorized directives at the deployed HTTPS origin. | 15–17 |
| AI search visibility, search-console reporting and publisher trust | Production origin, verified site ownership, approved identities and editorial content, and live observation pending | Verify Google Search Console and Bing Webmaster Tools access and available reports. Approve publisher, author and policy copy. Audit deployed, eligible pages and actual evidence under separate authorization. | 16 |
| Phase 17 production news and international discovery | Phase 17.1 independent acceptance passed. Production publisher and author transparency, media/CDN, ownership and live results remain pending. | Approve publisher identity and transparency pages. Verify live canonical language pairs, XML and images on the approved HTTPS origin. After separate authorization, verify Search Console and inspect indexing and the available News and Discover reports. | 17–17.1 |
| Phase 18 production delivery and monitoring | Loopback performance and cache checks complete. Live origin/edge caching, compression, OPcache budgets and production queue/worker load are pending. | Verify approved cPanel runtime, Cloudflare bypass rules and cache headers, R2 media, production compression and scheduler/worker metrics. | 18/22 |
| Phase 18 field performance | Chromium lab results available. Production Core Web Vitals, live ad impact and public network/device measurements are pending. | Measure 75th-percentile LCP, INP and CLS on eligible production URLs. Scope any real-user telemetry and consent before activation. | 18/22–23 |
| Phase 18.1 delivery and measurement | Loopback corrections and matched benchmarks are recorded above. Live Apache module/override support, CDN compression and cache variation, shared-cache behavior and peak workload remain unverified. | Verify static encoding on the approved origin and edge. Verify HTTPS transport, cache activity and actual field metrics with production authorization. | 18.1/22–23 |
| Phase 19 browser and physical-device compatibility | Chromium, branded Windows browsers, Playwright Firefox/WebKit and emulated mobile profiles exercised. Sequential WebKit keyboard link reachability, native Safari and physical Android/iOS verification remain open. | Verify native keyboard and touch behavior on representative supported devices. | 19 |
| Phase 19 WCAG 2.2 AA acceptance | Criterion-level partial coverage. Complete assistive-technology journeys, native zoom coverage outside Chromium and review of managed content remain open. | Run manual AT checks, verify the remaining matrix and review actual editorial and advertiser content. | 19 |
| Phase 20 ASVS Level 2 and privileged MFA | Phase 20.1 mapped all applicable-level identifiers and Phase 21.1 reran defensive regression. The worksheet still has 29 partial and nine open controls, plus external and owner dependencies. | Resolve the applicable ASVS controls and approve privileged MFA and recovery. Verify owner/role, session and host requirements. | 20–21.1 |
| Phase 20 production security | Application defaults verified locally. Actual TLS, proxy/origin protection, CSP, logging, rate limits, shared locks and provider operations are pending. | Verify on the authorized cPanel and Cloudflare configuration before production acceptance. | 20–22 |
| Phase 20 operational recovery and alerting | Historic development restore evidence, fresh digest match and a current-schema restore with synthetic records. Full application-data recovery and production monitoring acceptance remain open. | Rehearse authorized application and encrypted-data recovery, approve RTO/RPO and verify access and alert routing. | 20–22 |
| Target backup policy and prior-release rollback | Same-revision local recovery verified. Target backup and distinct compatible previous release are unverified. | Approve RPO, RTO, retention and off-host storage. Verify custody and media recovery, and rehearse the compatible previous release against a disposable target copy when available. | 22–22.1 |
| SMTP and mail-based recovery | Live mail transport and delivery acceptance pending. Recovery is disabled in the staging template. | Approve the sender and SMTP provider, verify the configured host and bounded delivery, and complete the approved recovery acceptance. | 04/22.1 |
| Account, role and locale administration | Provisioning, permission readout, owner-only account list, locale readback and English/Bengali editing are implemented. Dedicated account or role mutations and locale configuration screens remain software gaps. | Resolve D05 language rollout and D09 role grants, then approve the missing operations before adding mutation controls. | 04, 06–08, 21.1–22.2 |
| Dynamic control and state coverage | Phase 22.2 inventoried 156 routes, 69 mutation routes, and 88 form tags, including 74 mutation forms carrying CSRF. Targeted editor and footer paths have fresh tests. Full positive and negative action coverage is partial. | Complete persistence, response, loading/disabled, duplicate submission and keyboard verification for remaining actions across role, record and provider states. | 21–22.2 |
| Footer contact and optional legal pages | Reference links and published custom page targets are manageable. The five optional policy presets start private drafts. | Provide verified identity/contact, approved translations and jurisdiction-specific legal and publisher wording. Decide which policies belong in an existing page or their own published page. | 07–08/22.2 |
| Release Composer and PHP | High advisories found in the old global build tool. Patched 2.11.3 PHAR and PHP 8.5.13 passed locally. The lock requires `^8.4.1`. | Verify patched Composer and PHP web/CLI platform parity on every authorized staging and production release environment. | 21.1–22 |
| Launch scope with optional integrations disabled | Owner approval pending. Feature flags and provider-specific live gates remain closed. | Obtain explicit approval for a reduced launch scope and verify all mandatory core/host controls before a public go decision. | 21.1–22 |

### V. Phase 13 acceptance matrix

The grouped rows below retain the original Phase 13 run for history. The full checklist below them reflects the final Phase 13.1 audit.

| Requirement | Evidence | Status | Remaining action |
|---|---|---|---|
| Registry, adapters, existing stack, event recovery | Three real adapter implementations with fixture tests, shared MySQL event, native Laravel worker | Pass in isolated scope | Candidate adapter coverage remains open |
| Consent, callback security, destination identity, insufficient access | Meta/X callback replay checks, private grant staging, Telegram posting-permission checks | Pass in isolated scope | Obtain live owner consent and verify each platform |
| Encrypted credential lifecycle | Encryption, hidden model and UI fields, expiry, leased X rotation and disconnect/revocation | Pass in isolated scope | Verify real account grants and revocation behavior |
| Eligible exact publication and locale | Draft, withdrawal, correction, locale, settings and revision checks | Pass in isolated scope | Live public preview and eligibility checks |
| Supported media | Deterministic Telegram public-photo payload and invalid media rejection | Pass in isolated scope | Live Telegram fetch and CDN; other attachment operations remain open |
| Actual scheduler, worker, per-destination outcome | Scheduler 1 event/3 deliveries, three database workers, recorded receipts | Pass in isolated scope | Authorized live operations and production runtime verification |
| Unique event, fan-out, parallel send and reactivation | Database keys, replay created zero, two processes made one request, watermarks | Pass in isolated scope | Host shared-lock verification |
| Retry, unknown and reconciliation | 429 delay, permanent rejection, interrupted-lease recovery and X known-ID evidence | Pass in isolated scope | Provider-specific live reconciliation evidence where supported |
| CMS, public design, editorial gates and footer | Browser public route and footer; existing suite; exact approved revision | Pass in isolated scope | Conditional additional sharing UI not implemented |
| Retention and external post lifecycle | Retention remains read-only; protected relationships; no queued sharing of ineligible content | Policy pending | Decide D09 and external edit/removal policy |
| Automated, browser, schema, code and dependencies | Recorded targeted/full suite, browser, migration and Composer evidence | Pass in isolated scope | Track stated scope limits |
| Live capability, permissions, post and media approval | Isolated provider fixtures only | Pending external verification | Reviewed apps, consent, entitlement and separately authorized live tests |
| Production start, owner schedules and recoverability | Runtime plan only | Pending production verification and owner activation | Verify cPanel/runtime, backups, provider access, windows, limits and activation |

#### Owner's 54-item Phase 13 checklist (2026-12-05)

**42 verified in the implemented and isolated scope, 6 partial, 5 pending, and 1 not applicable.** This final audit checks the current source, read-only development state and the stored Phase 13/13.1 evidence for runtime commit 9d8b298. The automated, scheduler, concurrency, migration and browser runs are recorded evidence. No new automated test or browser run was executed during handover.

| # | Requirement | Status | Evidence or outstanding work |
|---|---|---|---|
| 1 | Phase 12.2 baseline verification | Verified | Archived Phase 13 pre-change JUnit records 171 tests and 2,761 assertions. The Phase 13.1 pre-change artifact records 187 tests and 2,921 assertions, with zero failures in both runs. |
| 2 | Conditional independent execution | Verified | Owner authorization covered independent implementation and isolated QA. Live access and publication are separately gated. |
| 3 | Approved platform capability matrix | Verified | The current capability matrix records all seven adapters and the remaining candidate restrictions. The owner proposal names Facebook Pages and Telegram and keeps activation OFF. |
| 4 | Existing publication-event integration | Verified | CMS records a unique first-publication event for the exact approved revision and enqueues after commit. The Phase 13.1 scheduler fixture verified recovery. |
| 5 | Social provider registry | Verified | The live local registry lists Facebook Pages, X, Telegram, Instagram, LinkedIn, Threads and Pinterest. The isolated runtime exercised their supported operations. |
| 6 | Provider-specific adapters | Verified | Seven adapters have supported fixture contracts. Missing candidate adapters and additional operations are itemized in the provider matrix. |
| 7 | Social account management | Verified | Browser covered core connect, confirm, opt-in, permission, refresh and disconnect controls and the four new OAuth destination workflows. |
| 8 | Secure OAuth authorization | Verified | Six OAuth providers stage explicit destination consent and default to posting disabled. Telegram uses a bot/channel grant. |
| 9 | PKCE and callback security | Verified | X uses S256 PKCE. Existing tests cover state/session/actor/provider/expiry semantics, and the Phase 13.1 browser checked replay rejection for the additional OAuth routes. |
| 10 | Encrypted token management | Verified | Ciphertext, hidden model fields and masking are covered. Pinterest rotation was also checked against ciphertext and board revalidation. |
| 11 | Token refresh and expiration | Verified | X, Instagram, Threads and Pinterest implement guarded refresh where eligible. X, Threads and Pinterest have isolated rotation evidence. Expired or ineligible grants block dispatch or require reconnection. |
| 12 | Account disconnection and revocation | Partial | Local disconnect is available. X has native revocation. Other providers rely on provider-side revocation, whose actual behavior remains unverified. |
| 13 | Authorized destination verification | Verified | Fixtures verify Page grants, account identity, Telegram channel posting permission and Pinterest board ownership. Actual consent and permissions remain in item 49. |
| 14 | Global social automation switch | Verified | Browser verified OFF by default and isolated opt-in. The current read-only development check confirmed master and live transport OFF. |
| 15 | Platform and destination switches | Verified | Provider and destination switches and event watermarks apply per destination and prevent historical sends on opt-in. |
| 16 | Automatic publication-event fan-out | Verified | After-commit and scheduler fan-out evidence covers eligible events and the priority-provider handoff. |
| 17 | Platform-specific post formatting | Verified | Supported paths use exact approved revision text and locale URLs. Provider-specific bounds, formatting and media disclosure behavior are scoped in the capability matrix. |
| 18 | Post template validation | Pending | Software backlog. The owner's sample is documented. Configurable rendering and template validation remain unimplemented. |
| 19 | Multilingual distribution | Verified | English and Bengali delivery tests cover approved translations and locale-qualified public links within the recorded execution scope. |
| 20 | Media and R2 integration | Partial | Supported still-image staging and delivery are isolated-verified. Additional media formats and applicable AI provenance/disclosure are software and policy work. Actual R2/CDN fetch is a separate live acceptance gate. |
| 21 | Unique delivery identities | Verified | Unique first event, event/destination and delivery/attempt keys were confirmed in schema evidence. |
| 22 | Duplicate-post prevention | Verified | Replay, concurrent claims, enablement watermarks and uncertainty handling prevented duplicates in the tested scenarios. Universal external exactly-once delivery remains outside scope. |
| 23 | Concurrent worker protection | Verified | The Phase 13.1 two-process race recorded zero and one Telegram requests. One process acquired the delivery claim. |
| 24 | Queue processing | Verified | Actual database workers processed the isolated existing-provider and priority handoffs. No failed social jobs were recorded. |
| 25 | Scheduler integration | Verified | Actual schedule:run recovered one pending event and queued three deliveries. A controlled-time priority round exercised staged preparation. |
| 26 | Accurate delivery status | Verified | Preparation, confirmed receipts, skipped, rate-limited, failed and unknown states are distinguished. A Facebook photo ID alone does not confirm publication. |
| 27 | Delivery history | Verified | Browser verified delivery filtering, receipt visibility, attempt history, preparation state and payload preview. |
| 28 | Safe retries | Verified | Confirmed 429 uses bounded retry with delay. The same Threads container is retained. Ambiguous final attempts do not resend automatically. |
| 29 | Unknown-outcome reconciliation | Partial | X known-ID reconciliation verifies text/link author, payload, URL and time. Attachment-aware reconciliation is unimplemented. Ambiguous sends stay unknown without verified evidence. |
| 30 | Rate-limit and cost control | Partial | Attempt caps, UTC limits, concurrency and disabled Telegram paid broadcasts are in place. Provider bills, quotas and budget approval require live evidence. |
| 31 | Authorized analytics | Pending | Software backlog and owner/provider consent. Local delivery records exist. Provider analytics and scopes are unimplemented. |
| 32 | Footer social links | Verified | Website Settings and the public footer profile link passed the browser. Regression checks reject unsupported and secret-bearing profile URLs. |
| 33 | Public article sharing | Pending | Design/scope decision and software backlog. A public article share control is absent. The footer follows configuration separately. |
| 34 | Social metadata | Verified | Recorded Chromium checks verified article canonical and Open Graph metadata. |
| 35 | Correction and withdrawal compatibility | Verified | Regression blocks withdrawn or superseded revisions and verifies that corrections produce no extra initial event. Further checks block sending a prepared container after the destination is disconnected. |
| 36 | Seven-day retention compatibility | Partial | Ineligible revisions cannot be sent. D09 destructive retention and HTTP 410 require owner and recovery acceptance. External-post correction, expiry and removal are separate policy decisions. |
| 37 | SSRF and transport security | Verified | Source review confirmed fixed provider HTTPS hosts, IP checks and cURL pinning, blocked redirects, bounded responses and isolated stray-request rejection. Production egress is unverified. |
| 38 | Webhook security where applicable | N/A | The implemented publishing flows do not require inbound webhooks. A future callback-dependent operation requires its own assessment. |
| 39 | Authentication and RBAC | Verified | Recorded browser checks cover admin session, CSRF and unauthorized editor read/write denial. The routes retain social.manage and publishing gates where applicable. |
| 40 | Secret redaction and audit logging | Verified | Source and recorded fixtures show encrypted and hidden grants, safe receipt/status fields, masked views and audit categories. Production proxy and provider logging remain unverified. |
| 41 | All buttons and functions verification | Partial | Twelve browser workflow groups cover core and priority-provider paths. Exhaustive coverage of every action, error path and live-provider UI remains unverified. |
| 42 | Responsive administration testing | Verified | 65 geometry checks passed across five screens at thirteen widths from 320 to 1920 px. |
| 43 | Provider contract testing | Verified | The prior and corrective automated suites cover supported authorization, staging, posting and receipt paths for all seven adapters. None of the fixture contracts establish live provider consent. |
| 44 | Automated testing | Verified | The recorded Phase 13.1 full suite passed 201 tests and 3,052 assertions. The 14 new tests contain 131 assertions. Zero failures, errors and skips. |
| 45 | Actual scheduler and queue testing | Verified | Recorded actual isolated scheduler and database-worker invocations recovered original deliveries and confirmed staged Threads and direct LinkedIn receipts. |
| 46 | Concurrency testing | Verified | The two worker request counts were zero and one. Lease and durable state guard concurrent rotation, claim and retry behavior. |
| 47 | End-to-end distribution testing | Verified | Approved local CMS events reached existing-provider fixture receipts and the recorded LinkedIn and Threads priority handoff. Other adapter operations have fixture-test coverage. |
| 48 | Real browser testing | Verified | Real Chromium 159.0.8154.6 ran twelve workflow groups with zero console errors and zero unexpected failing page responses. |
| 49 | Separately authorized live API testing | Pending | External acceptance. Actual destination consent, app approvals, matching callbacks, scoped grants, quotas/costs and separate live delivery approval are outstanding. |
| 50 | Systematic debugging and bug fixing | Verified | The recorded Phase 13.1 defect report includes later Page discovery verification, receipt and retry behavior, media-byte integrity and session/replay checks. |
| 51 | Complete previous phase regression | Verified | Historical full regression for runtime commit 9d8b298 passed 201 tests and 3,052 assertions. This handover is documentation-only. |
| 52 | Database and ERD verification | Verified | Current development and isolated evidence agree on 22 migrations and 48 tables. Recorded rollback and reapply checked preparation state, delivery keys and restricted publication and retention relationships. |
| 53 | Documentation synchronization | Verified | The provider matrix, scope audit, dependency register, roadmap and change log are synchronized. |
| 54 | Final acceptance gate | Pending | Phase 13 remains partially complete. Software and owner-policy items and production provider, CDN and hosting verification remain open. |

### W. Phase 14 readiness

**Ready for independently authorized development and isolated QA. Production ads remain approval-gated.**

| Prerequisite | Read-only finding | Phase 14 boundary |
|---|---|---|
| Placement and configuration schema | Development has ad_placements and ad_configurations. Placement keys are unique. Configuration includes provider/slot identifiers, JSON, device visibility, frequency cap, schedule and active state. The placement foreign key restricts deletion and updated_by uses SET NULL. | Configuration persistence and validation can build on the existing tables. Verify provider-specific validation, schedule, device and frequency behavior in isolated tests. |
| Current placement state and settings | The five seeded placements are header_banner, in_content_banner, sidebar_banner, footer_banner and interstitial. All five are inactive. There are zero ad configurations and no ads/advertising setting keys. | Live provider credentials, delivery settings and enablement require a separately approved plan. |
| Permissions and admin surface | The ads.manage Gate exists and is assigned to the owner role in development. No ad routes or management workflow exist in the audited runtime. Existing schema rules validate slot syntax, device target and cap range. | Build the admin workflow with RBAC and per-provider input allowlists. PHP array validation for safe_config_json alone does not establish provider safety. |
| Public rendering | The public presenter shares active placement keys and receives only public, non-sensitive settings. Header, article in-content and footer invoke the inert ad-slot Blade component. Sidebar and interstitial are seeded without rendering mounts. | Keep provider configuration private. Add only approved rendering surfaces and inactive-state, consent and layout checks. |
| Recorded foundation tests | The schema test rejects a script-like slot identifier and confirms disabled defaults. The seed test confirms five disabled placements. The frontend test with a flagged active header placement checks that no ad tag or markup renders. | These are recorded foundation tests. Phase 14 management, provider rendering and production performance acceptance remain future evidence. |
| Independence from social integration | The ads tables reference placements and users. The public slot code has no dependency on social adapters, OAuth, delivery or queue processing. No unfinished Phase 13 live or software item blocks this isolated scope. | Begin only with separate Phase 14 authorization. Set approved network, formats/locations, consent rules, accounts/test slots and production verification before live activation. |

The handover inspection preceded Phase 14. The subsequent [advertising execution report](#phase-14-advertising-execution-report) records the authorized isolated scope.

## Phase 12.2 targeted factual validation and duplicate detection (2026-12-05)

**PHASE 12.2 — TARGETED CORRECTION COMPLETED**

Phase 12 remains partially complete. The verified pre-change automated baseline was 169 tests / 2,704 assertions on isolated MySQL. The baseline schema had 19 migrations / 46 tables. Phase 12.1 recorded 23 browser groups, 130 geometry checks, 44 of 52 acceptance requirements passed within isolated scope and 2 mismatches in 26 controlled cases.

### Corrective implementation

| Defect | Root cause | Correction | Observed result |
|---|---|---|---|
| Supported certainty paraphrase blocked | The certainty regex treated every trigger word as unsupported unless the full normalized claim appeared verbatim in evidence. | Check complete contextual propositions first. Permit narrowly matched active/passive wording, reordered statements and an affirmative completed-study effectiveness finding about the same intervention. Qualified, disputed or unrelated evidence cannot satisfy the rule. Literal number/date/quote/citation checks and exact human assessment still apply. | `paraphrase-limitation` now returns `supported_advisory` with its original expectation unchanged. |
| Deep paraphrase missed | Thresholds depended on shared lexical tokens. The recent-translation scan excluded older rows regardless of evidence. | Indexed exact, headline, event, source/excerpt, entity and word keys select bounded candidates across all indexed history. Compare named places, known dates, topic/action aliases, evidence and local English/Bengali terms. Distinct events and corrections remain separately reviewable. | `deep-paraphrase` now returns `near_duplicate` with its original expectation unchanged. |

### Expanded comparison evaluation

All original 26 cases retained. Added 16 comparison cases spanning paraphrases, unsupported certainty, reordered claims and article copy, different headlines, English/Bengali pairs, attribution swaps, geographic and action conflicts, shared excerpt provenance and follow-up dates.

| Metric | Observed |
|---|---:|
| Controlled comparisons | 42 |
| Classification matches | 41 |
| Incorrect factual advisory support | 0 |
| Incorrect factual rejection | 0 |
| Duplicate false positives | 0 |
| Duplicate false negatives | 1 |
| Unresolved factual cases | 7 |

The remaining duplicate false negative is the out-of-vocabulary bird migration paraphrase. It returns distinct against the expected near-duplicate. The seven unresolved facts involve unsupported additions, attribution or geography differences, negation or contextual denial, an unmatched translation and an attribution swap. These bounded synthetic outcomes do not estimate general accuracy. No result grants automatic publication approval.

### Older-corpus and database verification

The integration test indexed 726 translations. It found a 2021 event with 725 newer translation rows using a differing headline and body. MySQL EXPLAIN reported `ref` access via the `PRIMARY` term index. The lookup issued 14 bounded index queries and 17 SQL queries overall. The timed isolated sample took 6.19 ms. The test verified self exclusion and removal of stale keys after CMS editing. Ranking and per-key limits may still miss a candidate for common terms. This one local sample is not a latency guarantee.

Migration 000116 applies the composite primary key, reverse index and translation cascade relationship. A populated isolated rollback/reapply preserved five fixture articles, rebuilt 49 derived keys and retrieved the pre-existing candidate. The development schema now has 20 migrations and 47 tables. See DATABASE.md and ERD.md.

### Regression, browser and security evidence

- Targeted MySQL regression: 33 tests / 350 assertions passed during the focused run. The migration lifecycle test also passed separately.
- Full previous-phase MySQL regression: **171 tests / 2,761 assertions passed**.
- Chromium real isolated editorial browser: **10 workflow groups / 65 responsive geometry checks**. Covered the corrected facts/advisory pending state, indexed duplicate display, login, exact revision assessment and independent risk endorsement. Chromium 159.0.8154.6 recorded zero unexpected console and network failures.
- The first full run exposed a fixed rollback count in the migration lifecycle test. It stopped one migration early after the new index was added and left a partial test schema. The test now calculates the rollback depth from the target articles migration, verifies the derived table is removed and rechecks the primary key after reapplying. The isolated lifecycle test and full regression passed.
- Full regression verified the existing authentication, RBAC, CSRF, throttling, injection resistance, research fingerprint, publication approval and unique-event guards. The corrective logic performs no outbound requests.
- Results: `storage/app/phase12_2/` contains the isolated JUnit, browser, fixture evaluation and corpus files. Reproduce with `php artisan test`. For the browser, run `php tests/Browser/automation-fixtures.php setup` and `php tests/Browser/editorial-fixtures.php setup` on the isolated test database. Serve `tests/Browser/automation-server.php` on loopback port 8012 and run `node tests/Browser/editorial.cjs` with Playwright. Clean the automation fixtures first, then the editorial fixtures.

### Remaining acceptance

The 52-item matrix below remains **44 isolated passes, 8 outstanding**. Duplicate prevention is still partial beyond the covered bounds. The current consolidated dependency register remains authoritative. D09 approval, protected-record verification and recovery evidence are pending. Destructive retention, HTTP 410 expiry, live AI, external source retrieval, Cloudflare R2 operations and production automation were kept disabled. Local phase gates are ready for independently authorized Phase 13 implementation using the existing pending-event contract. Live/production acceptance remains separate. Phase 13 did not start.

## Phase 12.1 final execution and acceptance (2026-12-05)

**PHASE 12.1 — INDEPENDENT GAP RESOLUTION COMPLETED**

**PHASE 12 — PARTIALLY COMPLETE**

### Final execution report

The confirmed baseline was 152 passing tests and 2,564 assertions on isolated MySQL. The missing pieces were automated pair orchestration, disagreement adjudication, source credibility and extraction, material revision review, high-risk protection, bounded duplicate matching and evaluated error cases.

- Research records six transparent credibility criteria, individual evidence links, separate event/source dates and independence by origin, host and ownership. Claim suggestions require human corroboration. One explicit follow-up retrieval may attach new URLs and preserve prior evidence. Changed evidence invalidates older advisory findings. Actual publisher access and broader extraction remain dependent on permission.
- Automation runs a configured primary and distinct secondary provider in sequence. Fixture tests verified pair comparison, disputed opinions, continued blocking before human adjudication, cancellation and reconciliation without a replacement HTTP request. Existing explicit live gates, budgets and privacy boundaries still apply.
- CMS reviews exact material segments in headline, summary, body, SEO/Open Graph and translations. Literal checks cover numbers, dates, citations, quotations and certainty language. Human findings cover attribution, names, locations and contextual claims, with a second authorized person for developing/high-risk news. Changed material and duplicate candidates invalidate the previous decision.
- Duplicate checks use normalized URLs, dates, shared evidence, entity candidates and bounded headline/body similarity. They distinguish likely duplicates, same-story translations and follow-up candidates. The scan is limited to 700 recent saved translations and 20 displayed candidates, prioritizing exact matches. The same article is excluded for corrections. Deeper paraphrases or older articles may be missed.
- MySQL migration 000115 added the editorial_checks table with restrictive article, revision and reviewer links. Research and AI tables hold the new context and provenance. Development has 19 migrations and 46 tables. See DATABASE.md and ERD.md.
- The D09 owner proposal is actual publication + 168 elapsed hours, permanent article-content deletion and HTTP 410 for expired URLs. The read-only preview verifies exact eligibility timing. Owner approval, verified backup/recovery and relationship integrity are pending. Required evidence, audit, publication events, manual news, legal pages and shared media remain protected. The deletion executor and 410 route remain inactive.
- Final isolated automated regression: **169 tests / 2,704 assertions PASS**. Real Chromium 159.0.8154.6 covered 23 workflow groups and 130 geometry checks across two runs with zero unexpected console or network failures in the passing runs. Actual scheduler and database workers reached completed research and waiting_review with no remaining jobs. Two PHP process checks confirmed one reservation and one publication transition without a repeated event.
- Regression defects included a number regex delimiter, a nested Blade directive, test-image fixture reuse and browser navigation timing. Fixes were retested. Canonical hashes prevent false staleness from MySQL JSON key order. cPanel and PCNTL hard-timeout verification remain pending.
- No live AI/source/R2 acceptance was performed. Phase 13 has a tested pending publication-event contract and needs separate implementation authorization.

### Controlled quality evaluation

18 factual and 8 duplicate cases yielded 26 classifications, two mismatches, zero incorrect advisory acceptances, one incorrect literal rejection and six unresolved factual outcomes. The rejected case was a supported paraphrase with a certainty term. One duplicate deep paraphrase was missed. Automatic publication approvals: zero. These synthetic results have no real-world accuracy interpretation.

| Case | Expected | Observed |
|---|---|---|
| fact / supported | supported_advisory | supported_advisory |
| fact / unsupported-addition | unresolved | unresolved |
| fact / fabricated-citation | blocked | blocked |
| fact / fabricated-quote | blocked | blocked |
| fact / wrong-date | blocked | blocked |
| fact / wrong-number | blocked | blocked |
| fact / bangla-number | blocked | blocked |
| fact / old-as-new | blocked | blocked |
| fact / prompt-injection | blocked | blocked |
| fact / unsupported-causality | blocked | blocked |
| fact / misleading-headline | blocked | blocked |
| fact / wrong-attribution | unresolved | unresolved |
| fact / wrong-location | unresolved | unresolved |
| fact / negation | unresolved | unresolved |
| fact / translation | unresolved | unresolved |
| fact / quoted-period | supported_advisory | supported_advisory |
| fact / paraphrase-limitation | supported_advisory | blocked |
| fact / subset-context-limitation | unresolved | unresolved |
| duplicate / exact | exact_duplicate | exact_duplicate |
| duplicate / semantic-lexical | near_duplicate | near_duplicate |
| duplicate / follow-up | follow_up_candidate | follow_up_candidate |
| duplicate / translation | translation_candidate | translation_candidate |
| duplicate / distinct-geography | distinct | distinct |
| duplicate / different-number-ambiguous | near_duplicate | near_duplicate |
| duplicate / unrelated-same-template | distinct | distinct |
| duplicate / deep-paraphrase | near_duplicate | distinct |

### Consolidated Phase 09–12 dependency register

The [current Phase 09–14 register](#u-consolidated-phase-0914-dependency-register) supersedes this earlier register.

### Phase 12 acceptance matrix (revalidated for Phase 12.2)

| Requirement | Previous Status | Actual Implementation | Verification Evidence | Final Status | Remaining Action |
|---|---|---|---|---|---|
| 1. Previous phase acceptance gates | Outstanding | Earlier phases retain live gates | Dependency and development review | BLOCKED — EXTERNAL CONFIGURATION | Verify authorized live integration |
| 2. Consolidated Phase 09–11 dependency verification | Checked | Current dependency register | Configuration and source inspection | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Track register decisions |
| 3. Automation architecture | Checked | Existing automation state machine extends review | AutomationTest and scheduler | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 4. Global automation ON/OFF | Checked | Master gates parent and child jobs | AutomationTest and browser pause/resume | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 5. Approved execution modes | Checked | Draft-only and approved revisions | AutomationTest and settings browser | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Separate production activation |
| 6. Daily category-based generation | Checked | Daily category/locale reservation and review pause | AutomationTest and scheduler | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 7. Laravel Scheduler implementation | Checked | Existing Laravel scheduled entries | schedule:run on isolated MySQL | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 8. Timezone and scheduling validation | Checked | Time zone/day identity and no replay | Timezone cutoff regression | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 9. Actual isolated scheduler execution | Checked | Actual scheduler reserved one due run | Scheduler exit 0 and unique DB payload | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 10. Queue job implementation | Checked | Existing ID-only jobs plus advisory children | Feature and actual DB queue tests | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 11. Actual queue-worker execution | Checked | Actual worker completed discovery and paused | Waiting review, zero remaining jobs | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 12. Job timeout and retry management | Checked | Bounded timeout/visibility and one attempt | Tests and worker configuration | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Verify cPanel process hard timeout |
| 13. Duplicate job prevention | Checked | Unique jobs, keys and transactions | Queue and two-process reservation | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 14. Authentic news discovery integration | Outstanding | RSS/Atom and approved source gates | Synthetic retrieval only | BLOCKED — EXTERNAL CONFIGURATION | Approve publishers and live testing |
| 15. Independent fact-checking integration | Checked | Human claim mapping and corroboration | ResearchTest and controlled evaluation | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 16. Approved multi-AI review | Outstanding | Distinct primary and secondary policy with human gate | AutomationTest and browser comparison | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Verify bounded authorized live pair |
| 17. Evidence-grounded article generation | Checked | Evidence-scoped unpublished draft | AutomationTest and Chromium | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 18. Post-generation factual validation | Outstanding | Contextual advisory and literal safeguards plus exact human assessment | 42 fixtures and EditorialValidationTest | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Eligible content still requires human review |
| 19. Approved image and R2 integration | Outstanding | Current media integration and gates preserved | Isolated fixtures only | BLOCKED — EXTERNAL CONFIGURATION | Approve real image model and R2/CDN |
| 20. Automatic SEO metadata | Checked | Generated metadata persisted and reviewed | AiEngineTest and EditorialValidationTest | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 21. Multilingual content integration | Checked | Locale scope and translated material segments | English/Bengali tests | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Live language evaluation |
| 22. Duplicate article prevention | Outstanding | Indexed candidate retrieval across stored history plus bounded event comparison | Original deep paraphrase recovered, older MySQL corpus matched, one new variant missed | PARTIAL — IMPLEMENTATION INCOMPLETE | Broader event vocabulary and long-tail retrieval remain limited |
| 23. Required editorial approval protection | Checked | Human editorial and independent risk controls | CMS and exact revision tests | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 24. Scheduled approved article publication | Checked | Isolated approved scheduled revision publishes | Browser and automation tests | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Separate production activation |
| 25. Atomic publication transaction | Checked | Existing atomic publication and revision validation | Two concurrent PHP job handlers | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 26. Unique publication-event protection | Checked | Unique first publication event | MySQL and concurrent correction evidence | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 27. Public frontend automatic updates | Checked | Article/search update and drafts excluded | Chromium workflow | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 28. Phase 13 event readiness | Checked | Existing pending publication-event contract | Full automation and CMS regression | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Separate Phase 13 implementation authorization and live service acceptance |
| 29. AI-generated content-origin classification | Checked | Explicit qualified exact-revision origin | Retention tests and browser classification | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 30. Seven-day expiration calculation | Checked | Actual publication anchor + 168h proposal | One second before and exact boundary | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Owner approval pending |
| 31. Retention dry-run verification | Checked | Read-only dry run and policy hold | AutomationTest and browser | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 32. Authorized retention deletion | Outstanding | Destructive executor absent and disabled | Content, media and events preserved | BLOCKED — OWNER POLICY DECISION | Owner approval, backup, recovery, relationship verification |
| 33. Manual article and legal page protection | Checked | Manual content and legal pages protected | Retention tests and CMS regression | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 34. Shared media protection | Checked | Shared media preserved | Reference checks and dry run | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 35. SEO-safe content expiration | Outstanding | HTTP 410 and atomic public removal specified | Proposal and dry run | BLOCKED — OWNER POLICY DECISION | Approve D09 and verify executor/URL/cache behavior |
| 36. AI token and cost controls | Checked | Reservations and existing budgets apply | AI and automation tests | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Real billing/privacy pending |
| 37. Failure recovery and reconciliation | Checked | Confirmed child reconciliation and cancellation | Synthetic replay and no additional HTTP | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 38. Automation history | Checked | Transitions and advisory history retained | Feature tests and browser history | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 39. Authentication and RBAC | Checked | Article, verify, publish and AI gates | Feature authorization plus real session/CSRF | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 40. Database and ERD verification | Checked | Derived duplicate key table with composite index and cascade FK | Populated backfill, EXPLAIN and full schema regression | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Verify deployment migration on target host |
| 41. cPanel compatibility planning | Checked | Existing cron/queue runbook | Actual local scheduler and worker | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Check production host parity |
| 42. All buttons and functions verification | Checked | Existing Analyze and claim review controls exercised | Phase 12.2 Chromium and full feature regression | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Live controls excluded |
| 43. Responsive administrative testing | Checked | Existing editorial responsive views checked | 65 viewport measurements | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 44. Automated tests | Checked | Complete isolated automated suite | 171 / 2,761 assertions | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 45. Scheduler and worker execution tests | Checked | Actual schedule and workers | Scheduler/queue and concurrency artifacts | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 46. End-to-end automation testing | Checked | Research, human pause, draft, approved publication and preview | AutomationTest and browser | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Production chain separately gated |
| 47. Authorized live integration testing | Outstanding | Outbound gates disabled | HTTP fixtures only | BLOCKED — EXTERNAL CONFIGURATION | Authorize and configure live use |
| 48. Real browser testing | Checked | Actual Chromium editorial workflows | 10 workflow groups | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 49. Systematic debugging and bug fixing | Checked | Reproduced two fixture defects and validated corrections | Targeted comparison suite and full PHPUnit | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Remaining out-of-vocabulary miss recorded |
| 50. Full previous phase regression | Checked | All earlier PHPUnit suites rerun | 171 / 2,761 assertions | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Prior live gates stay partial |
| 51. Documentation synchronization | Checked | Testing, task, policy, architecture and schema records synchronized | Current execution report and 52 requirements | PASS — IMPLEMENTED AND ISOLATED VERIFIED | None within isolated scope |
| 52. Final acceptance gate | Outstanding | Targeted Phase 12.2 correction verified | Full isolated regression and current dependency register | PARTIAL — IMPLEMENTATION INCOMPLETE | Complete live and owner-policy gates before final Phase 12 acceptance |


### Phase 11 corrective acceptance

| Requirement | Previous Status | Actual Implementation | Verification Evidence | Final Status | Remaining Action |
|---|---|---|---|---|---|
| Credibility and independence | Partial | Human rubric, source type, ownership and syndication gates | ResearchTest and source form | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Approve actual sources |
| Automated claim extraction and mapping | Missing | Bounded quote-linked suggestions | Fixture provider and Chromium | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Approved live model and sources |
| Breaking and high-impact safeguards | Partial | Explicit context and second human endorsement | EditorialValidationTest and Chromium | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Real content quality evaluation |
| Disagreement and insufficient evidence | Partial | Pair comparison, human findings, bounded additional retrieval, exact fingerprint | AutomationTest, ResearchTest and browser | PASS — IMPLEMENTED AND ISOLATED VERIFIED | Live quality pending |
| Duplicate and factual quality measurement | Partial | Controlled cases and observed errors | 26 fixtures above | PASS — IMPLEMENTED AND ISOLATED VERIFIED within evaluated bounds | Wider corpus and semantic limitations |
| Actual source/search access and full extraction | Blocked | Existing approved feed transport and bounded excerpts | Synthetic HTTP and security regression | BLOCKED — EXTERNAL CONFIGURATION | Approve source access and separate live testing |
| News image verification | Deferred | Existing rights/media gates | No live image approval | DEFERRED — EXPLICITLY AUTHORIZED | Approved imagery and R2 |

### Reproduction and file inventory

Run `php artisan test` on the isolated test configuration. For browser checks use the existing loopback automation server and automation fixtures, run automation.cjs, then set up editorial-fixtures.php and run editorial.cjs with Playwright. Clean automation fixtures first and then editorial identities. Use a clean isolated queue when running the scheduler and concurrency helpers. Private evidence is stored in `storage/app/phase12_1/` and `storage/app/phase12/`.

- Added `app/Http/Controllers/Admin/EditorialValidationController.php`
- Added `app/Models/EditorialCheck.php`
- Added `app/Services/Ai/GeneratedFactValidator.php`
- Added `app/Services/EditorialValidationService.php`
- Added `app/Services/Research/ClaimExtraction.php`
- Added `app/Services/Research/SourceCredibility.php`
- Added `app/Support/ContentFingerprint.php`
- Added `database/migrations/2026_12_05_000115_add_editorial_validation.php`
- Added `resources/views/admin/cms/articles/validation.blade.php`
- Added `resources/views/admin/research/corrective.blade.php`
- Added `tests/Browser/editorial-fixtures.php`
- Added `tests/Browser/editorial.cjs`
- Added `tests/Feature/EditorialValidationTest.php`
- Added `tests/Fixtures/editorial-evaluation.json`
- Added `tests/Support/EditorialFixtures.php`
- Updated `app/Http/Controllers/Admin/AutomationController.php`
- Updated `app/Http/Controllers/Admin/ResearchController.php`
- Updated `app/Http/Requests/Admin/AutomationConfigurationRequest.php`
- Updated `app/Http/Requests/Admin/Research/SourceRequest.php`
- Updated `app/Models/AiRun.php`
- Updated `app/Models/ResearchRequest.php`
- Updated `app/Models/ResearchSource.php`
- Updated `app/Services/Ai/AiEngine.php`
- Updated `app/Services/ArticleCmsService.php`
- Updated `app/Services/Automation/AutomationConfiguration.php`
- Updated `app/Services/Automation/AutomationService.php`
- Updated `app/Services/Automation/RetentionService.php`
- Updated `app/Services/Research/DuplicateDetector.php`
- Updated `app/Services/Research/ResearchReview.php`
- Updated `app/Services/Research/ResearchService.php`
- Updated `docs/AI_ENGINE.md`
- Updated `docs/API.md`
- Updated `docs/ARCHITECTURE.md`
- Updated `docs/BACKEND.md`
- Updated `docs/CHANGELOG.md`
- Updated `docs/DATABASE.md`
- Updated `docs/EDITORIAL_POLICY.md`
- Updated `docs/ERD.md`
- Updated `docs/FRONTEND.md`
- Updated `docs/SECURITY.md`
- Updated `docs/SEO.md`
- Updated `docs/TASKS.md`
- Updated `AGENTS.md`
- Updated `docs/TESTING.md`
- Updated `resources/views/admin/ai/run.blade.php`
- Updated `resources/views/admin/automation/retention.blade.php`
- Updated `resources/views/admin/automation/settings.blade.php`
- Updated `resources/views/admin/automation/show.blade.php`
- Updated `resources/views/admin/cms/articles/edit.blade.php`
- Updated `resources/views/admin/research/show.blade.php`
- Updated `resources/views/admin/research/source-form.blade.php`
- Updated `routes/admin.php`
- Updated `tests/Browser/automation-fixtures.php`
- Updated `tests/Browser/research-http.php`
- Updated `tests/Feature/AutomationTest.php`
- Updated `tests/Feature/ResearchTest.php`

Earlier reports describe their historical snapshots.

## Historical Phase 12 Owner Checklist Audit (2026-12-05)

This is an audit of the owner's expanded acceptance checklist against current code and recorded evidence. `[x]` means the described implementation or isolated verification exists within the limitation stated; it does not certify real news accuracy, live integration, or production activation. `[ ]` includes partial functionality whose full acceptance remains outstanding. The earlier independent-complete status applies to the authorized conditional implementation scope, not every item in this expanded checklist.

Current read-only configuration check: development database `news_app_dev`; active approved sources 0; provider/model records 0; automation master, AI/source live requests, automated publication, retention policy approval and destructive retention all false; R2 `NOT CONFIGURED`. Recorded regression remains **152 tests / 2564 assertions PASS**, Chromium **15 workflow groups / 65 geometry cases**. Tests were not rerun for this documentation-only audit.

- [ ] Previous phase acceptance gates — Phases 09–11 retain live requirements and documented broader Phase 11 gaps.
- [x] Consolidated Phase 09–11 dependency verification — register and current configuration inspected; dependencies remain unresolved.
- [x] Automation architecture.
- [x] Global automation ON/OFF — implementation verified; current master OFF.
- [x] Approved execution modes — conditional `draft_only` and activation-gated `approved_revisions`.
- [x] Daily category-based generation — scheduling/orchestration tested with fixtures; human review is a required pause.
- [x] Laravel Scheduler implementation.
- [x] Timezone and scheduling validation.
- [x] Actual isolated scheduler execution.
- [x] Queue job implementation.
- [x] Actual queue-worker execution.
- [x] Job timeout and retry management — configured timeouts/visibility and no automatic expensive retry; OS hard-timeout enforcement remains unverified.
- [x] Duplicate job prevention — cache uniqueness, run identities and database state guards.
- [ ] Authentic news discovery integration — service integration is fixture-tested; actual approved publishers and authentic live retrieval are not verified.
- [x] Independent fact-checking integration — existing human claim/evidence/independence gates; no autonomous truth certification.
- [ ] Approved multi-AI review — primary/secondary contracts and optional research UI exist; automation does not mandate or orchestrate both reviews, and live models/review policy remain unverified.
- [x] Evidence-grounded article generation — supplied-evidence draft path tested with synthetic AI output.
- [ ] Post-generation factual validation — schema/reference/fingerprint checks and subsequent manual CMS review exist; semantic checking of every newly generated claim is not implemented or quality-evaluated.
- [ ] Approved image and R2 integration — live media and AI-image requirements remain pending.
- [x] Automatic SEO metadata — generated meta title/description validate and persist; advanced SEO acceptance is separate.
- [x] Multilingual content integration — configured locale/category flow and output-language validation; live translation/reporting quality unverified.
- [ ] Duplicate article prevention — exact request/publication idempotency and bounded normalized-headline/source-hash candidates exist; new requests can still produce a semantically duplicate story, so comprehensive prevention is not accepted.
- [x] Required editorial approval protection.
- [x] Scheduled approved article publication — exact-revision isolated test gate only; production activation unapproved.
- [x] Atomic publication transaction.
- [x] Unique publication-event protection — first event unique; concurrent correction does not repeat it.
- [x] Public frontend automatic updates — existing article/search visibility after isolated approved publication; drafts remain excluded.
- [x] Phase 13 event readiness — pending-event contract verified; no social consumer/account/delivery acceptance.
- [x] AI-generated content-origin classification — explicit human assessment of one exact revision plus recorded generation; not inferred from the assisted flag alone.
- [x] Seven-day expiration calculation — read-only proposed-anchor scenarios; production anchor remains D09 pending.
- [x] Retention dry-run verification.
- [ ] Authorized retention deletion — no destructive executor or approved production deletion policy.
- [x] Manual article and legal page protection.
- [x] Shared media protection.
- [ ] SEO-safe content expiration — no approved expiry removal, 404/410/redirect/sitemap or indexing lifecycle policy implemented for retention.
- [x] AI token and cost controls — request/token reservations and application limits; actual provider pricing, billing/privacy and account budget verification pending.
- [x] Failure recovery and reconciliation — confirmed completed child can be adopted without another request; unknown outcomes require investigation.
- [x] Automation history.
- [x] Authentication and RBAC.
- [x] Database and ERD verification.
- [x] cPanel compatibility planning — runbook and queue/cron requirements documented; actual host compatibility not verified.
- [x] All buttons and functions verification — implemented controls covered by feature/API/browser evidence; this does not include absent or deferred functionality.
- [x] Responsive administrative testing.
- [x] Automated tests.
- [x] Scheduler and worker execution tests.
- [x] End-to-end automation testing — conditional research/human-review/draft flow and separate approved-publication/retention-preview paths; no fully unattended live generation-to-deletion acceptance.
- [ ] Authorized live integration testing.
- [x] Real browser testing.
- [x] Systematic debugging and bug fixing.
- [x] Full previous phase regression — recorded local/isolated suite; previous live gates remain partial.
- [x] Documentation synchronization — implemented scope and expanded-checklist limitations recorded.
- [ ] Final acceptance gate.

The unresolved items include both external/policy dependencies and implementation/evaluation gaps. They must not all be reported as credential blockers. No live flag, approval, publication or deletion was activated by this audit. Phase 13 remains unstarted.

**PHASE 12 — PARTIALLY COMPLETE**

## Phase 12 Final Execution Report (2026-12-05)

**PHASE 12 INDEPENDENT IMPLEMENTATION — COMPLETED**

**PHASE 12 — PARTIALLY COMPLETE**

| Readiness | Classification | Evidence / limitation |
|---|---|---|
| Conditional independent implementation | PASS — ISOLATED IMPLEMENTATION | Full-stack controls, real MySQL, deterministic source/AI fixtures, actual Scheduler/queues/browser |
| Isolated regression | PASS — ISOLATED IMPLEMENTATION | 152 tests/2564 assertions; 15 browser groups/65 geometry cases |
| Actual live AI/source/search/image/R2 | BLOCKED — EXTERNAL CONFIGURATION REQUIRED | No real credentials/models/approved sources; live gates remain OFF |
| Production automated publishing | DEFERRED — EXPLICITLY AUTHORIZED | Not authorized; only an exact isolated-test publication gate exists |
| Seven-day irreversible retention | BLOCKED — POLICY APPROVAL REQUIRED | Requirement retained; D09 anchor/origin/deletion semantics unresolved, dry-run and protected review only |
| Production cron/queues/host readiness | BLOCKED — EXTERNAL CONFIGURATION REQUIRED | Actual Windows isolated integration is not cPanel acceptance |
| Phase13 social execution | NOT RUN | No account/post/delivery activation |

### Scope and current workspace

Executed the supplied Phase12 conditional authorization dated by client Asia/Dhaka2026-12-05. This scope explicitly permits independent development while previous live gates remain partial; it does not authorize paid usage, provisioning, production automated publication or destructive valuable-content removal. Historical baseline was re-run: **135 passed/2404 assertions**, 36.23s. Current Laravel 13.45.0, PHP 8.5.13, MySQL 8.4.9, separate news_app_dev/news_app_test. Development now **18 applied migrations/45 physical tables** after one additive migration. Existing five approved providers/research/CMS/media/outbox infrastructure reused. No new dependency or framework. Managed pre-change hashes are baseline-hashes.json; no Git checkpoint was available.

Phases09/10/11 stay PARTIALLY COMPLETE. Earlier independent-complete statements concern their explicit conditional scopes. The broader Phase11 checklist's credibility/extraction/breaking/high-risk/adjudication/quality-evaluation gaps remain pending; no claim that missing functionality was solved through credentials or model agreement.

### Implemented architecture and states

Private existing Setting automation.control stores actual configuring actor, enable/version/mode/timezone/daily time, bounded categories/languages/sources/provider/topic and caps, with no credentials. Modes: draft_only and approved_revisions. Unavailable prerequisites produce truthful blocked/waiting states, not fake success. At most3 categories/2 languages/4 sources,1–10 run reservations per UTC day,1–2 active runs. Failed/cancelled reservations remain counted; inherited source/provider/token/concurrency limits remain authoritative.

Draft state flow: queued → researching → waiting_review → explicit authorized resume with exact current research fingerprint → ready_to_generate → generating → draft_ready. Research never manufactures human claims/findings and does not auto-resume solely because AI agrees. Every required evidence/claim/event-date/independence check is the existing ResearchService decision. Publication date freshness is now rechecked at decision time. Changed configuration pauses old runs and requires a new scope; changing only master/version preserves the scope fingerprint. Master OFF stops new stages and linked queued child jobs; already in-flight remote requests may complete. Queued children can resume by the same ID without another reservation.

Recovery distinguishes paused/blocked_dependencies/waiting_activation/needs_reconciliation/stale/failed/cancelled. Unknown AI outcomes never get an automatic expensive retry. Explicit reconciliation accepts only a recorded completed AI child, revalidates research and saves idempotently without another provider call. Failed/processing/unknown children require operator/provider investigation or a fresh explicit request. Hard-killed workers can leave stale state requiring reconciliation; no fake cancellation guarantee. Safe reasons and bounded100 transition history entries are persisted, including worker failures.

### Approved scheduling, public integration and Phase13 contract

Only manually verified, approved, scheduled exact revisions can be collected. The job captures revision ID/full-snapshot SHA256/due time, revalidates current pointer/hash, actor/verification/approval permissions, existing research fingerprints and all existing CMS/source/media guards before publishing. Changed revisions become stale; missing media rights block release. Production automated publication is unavailable: test publication additionally requires local/testing environment, exact news_app_test and config-only allow_test_publication=true. No public UI can enable this gate.

An actual synthetic approved fixture was published under that isolated gate and rendered through existing public article/search queries. Draft-only output stayed draft/pending, AI-assisted and public404. No public design/CSS was changed. Existing publication_events unique article:{id}:publish creates only the first publish event; the tested correction did not repeat initial distribution. Two concurrent PHP job handlers of the same approved correction produced the same one new applied revision, one published transition and the same one initial event. No Facebook/social delivery or Phase13 processing occurred. Phase13 can build on the verified pending-event contract only after its separate authorization/account requirements.

### Scheduler, queues, concurrency and security evidence

news:automation-tick is scheduled every minute with name/withoutOverlapping(6)/onOneServer. Daily draft identity is configuration fingerprint + local calendar date + category/language; current date only after configured time, no missed-day backfill. Approved revisions scan at most100 candidates; each tick advances at most20 runnable IDs. A named daily00:15 UTC retention command is read-only and runs only with master ON. Manual dry-run is safe with master OFF. No permanent cron, supervisor or worker was installed.

| Job | Attempts | Nominal timeout | Database visibility | Contract |
|---|---|---|---|---|
| Existing GenerateAiRun |1|110s|180s|ID-only, existing gate/reservations/after-commit |
| Existing DiscoverResearch |1|150s|210s|ID-only, existing approval/quota/after-commit |
| AdvanceAutomationRun |1|300s|360s|ID-only, ShouldBeUnique/420s, after-commit, DB state locks |

Default global queue remains sync; actual .env untouched. automation_database is optional; new .env.example entry AUTOMATION_QUEUE_CONNECTION=sync. Shared production cache is required for distributed scheduler/unique locks. Actual isolated schedule:run executed with safe testing environment propagated to its PHP subprocess, reserved1 run, queued one unique credential-free automation job, consumed real database automation/research workers and paused at waiting_review with0 jobs remaining (scheduler-queue.json/scheduler-output.txt). No live source or AI request occurred: workers used explicit Laravel HTTP fakes. Windows timeout configuration/order is verified; OS hard-timeout kill behavior and production cPanel cron supervision are NOT RUN.

Two independent reservation processes yielded one RESERVED and one AUTOMATION CONCURRENCY LIMIT. Separate two-process publication job testing yielded one published transition, same current revision and no repeated initial event (concurrency.json/publication-concurrency.json). DB control/run/article locks and existing event uniqueness complement cache job uniqueness. Security preserves encrypted DB-only keys, write-only inputs, exact provider/SSRF restrictions, source gate, human review, no-cache, active-account RBAC, CSRF, throttles, private configuration and version conflicts. No live-enable/review-bypass/delete/shell/cron expression input is accepted.

### Seven-day retention and protected deletion

The owner's eligible fully AI-generated seven-day removal requirement is retained. Actual expiry anchor and irreversible behavior remain D09 decisions; no anchor was silently approved. RetentionCase records a human origin finding for one exact current revision, requiring an actual completed generation record plus AI-assistance provenance. is_ai_assisted alone is rejected. Later revisions make that classification stale. Manual news/legal pages are excluded.

Read-only preview supports undecided/created_at/published_at/generation_completed_at scenarios,100 classifications/50 candidate articles. A proposed anchor is not policy approval. Synthetic boundary tests cover one second before seven days and exactly seven days; timing eligibility never changes the action from HOLD — POLICY NOT APPROVED. Required source evidence, editorial revisions, publication events, audits and all/shared media are preserved. Shared references use existing MediaUsageService. Protected deletion review records policy_hold and audit reason; it never deletes or expires content. Existing CMS delete now explicitly rejects automation-linked/retention-classified articles before restrictive-FK errors. Destructive retention has no executor and remains disabled; no article/media/page/publication/evidence deletion occurred outside explicitly synthetic QA cleanup.

### Automated and browser verification

Final php artisan test --log-junit storage/app/phase12/phpunit.xml: **152 executed/152 passed/0 failed/0 errors/0 skipped**, **2564 assertions**, JUnit39.646966s. Automation suite **17 tests/145 assertions**. Full previous CMS/media/auth/research/AI/schema/migration rollback/reapply included. Tests isolate news_app_test and prevent stray HTTP. Provider/source responses, model IDs, human editorial identities/findings and news content are explicitly synthetic; none is live factual accuracy evidence.

| Verification | Actual coverage |
|---|---|
| Configuration/RBAC/CSRF/versions | OFF defaults, allowlisted mode/time/scope, prohibited bypass/deletion fields, private keys not exposed, unauthorized403, stale409 |
| Daily scheduling/limits | Local timezone cutoff, one identity/day, repeated scans, capped concurrent/daily reservations, cancelled attempts counted |
| Research/draft pipeline | Real service reuse, no human-review bypass, fingerprint/freshness invalidation, unverified draft/public404, no duplicate save |
| Master/recovery | Queued child blocked after OFF, explicit same-child resume, config change pause, safe cancellation, worker history, uncertain no-retry, completed-child reconciliation |
| Publication | Exact scheduled snapshot, test-only gate, changed revision/media-rights rejection, current editorial authority, first event idempotency/public visibility |
| Retention | Explicit full-origin classification, assisted/manual exclusion, exact boundary, stale revision, read-only command, shared media/source/editorial/legal/audit protection, protected CMS delete |
| Actual integration mechanics | Real schedule:run, database --once workers/unique payload, concurrent reservation and publication job handlers |

Actual browser http://127.0.0.1:8012, Chromium159.0.8154.6: **15 workflow groups PASS**, **65 geometry cases**, four admin screens plus public article at320/360/375/390/414/430/768/820/1024/1280/1366/1440/1920px; one h1/no document overflow. Real forms/sessions/MySQL, synthetic source/AI responses and synthetic editorial records. Verified settings, human-review rejection/resume, unpublished draft, master OFF/resume/cancel, isolated approved scan/public/search visibility, explicit origin classification, seven-day preview, shared-media protection disclosure, deletion policy hold, history filtering, CSRF419 and logout. Completed-child reconciliation was feature/API-tested; no claim every negative branch was repeated in browser. Native details avoid additional popup/z-index layers. Full WCAG/pixel-match certification NOT RUN.

Browser console errors0 and unexpected network findings0. Captured screenshots were visually inspected on mobile and desktop: automation-settings-375.png/1440.png, automation-retention-375.png/1440.png, automation-draft-ready.png, automation-approved-publication.png, automation-public-article.png and automation-retention-hold.png. Browser pass preceded only worker-history, protected-delete and inherited AI-token context guard refinements/formatting; final full regression covers those changes. Layout and control wiring were unchanged; the final protected CMS delete rejection was feature-tested.

### Failures, corrections and quality

Initial automation subset:9 passed/3 failed. Two expected-state/HTTP assertions assumed queued callbacks would remain deferred inside test transactions; Laravel executed the permitted after-commit sync callbacks. Tests now explicitly isolate queue timing with Queue::fake and still run actual child services. Retention boundary fixture attempted guarded created_at mass assignment; replaced with explicit synthetic forceFill and a frozen second-precision clock. No application safeguard was weakened to fix tests. Review also corrected missing worker-history recording, explicit protected-delete feedback and rejection of an inherited manual AI token belonging to a different evidence context; API/UI/retention regressions verify both. All final checks pass.

Composer validate --strict/platform requirements/audit and npm audit exit0; no dependency changes/vulnerabilities reported by those audits. Changed PHP syntax/Pint, browser JavaScript syntax, config/routes/views compile and compiled Blade PHP lint pass; runtime caches cleared afterwards. Audits are not a complete penetration/host certification. No unresolved high-severity defect was observed in the implemented isolated scope; the live/policy/broader-prior-scope limits below remain.

QA rows, synthetic pixel and temporary login/state files removed; loopback8012 stopped. Final development counts users/articles/media/settings/providers/AI runs/research/automation/retention/publication events0; pages17/locales2. Automation master, AI/source live gates, publication and destructive retention gates all OFF/false. R2 NOT CONFIGURED. Actual .env/APP_KEY, global queue and design references untouched. Existing local services were not shut down.

See the current [consolidated dependency register](#u-consolidated-phase-0914-dependency-register).

### File modification report and reproducibility

| Action | File |
|---|---|
| CREATED | `app/Console/Commands/AutomationTickCommand.php` |
| CREATED | `app/Console/Commands/RetentionPreviewCommand.php` |
| CREATED | `app/Http/Controllers/Admin/AutomationController.php` |
| CREATED | `app/Http/Requests/Admin/AutomationConfigurationRequest.php` |
| CREATED | `app/Jobs/AdvanceAutomationRun.php` |
| CREATED | `app/Models/AutomationRun.php` |
| CREATED | `app/Models/RetentionCase.php` |
| CREATED | `app/Services/Automation/AutomationConfiguration.php` |
| CREATED | `app/Services/Automation/AutomationService.php` |
| CREATED | `app/Services/Automation/RetentionService.php` |
| CREATED | `config/automation.php` |
| CREATED | `database/migrations/2026_12_05_000114_create_automation_tracking.php` |
| CREATED | `resources/views/admin/automation/index.blade.php` |
| CREATED | `resources/views/admin/automation/nav.blade.php` |
| CREATED | `resources/views/admin/automation/retention.blade.php` |
| CREATED | `resources/views/admin/automation/settings.blade.php` |
| CREATED | `resources/views/admin/automation/show.blade.php` |
| CREATED | `tests/Browser/automation-concurrency.cjs` |
| CREATED | `tests/Browser/automation-fixtures.php` |
| CREATED | `tests/Browser/automation-publication-concurrency.cjs` |
| CREATED | `tests/Browser/automation-server.php` |
| CREATED | `tests/Browser/automation.cjs` |
| CREATED | `tests/Feature/AutomationTest.php` |
| MODIFIED | `.env.example` |
| MODIFIED | `app/Jobs/DiscoverResearch.php` |
| MODIFIED | `app/Jobs/GenerateAiRun.php` |
| MODIFIED | `app/Services/ArticleCmsService.php` |
| MODIFIED | `app/Services/Research/ResearchService.php` |
| MODIFIED | `config/queue.php` |
| MODIFIED | `docs/AI_ENGINE.md` |
| MODIFIED | `docs/API.md` |
| MODIFIED | `docs/ARCHITECTURE.md` |
| MODIFIED | `docs/BACKEND.md` |
| MODIFIED | `docs/CHANGELOG.md` |
| MODIFIED | `docs/DATABASE.md` |
| MODIFIED | `docs/DEPLOYMENT.md` |
| MODIFIED | `docs/EDITORIAL_POLICY.md` |
| MODIFIED | `docs/ERD.md` |
| MODIFIED | `docs/FRONTEND.md` |
| MODIFIED | `docs/SECURITY.md` |
| MODIFIED | `docs/TASKS.md` |
| MODIFIED | `docs/TESTING.md` |
| MODIFIED | `docs/UI_UX.md` |
| MODIFIED | `README.md` |
| MODIFIED | `resources/views/layouts/admin.blade.php` |
| MODIFIED | `routes/admin.php` |
| MODIFIED | `routes/console.php` |
| MODIFIED | `tests/bootstrap.php` |

Complete managed changes are SHA256-indexed in file-inventory.json; private QA artifacts/screenshots are listed in artifact-manifest.json. Existing documentation was synchronized without a redundant project document. Reproduce ordinary isolated QA with php artisan test. Synthetic browser/CLI helpers: automation-fixtures.php setup, loopback automation-server.php with existing Playwright via PLAYWRIGHT_MODULE, automation.cjs, scheduler-queue helper, automation-publication-concurrency.cjs, automation-concurrency.cjs, then cleanup. Never expose fixture routers or use them on valuable data.

Official references checked: [Laravel13 Scheduling](https://laravel.com/php/docs/13.x/scheduling), [Laravel13 Queues](https://laravel.com/php/docs/13.x/queues). These support implementation contracts, not cPanel/live-provider acceptance. Phase13 event-consumer execution was not started.

PHASE 12 INDEPENDENT IMPLEMENTATION — COMPLETED

PHASE 12 — PARTIALLY COMPLETE

---

## Phase 11 Final Execution Report (2026-12-04)

**PHASE 11 INDEPENDENT IMPLEMENTATION — COMPLETED**

**PHASE 11 — PARTIALLY COMPLETE**

| Readiness | Classification | Evidence / limit |
|---|---|---|
| Independent implementation | PASS — ISOLATED IMPLEMENTATION | Real application/MySQL/browser; deterministic source and AI fixtures |
| Actual public-source retrieval | NOT RUN | No real source approval configured in development; no application fetch to a public publisher |
| Live AI authentication/model/research/cross-check | BLOCKED — EXTERNAL CONFIGURATION REQUIRED | No real configured provider/model; AI_LIVE_REQUESTS_ENABLED=false |
| Paid/provider-native search, AI images and R2/CDN dependencies | DEFERRED — EXPLICITLY AUTHORIZED | Conditional owner scope retains previous live gates |
| Production/cPanel readiness | BLOCKED — EXTERNAL CONFIGURATION REQUIRED | No deployment/worker/privacy/billing verification |
| Phase 12 | NOT RUN | Not authorized or started |

### Scope and verified baseline

Executed the owner's supplied conditional authorization and enumerated independent Phase 11 requirements, using existing project governance/docs and Phase 10 code. Current runtime: Laravel 13.45.0, PHP 8.5.13, MySQL 8.4.9, dedicated news_app_dev/news_app_test. Fresh pre-change regression: **118 passed / 2189 assertions**, 31.46s. Phase 09 and Phase 10 remain PARTIALLY COMPLETE. No previously missing live gate was relabeled PASS.

The local project MySQL instance stopped after the baseline; connection-refused evidence was investigated and the existing isolated NewsAppMysql84/my.ini instance restarted on loopback3307. No new DB account/instance, external service or resource was provisioned. No Git repository is available; managed pre-change SHA256 snapshot is storage/app/phase11/baseline-hashes.json.

### Implemented workflow and evidence boundaries

1. Admin explicitly reviews publisher identity, public-feed permission and common ownership; creates/updates/disables a source. No seeded real publisher or fabricated rights approval.
2. SourceUrl enforces HTTPS/exact host; SourceTransport checks robots, resolves all addresses and pins safe public TLS requests, with no redirect/proxy/cookie/credential forwarding. A separate default-off retrieval gate prevents accidental outbound requests.
3. RSS2/Atom parser retains plain bounded excerpts/title/URL, response and normalized content hashes, approval/publisher/origin provenance, distinct publication/update/retrieval dates and warning flags. It does not fetch linked pages, enclosures or images. XML/HTML is never executable.
4. Request-local URL duplicates are unique; cross-request URL/title/content hashes and normalized CMS headlines identify candidates. CMS comparison is bounded to the latest500 translations; no fuzzy/semantic completeness guarantee. Same owner/host, copied excerpts and declared syndication cannot provide independent confirmation.
5. Human reviewers record individual claims, separate event dates, findings and exact quotations linked to evidence from that same request. Contradiction takes precedence; unsupported/missing dates/insufficient independent evidence blocks readiness. Incorrect assessments retire with audit reasons and retained evidence.
6. Optional primary/secondary advisory contracts reuse the five existing AI integrations. A secondary requires a completed current primary and a different approved provider. Strict JSON rejects fabricated claim/evidence IDs, unsafe notes and unsupported assertions. Source text remains untrusted. AI agreement is never factual verification; requested reviews that are stale/pending/failed/insufficient/contradictory prevent drafting.
7. Ready evidence can enter the existing AI draft workflow with a research fingerprint. Generation, save and existing CMS publication checklist revalidate the linked research. A separate confirmed save creates only draft/pending AI-assisted content. Existing manual verification/approval, source requirements, media checks and public exclusion remain. No production publication, social event or scheduler activation.

Review payloads include at most eight linked excerpts /49152 JSON bytes and omit internal permission/approval notes/audit metadata. Credentials remain encrypted in existing DB models; new jobs carry only IDs. No model, actual tokens, bill, source truth or live connection has been invented.

### Architecture, database, routes and operations

DiscoveryRegistry, SourceUrl, SourceTransport, FeedParser, DuplicateDetector, ResearchService and ResearchReview provide separate retrieval/normalization/decision/AI contracts. Four new Eloquent models map five new tables; claim-evidence uses a real pivot with exact-quotation/stance. Existing AiRun has a nullable restrictive research_request_id FK. Development now has **17 migrations / 43 physical tables**. No dependency added/upgraded; original public/admin design assets retained.

Fourteen /admin/research routes cover source list/create/update, research list/create/show, claim add/retire, queued cancel, AI review and draft. All reuse authenticated active-admin sessions, ai.manage, CSRF, no-cache and existing write throttles; drafting additionally requires Article-create. Source identity cannot be silently changed. Versions produce proper escaped409 conflict pages. History paginates and filters actual status; computed readiness is fresh, while stored decision records the last assessment.

DiscoverResearch tries1/timeout150; optional research_database queue visibility210/after_commit=true. Actual global and research queue defaults remain sync; no permanent service/cron was started. Actor row and consistently ordered source row locks permit one active research request per actor, including disjoint source sets. Each source has20 reservations/day in UTC, maximum4 sources/request; failed/cancelled attempts retain reservations. Each source makes bounded robots+feed requests; request timeout15s, robots64KiB, feed512KiB, maximum30 feed entries and6000 XML elements. Any source failure prevents partial evidence commit. Killed/stalled processing needs operator reconciliation; no automatic expensive retry.

### Automated/API/database verification

Final php artisan test --log-junit storage/app/phase11/phpunit.xml: **135 executed / 135 passed /0 failed /0 errors /0 skipped**, **2404 assertions**, JUnit 34.604332s. New research suite: **17 tests /191 assertions**. All application HTTP responses are explicitly synthetic fixtures with stray requests prevented. Synthetic DNS/HTTP tests inspect actual public transport options; they are not live DNS-rebinding or public-publisher acceptance.

| Coverage | Classification / result |
|---|---|
| Source forms/approval/versions/permissions/unsafe URL variants | PASS — ISOLATED IMPLEMENTATION |
| RSS2/Atom/Unicode/XXE/DTD/size/HTML injection/date separation | PASS — ISOLATED IMPLEMENTATION |
| Robots, redirects,429, bad MIME/oversize, TLS/DNS pin/proxy/header controls | PASS — ISOLATED IMPLEMENTATION |
| URL/story/content/CMS duplicates, common owner/copy/declared syndication | PASS — ISOLATED IMPLEMENTATION |
| Exact quote/cross-request/fabricated evidence, atomic rollback, event/claim decisions | PASS — ISOLATED IMPLEMENTATION |
| Contradiction precedence, retirement/version/fingerprint invalidation | PASS — ISOLATED IMPLEMENTATION |
| Primary/secondary contracts, different provider gate, advisory veto, live gate | PASS — ISOLATED IMPLEMENTATION |
| Research-to-AI-to-CMS draft/public404, later contradiction/repeat-save guard | PASS — ISOLATED IMPLEMENTATION |
| Queue replay/cancel/failure/quota/credential-free payload | PASS — ISOLATED IMPLEMENTATION |
| Full previous authentication/CMS/media/AI/schema/migration regression | PASS — ISOLATED IMPLEMENTATION |
| Actual source/AI/model/paid-search/image/R2/provider privacy/billing | NOT RUN / external dependencies below |

Two independent PHP processes against real isolated MySQL and disjoint source sets produced **one RESERVED and one RESEARCH ALREADY IN PROGRESS**, no HTTP dispatched (concurrency.json). Browser enqueued a real research_database job, inspected an ID-only payload, consumed --once --tries1 --timeout150 and observed completed evidence with0 jobs remaining. Cancelled job consumption was a no-op. Real migration rollback/reapply is included in the complete suite. No test was changed to call a live API or treat an advisory fixture as truth.

Quality: composer validate --strict, check-platform-reqs, composer audit and npm audit all exit0. Changed PHP syntax/Pint and JavaScript syntax checks pass. Blade/config cache compilation and compiled view syntax are separately checked; runtime caches cleared afterwards. Audit success is not a host penetration test or production certification.

### Real browser and responsive verification

Actual URL http://127.0.0.1:8011; Chromium 159.0.8154.6; real sessions, forms, Laravel, database, queue and persisted CMS, **synthetic feeds/AI only**. **16 workflow groups /65 geometry cases PASS**. Five research screens at320/360/375/390/414/430/768/820/1024/1280/1366/1440/1920px: one h1, no document overflow. Table scrolling stays within keyboard-reachable regions. Native details provide provenance/retirement disclosure without custom popup or z-index stacking. No new modal/popup was needed; full WCAG/pixel-match certification NOT RUN.

Verified guest/login/logout, two real source approval forms/update, retrieval and safe excerpt display, add/remove evidence links/exact quote/event date, primary plus different-provider secondary advisory results, unpublished AI draft saved in real CMS/public404, contradictory evidence drafting lock, claim retirement/stale review invalidation, queue cancellation and database worker, history status/filter, source deactivation and CSRF419. Console errors0, unexpected network findings0. Screenshots were captured and desktop/mobile review screenshots visually inspected: research-review-375.png, research-review-1440.png, research-sources-375.png, research-sources-1440.png, research-contradiction.png, research-cms-draft.png in storage/app/phase11. research-failure.png is intermediate diagnostic evidence, not a final pass.

Browser verification preceded only final internal review-payload privacy allowlisting, credential-query rejection, conservative robots query/encoding matching and formatting; final full API/CMS regression covers that change. No UI behavior changed after the browser pass; the final full regression covers all final security changes. All temporary QA rows and credential/login/state files removed; QA server8011 stopped. Existing local MySQL remains available; no permanent worker added. Final dev counts: users/articles/media/settings/providers/runs/research sources/requests/evidence/claims0; pages17/locales2. Actual .env/APP_KEY untouched; application outbound AI/retrieval flags remain false and R2 NOT CONFIGURED.

### Failed checks, root causes and fixes

| Failed/intermediate check | Root cause | Secure resolution / retest |
|---|---|---|
| PHPUnit loader | Helper named run collided with final PHPUnit method | Rename researchRun; full suite PASS |
| Local DB connection refused | Existing isolated MySQL process was stopped | Restart existing configured instance; current preflight and tests PASS |
| Migration identifier1059 | Automatic pivot unique name exceeded MySQL64 characters | Explicit short unique name; removed only five verified-empty partial new tables; reapply/rollback PASS |
| Interleaved test schema errors | Two fixture test commands overlapped after initial failure | Serialized remaining test processes against isolated DB; no production/development reset |
| Source stale form500 | Existing domain conflict handler handled JSON only | Escaped HTML409 view; version test PASS |
| Shared-address SSRF case | PHP's filter alone permits shared100.64 range | Explicit shared/transition/documentation exclusions; source and existing AI regression PASS |
| Queued cancellation null version | New Eloquent record had not reloaded DB defaults | Refresh returned request; version/cancel tests PASS |
| Repeat Save Draft bypassed changed research | Existing idempotent-return path preceded new research guard | Revalidate before existing-article return; later-contradiction test PASS |
| Browser contradiction showed insufficiency | Stale advisory check ran before active human contradiction | Contradiction-first decision precedence; final browser PASS |
| Browser retirement locator timeout | Native details hides button until disclosure | Test opens correct details first; controls unchanged; final browser PASS |
| Internal notes in potential AI context | Overbroad provenance JSON included approval notes | Allowlist public publisher/origin fields; final privacy assertion/full regression PASS |

Final source review additionally rejects common credential-bearing query parameters and conservatively matches robots query/percent-encoded paths and the bot product/version. These restrictions are covered by the final regression.

No failing check was hidden and no security/editorial requirement was weakened. No unresolved high-severity defect was observed in the implemented isolated scope; external/live/production limitations remain explicit.

### Consolidated outstanding dependency register — Phases09,10,11

Historical Phase 11 snapshot. See the [current Phase 09–14 dependency register](#u-consolidated-phase-0914-dependency-register) for current status.

| Phase / requirement | Classification | Required configuration/action |
|---|---|---|
|09 private/public R2 and CDN/custom domain | BLOCKED — EXTERNAL CONFIGURATION REQUIRED | Owner-approved account credentials, isolated private/public buckets, HTTPS domain and actual secure lifecycle/CDN checks |
|10 real text models/default/capabilities | BLOCKED — EXTERNAL CONFIGURATION REQUIRED | Configure encrypted DB keys and exact account-supported models; authorize bounded live probe/default selection; verify actual capabilities |
|10,11 AI usage, billing and privacy | BLOCKED — EXTERNAL CONFIGURATION REQUIRED | Owner-approved pricing/budget/account controls, data/retention terms and actual provider-reported usage; no price or zero-retention assumption |
|10 approved fallback | DEFERRED — EXPLICITLY AUTHORIZED | Automatic fallback/retry stay off until explicit named strategy approval |
|10,11 actual AI image generation | DEFERRED — EXPLICITLY AUTHORIZED | Named image provider/model/rights/cost scope plus live private R2 ingest acceptance |
|11 real public feed acceptance | NOT RUN | Approve actual publisher identity/ownership/terms in registry, authorize/enable retrieval and run bounded real-source checks; current sources0 |
|11 live primary research and secondary cross-check | BLOCKED — EXTERNAL CONFIGURATION REQUIRED | Verified real models, separate approved providers and bounded live authorization; AI agreement still not evidence |
|11 paid search/provider-native search tools | DEFERRED — EXPLICITLY AUTHORIZED | Actual service/capability/permission/pricing/security approval; no provider search tool enabled |
|09–11 production cPanel/TLS/queues | BLOCKED — EXTERNAL CONFIGURATION REQUIRED | Authorized host inspection, compatible PHP/extensions, queue supervision/timeouts, backup/deployment/live acceptance |
|11 source credibility/semantic identity/factual certainty | NOT APPLICABLE as an automatic guarantee | Human independent review remains mandatory; bounded exact heuristics are explicitly limited |
|12 automatic publishing/scheduler | NOT RUN | Separate authorized master scope; never started by this phase |

### File changes and reproducibility

| Action | File |
|---|---|
| CREATED | `app/Http/Controllers/Admin/ResearchController.php` |
| CREATED | `app/Http/Requests/Admin/Research/ClaimRequest.php` |
| CREATED | `app/Http/Requests/Admin/Research/RunRequest.php` |
| CREATED | `app/Http/Requests/Admin/Research/SourceRequest.php` |
| CREATED | `app/Jobs/DiscoverResearch.php` |
| CREATED | `app/Models/ResearchClaim.php` |
| CREATED | `app/Models/ResearchEvidence.php` |
| CREATED | `app/Models/ResearchRequest.php` |
| CREATED | `app/Models/ResearchSource.php` |
| CREATED | `app/Services/Research/DiscoveryRegistry.php` |
| CREATED | `app/Services/Research/DuplicateDetector.php` |
| CREATED | `app/Services/Research/FeedParser.php` |
| CREATED | `app/Services/Research/ResearchReview.php` |
| CREATED | `app/Services/Research/ResearchService.php` |
| CREATED | `app/Services/Research/SourceTransport.php` |
| CREATED | `app/Services/Research/SourceUrl.php` |
| CREATED | `config/research.php` |
| CREATED | `database/migrations/2026_12_04_000113_create_research_tables.php` |
| CREATED | `resources/views/admin/research/create.blade.php` |
| CREATED | `resources/views/admin/research/index.blade.php` |
| CREATED | `resources/views/admin/research/link.blade.php` |
| CREATED | `resources/views/admin/research/nav.blade.php` |
| CREATED | `resources/views/admin/research/show.blade.php` |
| CREATED | `resources/views/admin/research/source-form.blade.php` |
| CREATED | `resources/views/admin/research/sources.blade.php` |
| CREATED | `resources/views/errors/409.blade.php` |
| CREATED | `tests/Browser/research-concurrency.cjs` |
| CREATED | `tests/Browser/research-fixtures.php` |
| CREATED | `tests/Browser/research-http.php` |
| CREATED | `tests/Browser/research-server.php` |
| CREATED | `tests/Browser/research.cjs` |
| CREATED | `tests/Feature/ResearchTest.php` |
| MODIFIED | `.env.example` |
| MODIFIED | `app/Models/AiRun.php` |
| MODIFIED | `app/Services/Ai/AiEngine.php` |
| MODIFIED | `app/Services/Ai/AiTransport.php` |
| MODIFIED | `app/Services/ArticleCmsService.php` |
| MODIFIED | `bootstrap/app.php` |
| MODIFIED | `config/queue.php` |
| MODIFIED | `docs/AI_ENGINE.md` |
| MODIFIED | `docs/API.md` |
| MODIFIED | `docs/ARCHITECTURE.md` |
| MODIFIED | `docs/BACKEND.md` |
| MODIFIED | `docs/CHANGELOG.md` |
| MODIFIED | `docs/DATABASE.md` |
| MODIFIED | `docs/EDITORIAL_POLICY.md` |
| MODIFIED | `docs/ERD.md` |
| MODIFIED | `docs/SECURITY.md` |
| MODIFIED | `docs/TASKS.md` |
| MODIFIED | `docs/TESTING.md` |
| MODIFIED | `README.md` |
| MODIFIED | `resources/views/admin/ai/run.blade.php` |
| MODIFIED | `resources/views/layouts/admin.blade.php` |
| MODIFIED | `routes/admin.php` |
| MODIFIED | `tests/bootstrap.php` |

Managed source/doc changes are SHA256-indexed in file-inventory.json; private QA artifacts and screenshots are enumerated in artifact-manifest.json. Source .env, dependency locks and original public design unchanged. Reproduce ordinary isolated QA: php artisan test. Browser helpers: research-fixtures.php setup, loopback research-server.php, existing Playwright via PLAYWRIGHT_MODULE, research.cjs, research-concurrency.cjs, then cleanup. Never expose fixture routers or run these against valuable databases. No new dependency or redundant project document was created; current sections were added to the eleven requested existing docs plus README.

Official technical references consulted: [RSS2 specification](https://www.rssboard.org/rss-specification), [Atom RFC4287](https://www.rfc-editor.org/info/rfc4287/), [PHP XML constants](https://www.php.net/manual/en/libxml.constants.php), [DOMDocument](https://www.php.net/manual/en/class.domdocument.php), [entity-loader security](https://www.php.net/libxml_disable_entity_loader). Existing five-provider adapters follow Phase10's documented contracts; no fresh live provider certification is inferred.

PHASE 11 INDEPENDENT IMPLEMENTATION — COMPLETED

PHASE 11 — PARTIALLY COMPLETE

---

## Phase 10 Final Execution Report (2026-12-04)

**PHASE 10 — PARTIALLY COMPLETE.** Independent text/configuration implementation and isolated QA pass. **LIVE INTEGRATION — BLOCKED: CREDENTIALS NOT CONFIGURED.** No live or paid API request was authorized or executed. AI images/R2-dependent work remains explicitly pending. This report supersedes earlier current-status paragraphs; prior phase reports remain historical.

### A. Phase Summary

Workspace E:\news new; Laravel 13.45.0, PHP 8.5.13, MySQL 8.4.9; development database news_app_dev and separate news_app_test. Previous Phase 01–08 implementation and Phase 09 library were revalidated; Phase 09 live R2/CDN remains NOT CONFIGURED. Baseline this phase: 105 passing tests / 1895 assertions. Existing README, project contracts, AI/editorial/schema/security/UI docs and prior reports were inspected. No application rebuild or stack change.

The owner explicitly approved OpenAI, Anthropic, Gemini, xAI and Perplexity text/configuration work while R2/CDN remains pending. This is a conditional scope exception for independent work, not a claim that Phase 09 passed. “Etc” is not interpreted as approving arbitrary unnamed providers/hosts. Actual model selection, privacy/billing and live generation require subsequent real owner configuration/authorization. No Phase 11 work was started.

### B. AI Provider Integration Report

| Provider | Adapter status | Configured | Live verified | Limitation |
|---|---|---|---|---|
| OpenAI | Text protocol/discovery/configuration implemented; deterministic fixtures PASS | No real DB credential/model configured | NOT RUN | Model availability/account/capability/billing unverified |
| Anthropic Claude | Text protocol/discovery/configuration implemented; deterministic fixtures PASS | No real DB credential/model configured | NOT RUN | Model availability/account/capability/billing unverified |
| Google Gemini | Text protocol/discovery/configuration implemented; deterministic fixtures PASS | No real DB credential/model configured | NOT RUN | Model availability/account/capability/billing unverified |
| xAI Grok | Text protocol/discovery/configuration implemented; deterministic fixtures PASS | No real DB credential/model configured | NOT RUN | Model availability/account/capability/billing unverified |
| Perplexity | Text protocol/discovery/configuration implemented; deterministic fixtures PASS | No real DB credential/model configured | NOT RUN | Model availability/account/capability/billing unverified |

ProviderAdapter keeps a common internal result but distinct wire mappings. OpenAI/xAI use Responses; Anthropic Messages uses the documented 2026-10-21 contract; Gemini uses generateContent; Perplexity uses canonical /v1/agent with tools/search disabled. Unknown providers/custom endpoints are rejected. No consumer-session cookies, extra SDK, model marketplace or autonomous tool executor exists.

### C. Model Capability Report

| Provider | Actual configured model | Text | Native structured output | Image | Verified |
|---|---|---|---|---|---|
| OpenAI | None | Protocol implemented | Request mapping fixture-tested; model-specific support unverified | Deferred | No live capability verified |
| Anthropic | None | Protocol implemented | Request mapping fixture-tested; model-specific support unverified | Not implemented | No live capability verified |
| Gemini | None | Protocol implemented | Request mapping fixture-tested; model-specific support unverified | Deferred | No live capability verified |
| xAI | None | Protocol implemented | Request mapping fixture-tested; model-specific support unverified | Deferred | No live capability verified |
| Perplexity | None | Agent text protocol implemented | Native mode rejected; strict local JSON validation used | Not implemented | No live capability verified |

Synthetic model identifiers used by tests are not real-model recommendations or verified account access. Bounded first-page discovery (up to 200 identifiers) and manual owner-controlled entry are implemented; no latest model is guessed or auto-selected. Discovery does not establish capabilities. A minimal valid JSON probe is required before text generation/default assignment; configuration changes invalidate its fingerprint. Test-only verification never becomes CONNECTED in production. Runs distinguish requested model from provider-reported model; no response means reported model is unavailable.

### D. Credential Security Report

| Control | Expected behavior | Actual result | Status |
|---|---|---|---|
| At-rest protection | Laravel encryption, no plaintext row | Existing encrypted:array cast verified against MySQL ciphertext | PASS, synthetic key |
| Browser/serialization | Saved key never returned | Hidden attribute, empty password field, no secret HTML/JSON/flash | PASS |
| Replacement | Blank preserves; nonempty replaces | Real form + automated encrypted persistence checks | PASS |
| Credential source | Unambiguous precedence | Encrypted DB only; no implicit environment-key fallback | IMPLEMENTED |
| Jobs/logs/errors | No key in job payload or provider failure output | Real database job payload inspected; sanitized categories/history | PASS, isolated |
| Permission/CSRF | Existing administrative controls retained | ai.manage; article-create for generation/save; 403/419 probes | PASS |
| APP_KEY | Preserve existing key | No key regeneration or .env edit | PRESERVED |
| Live/account privacy | Actual account settings verified | Credentials and account configuration unavailable | PENDING |

AI_LIVE_REQUESTS_ENABLED defaults false. Provider configuration saves without making a request. Keys are decrypted only for an explicit execution; exceptions are rethrown as safe categories without their original secret-bearing chain. Exact official HTTPS endpoints are required; real transport validates public DNS/IP records, pins a public address for TLS, disables redirect/proxy forwarding and bounds response/time. Custom/self-hosted endpoints remain unapproved. No zero-retention promise follows from store=false; real provider privacy/account review remains pending.

### E. AI Generation Report

| Operation | Provider | Actual model | Result | Verification |
|---|---|---|---|---|
| Text connection probe | All five protocol fixtures | synthetic-text-model / synthetic-model-v1, fixture only | Minimal JSON validated; TEST ONLY — VERIFIED | Deterministic HTTP fake + browser |
| Model discovery | All five protocol fixtures | Not applicable to a generated response | Returned bounded identifiers stored | Fake response + actual UI/MySQL |
| Draft output normalization | All five | Synthetic fixture model only | Valid unverified result, supplied source references | Automated tests |
| Manual generation and result review | Browser OpenAI fixture | Synthetic fixture model only | Readable headline/body/claims/unresolved notes/metadata | Chromium actual form flow |
| Source-free generation | Browser/automated fixture | Synthetic fixture only | insufficient_evidence; article save refused | PASS |
| Invalid/refused/truncated/unsafe result | Protocol fixtures | Unavailable or fixture-reported | Failed history; no article | PASS |
| Live text generation | None | None | NOT RUN; no request sent | BLOCKED |

The application sends only bounded supplied material; no source URL is fetched. Native schema is optional per configured model, while local JSON validation is mandatory in every case. Temperature/latest model/tool capabilities are not guessed. Additional editorial preferences cannot remove mandatory policy. Automatic retries/fallback are off; uncertain timeouts require provider-side review before a fresh explicit request.

### F. Editorial and Source-Evidence Report

Mandatory prompt version news-evidence-v1 separates trusted evidence/security/publication rules from untrusted source data and preferences. The model has no tool/search/shell/SQL/credentials/publication capability. Response validation rejects unknown fields, invalid JSON, wrong locale/category/type/length, fabricated source IDs/URLs, HTML/script payloads and incomplete/refused/empty responses. A valid structure still does not establish factual truth; the system does not claim complete semantic fact-checking or universal prompt-injection prevention.

Sources receive server-assigned IDs and retain actual supplied URL/organization/review time/excerpt. Generated claims must reference that supplied set. Unresolved notes and provenance persist in the first existing article revision. AI sources are recorded as secondary/unverified with no invented corroboration note; manual editors must establish primary/official evidence and existing verification/publication gates. Insufficient evidence does not produce an article. English/Bengali Unicode and locale handling passed synthetic tests, not live translation-quality evaluation. No retention deletion, independent news discovery or automated corroboration was activated.

### G. CMS Integration Report

| Operation | Database persistence | Draft status | Public exclusion |
|---|---|---|---|
| Generate result | Existing AiRun; encrypted input, validated result/usage | Unverified result, no automatic article | No public endpoint |
| Save Unpublished Draft | Existing ArticleCmsService, translation/source/revision; run/article link | draft + pending verification; is_ai_assisted and disclosure set | News URL 404; home/search exclude draft |
| Repeat Save | Row-locked run points to existing article | No duplicate draft | Still unpublished |
| Manual CMS edit | Existing editor and permissions | Existing editorial lifecycle required | Existing visibility queries preserved |
| Failed/insufficient result | Safe history only | No article created | No public exposure |

No existing published article is overwritten. Suggested SEO metadata uses the existing translation fields and indexing starts disabled. No direct AI Publish button, publication event or social distribution is created by generation/saving. No sitemap output was newly implemented; no sitemap verification is claimed beyond the existing scope.

### H. AI Image and R2 Integration Report

No AI image was generated, downloaded, stored or associated. Owner confirmation explicitly kept image/R2-dependent work pending while authorizing text/configuration work. The Phase 09 media services remain the required future ingest boundary; no parallel storage system or fabricated R2 URL was introduced. Image-generation request fields are prohibited in this text flow and no nonfunctional Generate Image control is shown. Actual image provider/model approval, provenance/disclosure, output validation and end-to-end private R2 persistence remain pending acceptance. Phase 09 media failure/privacy/regression tests continue in the full suite; they are not evidence of a completed AI-image integration.

### I. Usage and Cost Report

| Metric | Actual value | Measurement source | Limitation |
|---|---|---|---|
| Live provider calls during this phase | 0 | Live gate disabled; no keys; isolated Http fakes/stray-request guard | No real model/account result |
| Actual live tokens/billing | Unavailable | No live API response | Not invented as zero tokens or free usage |
| Browser fixture usage | 17 input / 29 output counters | Explicit synthetic response | NOT provider-confirmed live usage |
| Missing usage | null / Not reported | Fixture test and history UI | No inferred token counts |
| Request/response caps | Eight excerpts, 32KB input; 256KiB response; configurable 256–8000 output cap | Actual config/validators/transport | Some providers charge additional reasoning tokens |
| Reservation/concurrency | One winner / one DAILY REQUEST LIMIT rejection | Two independent PHP processes + real isolated MySQL | Application limits, not an invoice reservation |
| Cost estimates/pricing | Not calculated | No owner-approved real model/pricing/budget | No guessed price/free tier or exact-spend guarantee |

Daily provider request count and estimated token reservations lock the provider row. Cancelled/failed attempts retain reservations. Prompt/schema overhead is included, but hidden reasoning/provider behavior can exceed estimated units. Native request-count/output caps and provider-account billing limits must be used together for live cost control. No credits, account upgrades or paid infrastructure were activated.

### J. Automated Test Report

Full php artisan test --log-junit storage/app/phase10/phpunit.xml: **118 executed / 118 passed / 0 failed / 0 errors / 0 skipped**, **2189 assertions**; CLI 27.63s, JUnit 27.514031s. AI suite: **13 tests / 282 assertions**, with prior CMS/media/auth/database tests included. All provider API tests use synthetic responses and prevent stray HTTP calls. No live tests were silently converted to successful mocks.

| Requirement IDs | Actual coverage | Status |
|---|---|---|
| T01–T14 | RBAC/config/create/update/encryption/masking/replacement/unknown/disabled provider; exact endpoints/public IP guards/no redirects | PASS, isolated; custom hosts rejected |
| T15–T19 | Valid minimal probe/error/model gate/discovery/default UI | PASS using fakes; actual model capability pending |
| T20 | Cross-provider fallback | Disabled by policy; execution NOT APPLICABLE |
| T21–T37 | Provider mapping, strict schema, malformed/refused/empty/truncated output, timeout/429/quota/no retry, immutable policy, source references/URLs, unresolved claims | PASS, deterministic; no semantic truth guarantee |
| T38–T43 | Draft persistence/public exclusion/permissions/headline/summary/SEO/Unicode/locale | PASS |
| T44–T47 | AI image capability/output/R2/private generated image | DEFERRED by owner; live R2/provider scope pending |
| T48–T50 | Real run state, duplicate request/job execution guard, cancel, credential-free job | PASS; actual database queue --once also completed |
| T51–T54 | Usage/null handling, request/token/concurrency reservation and independent-process quota | PASS for implemented application limits; exact currency budget unverified |
| T55–T60 | History permission/secrets/HTML/CSRF/mass assignment/transactions | PASS |
| T61 | New AI-image storage recovery | DEFERRED; existing media storage recovery regression PASS |
| T62–T64 | Live connection/text/image | BLOCKED; credentials and live authorization unavailable |
| T65–T68 | Real browser config/generation/result/CMS/13 widths/buttons | PASS with explicit isolated HTTP fixtures |
| T69–T70 | Previous CMS/media/full regression | PASS |

An actual ai_database job was enqueued and consumed by queue:work --once --tries=1 --timeout=110 with isolated HTTP fakes: completed, zero remaining AI jobs, credential-free payload. Normal job tries=1; visibility timeout 180 exceeds job timeout 110. No permanent worker/cron was started. Fully killed/stalled processing outcomes require operator reconciliation before repeating; no false cancellation or automatic expensive retry is claimed.

Quality: composer validate --strict, check-platform-reqs, audit and npm audit all exit 0; no dependency added/upgraded. Changed PHP source syntax and Pint checks pass; Blade/config cache compile pass and caches were cleared. Modified JavaScript/browser scripts pass node --check. Prior migration rollback failure and intermediate unit/browser/Pint failures were diagnosed and corrected, not suppressed.

### K. Browser Verification Report

Actual workflow URL http://127.0.0.1:8010; Chromium 159.0.8154.6; actual Laravel forms/sessions/MySQL, isolated PHP HTTP response fixtures (no real AI). **14 workflow groups PASS**, **65 geometry cases** across provider list/configuration, generation form, history and result at 320/360/375/390/414/430/768/820/1024/1280/1366/1440/1920px. One h1 and no document overflow were asserted. Provider tables scroll inside a keyboard-reachable region. Captured desktop/mobile/result screenshots were opened and visually inspected; no redesign or pixel-match certification is claimed.

Verified guest redirect/login, five provider creates and write-only keys, model refresh/probe with TEST ONLY labels, default assignment, credential replacement/reset verification, source add/remove, duplicate request reuse, readable result/usage, Save Unpublished Draft into the real CMS, public 404/search exclusion, insufficient evidence, invalid JSON failure, deactivation and CSRF 419. Console errors 0; unexpected browser network findings 0. APIRequestContext intentional probes are asserted separately. Prerequisite smoke also verified existing port 8000 home at 320/1440, health and guest admin redirect; no temporary owner was created in development.

Actual screenshots: `storage/app/phase10/ai-providers-desktop.png`, `storage/app/phase10/ai-generation-result.png`, `storage/app/phase10/ai-cms-unpublished-draft.png`, `storage/app/phase10/ai-invalid-response.png`, `storage/app/phase10/ai-providers-375.png`, `storage/app/phase10/ai-configuration-375.png`, `storage/app/phase10/ai-providers-1440.png`, `storage/app/phase10/ai-configuration-1440.png`. Earlier ai-failure.png is diagnostic evidence, not a final PASS screenshot. Final UI additionally labels requested vs reported models separately; render/regression tests verify those fields. Evidence: browser-results.json, browser-db-state.json, qa-http.jsonl, concurrency.json, queue.json, cleanup.json, preflight.json, phpunit.xml and quality.json. QA server is stopped and login/state files removed. Browser controls used mocks; no live API/private source was tested.

### L. Bug Fixing Report

| Defect | Root cause | Applied fix | Retest |
|---|---|---|---|
| Test loader fatal | Helper name collided with final PHPUnit output method | Rename helper | AI suite loads/passes |
| Wrong repeated fake response | Laravel fake callbacks accumulated | Single controlled per-host fixture callback | Five protocols/error fixtures PASS |
| Blade parse error | Adjacent directives/literal text prevented compilation | Separate directives correctly | Actual render and compiled PHP lint PASS |
| Browser action 409 / generation schema error | Form numeric strings compared/encoded as unnormalized types | Integer version/category normalization; explicit source time replacement | Browser + HTTP/unit regression PASS |
| MySQL down migration failed | Composite index substituted the implicit FK index | Restore single-column FK index before composite drop | Real rollback/reapply PASS |
| Requested model looked reported | Pending/model-list runs reused selected identifier | Store requested in encrypted input and reported model only from response | New metadata assertions PASS |
| Technical result JSON in review flow | Initial view exposed internal schema | Readable copy/claims/unresolved/sources/metadata and usage labels | Final browser result review PASS |
| Style check after late assertions | New test code needed formatting | Pint on changed sources | Final Pint PASS |

No access/output constraints were weakened to force tests green. Intermediate full run was 113 passed / 1 migration failure before correction; final full suite above supersedes it. No unresolved blocking defect was observed in the implemented text scope; live/provider/host uncertainty remains explicitly pending.

### M. Database and Dependency Report

One additive migration extends existing provider/run tables; **16 applied migrations / 38 physical tables**. Added provider lock version; run actor FK/task/reported model/encrypted request/validated result/token reservation/index. No duplicate article/provider/model table, plaintext credential, binary image or external SDK. Model/capability declarations and discovered identifiers remain in existing settings_json. Native Laravel queue uses existing jobs table.

Dev counts: providers/runs/users/articles/media/settings 0; pages 17; locales 2. QA cleanup: zero fixture users/providers/runs/articles; temporary credentials removed. .env/APP_KEY and installed dependency versions remain unchanged. Composer/npm audits report no vulnerabilities, which is not a complete penetration/host security audit. cPanel PHP/runtime/TLS/worker requirements remain unverified.

### N. File Modification Report

| Action | Managed file |
|---|---|
| CREATED | `app/Exceptions/AiOperationException.php` |
| CREATED | `app/Http/Controllers/Admin/AiEngineController.php` |
| CREATED | `app/Http/Requests/Admin/Ai/GenerateDraftRequest.php` |
| CREATED | `app/Http/Requests/Admin/Ai/SaveProviderRequest.php` |
| CREATED | `app/Jobs/GenerateAiRun.php` |
| CREATED | `app/Services/Ai/AiEngine.php` |
| CREATED | `app/Services/Ai/AiTransport.php` |
| CREATED | `app/Services/Ai/EditorialOutput.php` |
| CREATED | `app/Services/Ai/ProviderAdapter.php` |
| CREATED | `app/Services/Ai/ProviderConfiguration.php` |
| CREATED | `app/Services/Ai/ProviderRegistry.php` |
| CREATED | `config/ai.php` |
| CREATED | `database/migrations/2026_12_04_000112_extend_ai_engine_tracking.php` |
| CREATED | `resources/views/admin/ai/generate.blade.php` |
| CREATED | `resources/views/admin/ai/history.blade.php` |
| CREATED | `resources/views/admin/ai/nav.blade.php` |
| CREATED | `resources/views/admin/ai/provider-edit.blade.php` |
| CREATED | `resources/views/admin/ai/providers.blade.php` |
| CREATED | `resources/views/admin/ai/run.blade.php` |
| CREATED | `resources/views/admin/ai/source.blade.php` |
| CREATED | `resources/views/admin/ai/usage.blade.php` |
| CREATED | `tests/Browser/ai-concurrency.cjs` |
| CREATED | `tests/Browser/ai-fixtures.php` |
| CREATED | `tests/Browser/ai-server.php` |
| CREATED | `tests/Browser/ai.cjs` |
| CREATED | `tests/Feature/AiEngineTest.php` |
| MODIFIED | `.env.example` |
| MODIFIED | `app/Models/AiProvider.php` |
| MODIFIED | `app/Models/AiRun.php` |
| MODIFIED | `bootstrap/app.php` |
| MODIFIED | `config/queue.php` |
| MODIFIED | `docs/AI_ENGINE.md` |
| MODIFIED | `docs/API.md` |
| MODIFIED | `docs/ARCHITECTURE.md` |
| MODIFIED | `docs/BACKEND.md` |
| MODIFIED | `docs/CHANGELOG.md` |
| MODIFIED | `docs/DATABASE.md` |
| MODIFIED | `docs/DEPLOYMENT.md` |
| MODIFIED | `docs/EDITORIAL_POLICY.md` |
| MODIFIED | `docs/ERD.md` |
| MODIFIED | `docs/FRONTEND.md` |
| MODIFIED | `docs/PERFORMANCE.md` |
| MODIFIED | `docs/SEARCH_OPTIMIZATION.md` |
| MODIFIED | `docs/SECURITY.md` |
| MODIFIED | `docs/SEO.md` |
| MODIFIED | `docs/TASKS.md` |
| MODIFIED | `docs/TECH_STACK.md` |
| MODIFIED | `docs/TESTING.md` |
| MODIFIED | `docs/UI_UX.md` |
| MODIFIED | `public/assets/css/admin-foundation.css` |
| MODIFIED | `public/assets/js/admin-foundation.js` |
| MODIFIED | `README.md` |
| MODIFIED | `resources/views/layouts/admin.blade.php` |
| MODIFIED | `routes/admin.php` |
| MODIFIED | `tests/bootstrap.php` |

All managed additions/modifications above compare against the pre-Phase 10 SHA256 snapshot. No managed source was renamed/deleted. Normal compiled views/logs/test caches are runtime outputs. Private audit scripts, screenshots, reports and metadata under storage/app/phase10 are enumerated in artifact-manifest.json; secrets are excluded. Exact file hashes are in file-inventory.json. No real credential or production data was committed.

### O. Pending Decisions and Requirements

| Requirement | Why pending | Responsible phase | Required action |
|---|---|---|---|
| Actual provider keys/models/account access | None configured; no paid/live call authorized | Phase 10 / owner | Configure encrypted key and approved model; authorize bounded minimal live tests |
| Actual model capability/privacy/billing | Fixture success is not account/model verification | Phase 10 / owner | Check official model limits/account retention and pricing, then verify actual operation/usage |
| Live AI images/private R2 chain | Explicitly deferred; R2 still NOT CONFIGURED | Phase 09/10 / owner | Approve image scope/model and complete real private/public media acceptance first |
| Extra “etc” providers/custom endpoints | No concrete host/protocol approval | Owner / authorized extension | Name provider/host and verify its official API before adding |
| Fallback/currency budget policy | Privacy transfer/pricing and spending approval absent | Owner / Phase 10 live acceptance | Keep fallback off; establish actual provider-side spend controls |
| cPanel/worker/key recovery | Host not inspected; no live deployment | D03 / Phase 22 | Verify compatible PHP/cURL/DNS/TLS, queue lifecycle and protected APP_KEY backups |
| Independent discovery/verification | Assigned future scope | Phase 11 | Separate authorized prompt, authentic source access and evaluation plan |

### P. Final Acceptance Gate

| Criterion | Status | Evidence |
|---|---|---|
| Approved five-provider architecture/configuration | PASS, isolated | Real DB/UI, provider-specific fixtures, no new framework |
| Credentials/endpoint/RBAC/output boundaries | PASS for implemented controls | Encryption/flash/secret/IP/redirect/schema/injection tests |
| Live provider/model availability/capabilities | BLOCKED | No configured credentials or external request |
| Unpublished CMS integration/public exclusion | PASS, isolated | Existing CMS service/revisions + actual browser/public 404 |
| Queue/idempotency/request reservations | PASS, isolated | Row locks, database --once worker, two PHP processes |
| AI image/R2 integration | DEFERRED / NOT ACCEPTED | Owner conditional scope; no generated output/storage claim |
| Regression/browser/docs | PASS | 118/2189, 14 browser groups, 65 geometry rows, synchronized docs |
| Full Phase 10 completion | NOT ACCEPTED | Mandatory actual live/provider/image dependencies remain |

### Q. Phase 11 Readiness

The implemented contracts can accept bounded authentic source records and preserve claims, provenance and unresolved information for a later discovery/verification system. They are not an independent fact-checker, real provider certification or automatic publication engine. Actual selected models/account/privacy and media dependencies remain unverified. Phase 11 was not started; there is no claim of complete live readiness. A separately authorized Phase 11 scope must retain the editorial and no-tool boundaries.

Official references checked during implementation: [Laravel HTTP](https://laravel.com/docs/13.x/http-client), [encryption](https://laravel.com/docs/13.x/encryption), [queues](https://laravel.com/docs/13.x/queues); [OpenAI Responses](https://developers.openai.com/api/reference/resources/responses/methods/create), [structured outputs](https://developers.openai.com/api/docs/guides/structured-outputs); [Anthropic current Messages](https://platform.claude.com/docs/en/api/http/messages/create), [structured output](https://platform.claude.com/docs/en/build-with-claude/structured-outputs); [Gemini generateContent](https://ai.google.dev/api/generate-content), [models](https://ai.google.dev/api/models); [xAI Responses](https://docs.grok.com/developers/rest-api-reference/inference/responses.md), [models](https://docs.grok.com/developers/rest-api-reference/inference/models.md); [Perplexity Agent](https://docs.perplexity.ai/api-reference/agent-post), [compatibility and model listing](https://docs.perplexity.ai/docs/agent-api/openai-compatibility). These document contracts; they do not verify the owner's account/model/price/privacy settings.

Reproduce isolated tests with php artisan test. Browser helpers use tests/Browser/ai-server.php on port 8010, ai-fixtures.php setup/cleanup, existing Playwright via PLAYWRIGHT_MODULE, ai.cjs and ai-concurrency.cjs. QA is never a production API/provider mode. Do not run fixture helpers against valuable data or expose the test router. No background QA service is left running.

PHASE 10 — PARTIALLY COMPLETE


---

## Phase 09 Final Execution Report (2026-12-04)

**Acceptance: PHASE 09 — PARTIALLY COMPLETE.** Implementation and isolated local QA are complete within the authorized scope; actual R2/private-public/CDN acceptance is pending missing owner configuration. Local storage is explicitly LOCAL TEST ONLY and never CONNECTED. Earlier execution records below are retained as history.

### A. Phase Summary

Workspace: E:\news new. Read root README, all 24 docs and available Phase 00–08 reports; revalidated Laravel 13.45.0 / PHP 8.5.13 / MySQL 8.4.9, existing auth/RBAC, Phase 05 design lock, Phase 06 public frontend, Phase 07 settings and Phase 08 CMS. Baseline was 88 tests / 1562 assertions and 14 applied migrations; current development is 15 migrations / 38 tables. Existing real .env/default filesystem and design references were not edited. No unrelated project assumptions, replacement stack, production deployment, paid service, DNS/bucket provisioning or Phase 10 work.

Current development R2 state is **NOT CONFIGURED**. Missing: private S3 access key/secret/bucket/endpoint, separate public bucket and approved HTTPS public domain. Owner account ID and private-public access attestations also need real configuration. The prompt explicitly permits independent implementation/testing while live configuration is unavailable. Existing legal/role/retention/hosting decisions D03/D04/D09 retain their actual pending definitions; Phase 00 historical status is not silently upgraded.

### B. Cloudflare R2 Connection Report

| Operation | Expected result | Actual result | Status |
|---|---|---|---|
| Environment/endpoint/bucket availability | Actual owner-approved values | Required values absent; no secrets printed | NOT CONFIGURED |
| S3 adapter compatibility | Native Laravel/Flysystem S3, no unsupported ACL | SDK MockHandler confirms ACL removed; no network | PASS, isolated |
| TLS/auth/bucket authorization | Authorized R2 endpoint succeeds | Not attempted without credentials | BLOCKED |
| Live upload | Fresh connection-tests UUID object | No R2 upload performed | BLOCKED |
| Retrieval/metadata/checksum | Size plus downloaded SHA256 | Real bytes verified on isolated files; no live HTTP response | LIVE BLOCKED |
| Live test deletion/cleanup | Only exact newly created probe keys removed | No live test object created; therefore no remote deletion | BLOCKED |
| Private/public boundary | Different authorized buckets; private public access disabled | Local route/guest denial verified; Cloudflare account access unverified | LIVE BLOCKED |
| Verification UI | Honest status/time, masked configuration | LOCAL TEST ONLY / NOT CONFIGURED; live probe fails safely when disabled | PASS |

Live verifier is opt-in (R2_VERIFICATION_ENABLED) and additionally protected by media.manage/settings.manage, CSRF, confirmation and rate limiting. It creates small unique harmless probes in each authorized configured bucket, verifies actual size/content, deletes only those probes and confirms absence; records operation outcomes/time and configuration fingerprint in a private existing setting. No live verification timestamp, HTTP status or response body exists for this execution. CONNECTED is conditional on the actual API roundtrip and does not assert custom-domain CDN behavior.

### C. Media Library Report

| Functionality | Implementation | Verification | Status |
|---|---|---|---|
| Library/thumbnails/details | Existing admin list, authorized image streams, actual MIME/dimensions/bytes/state | Browser decoded uploads and thumbnails | PASS, local |
| Upload | Validated file, native decode/re-encode, unique keys, private verified writes and MySQL metadata | JPEG browser flow + four-format automated roundtrips | PASS, isolated |
| Metadata | Alt/caption/creator/rights-source/status, escaped and bounded | Persist/reload, invalid markup rejection | PASS |
| Search/filter/pagination | Server-side validated inputs, 15 rows | Filtered record; 15 then 2 rows | PASS |
| Selection | Same-origin allowlisted modal target and integer ID | Article/page/logo/social selection; cancel/focus | PASS |
| Public release | Explicit confirmation, alt + cleared rights, separate public bucket | Private draft blocked; release then publication succeeds | PASS, local transport |
| Replacement | Upload/verify before pointer transaction, stable media ID, fresh URLs, retained versions | Public URL changes, old URL still resolves | PASS, local transport |
| Usage/deletion | Current and retained revisions/settings/ads checked; confirm only unused | Used delete returns 422; unused exact objects + row removed | PASS |
| Recovery/reconciliation | New-object compensation, private cleanup journal, missing-object report | Injected storage/DB/delete failure, retry and journal assertions | PASS for known objects; remote inventory pending |

### D. Image Processing Capability Report

| Format | Decode support | Encode support | Actual test result |
|---|---|---|---|
| JPEG | YES | YES | Native encode/decode roundtrip PASS; dimensions checked |
| PNG | YES | YES | Native encode/decode roundtrip PASS; dimensions checked |
| WEBP | YES | YES | Native encode/decode roundtrip PASS; dimensions checked |
| AVIF | YES | YES | Native encode/decode roundtrip PASS; dimensions checked |

GD, Fileinfo, EXIF, cURL and OpenSSL are available locally. Actual checks include alpha preservation, JPEG EXIF orientation 6 correction/removal, invalid image/MIME and pixel-budget rejection, aspect ratios and no upscaling. Other EXIF orientations are implemented but not individually exhaustively tested. cPanel codecs and execution limits are still unverified. Animated input is normalized to a static decoded image; animation preservation is not claimed. Only JPEG/PNG/WebP/AVIF image uploads are approved; no document/video/executable management.

### E. Image Optimization Report

Synthetic locally generated 1200×800 JPEG input, 89,371 bytes. These measurements demonstrate real encoding of this fixture; they do not predict photo quality or universal compression. Modern variants are kept only if smaller than the same-size fallback, preserving aspect ratio and never upscaling.

| Media variant | Dimensions | Original bytes | Optimized bytes | Result |
|---|---|---|---|---|
| 160px JPG | 160 × 107 | 89,371 | 3,225 | Verified decoded output; 96.4% smaller than input |
| 160px WEBP | 160 × 107 | 89,371 | 452 | Verified decoded output; 99.5% smaller than input |
| 160px AVIF | 160 × 107 | 89,371 | 485 | Verified decoded output; 99.5% smaller than input |
| 320px JPG | 320 × 213 | 89,371 | 7,398 | Verified decoded output; 91.7% smaller than input |
| 320px WEBP | 320 × 213 | 89,371 | 984 | Verified decoded output; 98.9% smaller than input |
| 320px AVIF | 320 × 213 | 89,371 | 956 | Verified decoded output; 98.9% smaller than input |
| 640px JPG | 640 × 427 | 89,371 | 16,592 | Verified decoded output; 81.4% smaller than input |
| 640px WEBP | 640 × 427 | 89,371 | 2,404 | Verified decoded output; 97.3% smaller than input |
| 640px AVIF | 640 × 427 | 89,371 | 3,581 | Verified decoded output; 96.0% smaller than input |
| 960px JPG | 960 × 640 | 89,371 | 31,727 | Verified decoded output; 64.5% smaller than input |
| 960px WEBP | 960 × 640 | 89,371 | 5,078 | Verified decoded output; 94.3% smaller than input |
| 960px AVIF | 960 × 640 | 89,371 | 5,701 | Verified decoded output; 93.6% smaller than input |
| 1200px JPG | 1200 × 800 | 89,371 | 45,098 | Verified decoded output; 49.5% smaller than input |
| 1200px WEBP | 1200 × 800 | 89,371 | 7,014 | Verified decoded output; 92.2% smaller than input |
| 1200px AVIF | 1200 × 800 | 89,371 | 8,459 | Verified decoded output; 90.5% smaller than input |

Transparent 600×400 PNG input was 1,919 bytes; fallbacks were 160×107/416 bytes, 320×213/843 bytes and 600×400/1,919 bytes. WebP/AVIF outputs were omitted for that input because they were larger than its corresponding PNG; codec availability is still verified by actual roundtrip tests. Raw uploads are temporary and are not archived; sanitized private masters/variants are retained. Replacement retains previous managed objects pending an approved retention policy.

### F. Database and ERD Report

| Entity / representation | Relationship | Integrity result | Status |
|---|---|---|---|
| media existing table | uploaded_by FK, disk/key unique and existing metadata | Five additive fields only; no new table/binary/secret storage | PASS |
| variants_json / retired_objects_json | Current verified descriptors and retained versions | SHA256/format/size/dimensions, safe generated keys | PASS |
| upload_key / lock_version / processing_status | Idempotent upload and optimistic lifecycle | UUID replay, stale 409, one-winner independent processes | PASS |
| Articles/translation/pivot | Existing featured/OG/attachment media references | Current and retained snapshots protect deletion | PASS |
| PageRevision/PageSection JSON | Per-locale media_id, staged then published | Private draft, strict publish, public render, history guard | PASS |
| Branding/social settings | Existing value_type=media_id | Guarded association, public URL and deletion protection | PASS |
| Ads readiness | Existing safe_config_json media IDs | Usage scanner protects existing references; no ad activation | IMPLEMENTED readiness |

Migration 2026_12_04_000111 extends variants_json, retired_objects_json, processing_status, lock_version and upload_key. Dev migrate pretend/apply/status succeeded; test migration lifecycle rollback/reapply passed. Development content counts remain users/articles/categories/settings/navigation/media 0; locales 2, pages 17. Browser fixture cleanup reports zero fixture users/media and zero actual QA private/public objects; temporary login/state files removed. ERD.md and DATABASE.md now describe both SQL and application JSON reference integrity.

### G. CMS and Frontend Integration Report

| Component | Media operation | Storage result | Public rendering |
|---|---|---|---|
| Article editor | Private select/save/reload/preview, then public release and editorial publication | Actual local objects; MySQL IDs retained | Picture/srcsets/hero decoded; private draft hidden |
| Pages | Existing locale revision section media_id; strict publication | Actual local variants | Published page image decoded |
| Logo/favicon | Browse/select/save existing settings | Public cleared managed reference | Header logo and favicon URLs verified |
| Default social image | Existing settings architecture, guarded media_id | Public managed image | Home og:image verified |
| Home/cards/stories | Shared presenter and responsive component | Manifest URLs; no per-render R2 API | Lazy secondary images and visible public article |
| Advertisements | Media reference compatibility and usage protection | No provider/resource activation | Live ad media remains later-phase scope |

### H. CDN and Cache Report

No custom media domain or Cloudflare cache response was available. **Custom-domain TLS, CF-Cache-Status, repeat HIT/expiry, worldwide performance and real private bucket exposure remain BLOCKED/PENDING.** Public derivatives are configured for Content-Type plus public, max-age=31536000, immutable; private stored objects use private, no-store and previews enforce no-store/noindex/nosniff. Versioned keys avoid replacement cache staleness. Real local image requests returned 200, actual image MIME and immutable cache headers; those headers came from the isolated QA router and are not evidence of R2 metadata or Cloudflare cache HITs. No presigned URLs were implemented; expiry tests are N/A. The owner must verify private bucket access settings; key randomness is never treated as authorization. Urgent removal of previously public cached copies requires an approved provider purge, not an assumed effect of object deletion.

### I. Media Security Report

| Control | Expected behavior | Actual result | Status |
|---|---|---|---|
| Auth/RBAC | Guest denied; active admin without media grant forbidden | Browser redirect; authenticated restricted-role JSON 403; upload 403 | PASS |
| MIME/extension/bytes/decode | Executable/double extension/SVG/spoof/corrupt/oversize rejected | Automated and browser invalid upload checks | PASS |
| Decoded resource budget | Bound dimensions/pixels/memory before decode | Pixel-limit test; 2 MiB/8M/8000 and budget guards | PASS |
| XSS/path/object references | Escaped metadata; no submitted trusted paths/disk/visibility | Invalid metadata/path inputs rejected; UUID safe-key validation | PASS |
| CSRF/confirmation/throttle | Protected writes and explicit sensitive operations | Browser missing token 419; existing limiter regression | PASS |
| Privacy | Upload starts private; guest cannot stream or use public key route | Actual private/local boundary and private CMS gate | PASS locally; live pending |
| Storage/DB failure | Preserve existing content and compensate known new objects | Fault injection, retained old object, durable cleanup journal and retry | PASS, isolated |
| Concurrency/reference safety | One version winner, no referenced deletion | Two PHP/MySQL workers: one SAVED / one CONFLICT; used 422 | PASS |
| Secret protection | Environment only; safe status/errors | No real R2 values exist; source/UI expose no S3 credentials | PASS for inspected code; live unavailable |

Known cleanup journal failures return a distinct safe unavailable category; no successful cleanup is claimed if the journal cannot be written. Unknown remote orphans and host-level codec/extension vulnerability posture require operational review. No malware scanner or complete penetration test is claimed.

### J. Automated Test Report

Full command php artisan test --log-junit storage/app/phase09/phpunit.xml: **105 executed / 105 passed / 0 failed / 0 errors / 0 skipped**, **1895 assertions**, 26.340531s reported by JUnit. CLI summary reports 26.47s. Existing 88-test regression is included; new media suite has 17 tests. The final full suite includes 17 media tests / 322 assertions, including journal hardening and rejection of a non-R2 production disk. Filesystem fakes are explicitly isolated; native SDK MockHandler performs no network. Browser QA writes real local files and real MySQL data, but neither constitutes a live R2 test. Live P09-T52–T55 are externally blocked, not silently skipped PHPUnit tests.

| Requirement IDs | Coverage / evidence | Status |
|---|---|---|
| T01–T15 | Safe config, RBAC, upload, MIME/extensions/decode, size/pixels, UUID keys/collisions | PASS locally |
| T16–T27 | Four real codec roundtrips, aspect/orientation/no-upscale, manifest/metadata/alt/caption/attribution | PASS |
| T28–T35 | Browser search/filter/15-row pagination/article/page/branding/home | PASS locally |
| T36–T44 | Draft privacy, permission/association guards, replacement, shared deletion, arbitrary paths, storage/DB failure | PASS, isolated |
| T45 | PHP request temp input; no custom public untrusted temp files; fixture credentials/objects cleaned | PASS for observed workflow |
| T46 | DB missing-object and known failed-cleanup report; no bulk deletion | PARTIAL: unknown remote orphan inventory pending |
| T47–T51 | Independent workers, XSS/path/CSRF and credential safeguards | PASS, isolated |
| T52–T55 | Live R2 connect/upload/retrieve/delete/custom domain | BLOCKED: owner configuration absent |
| T56–T57 | Actual local cache headers/private streams | PASS locally; live R2/CDN boundary pending |
| T58 | Signed URL expiry | N/A: authenticated streams used |
| T59–T65 | Picture/srcsets/lazy/eager/fallback/media controls/13 widths | PASS in Chromium, local |
| T66–T68 | Existing CMS/auth/database full regression | PASS |

Other executed checks: 77 registered routes; 15 migrations Ran; composer validate --strict and check-platform-reqs passed; composer audit and npm audit reported no vulnerabilities; Pint --test passed for changed PHP files; PHP syntax passed for 48 changed/created PHP files; node --check passed for modified JS/browser scripts. Config cache and Blade cache compilation passed, followed by config:clear/view:clear. No framework-wide uncontrolled dependency update occurred. The initial Windows Composer constraint resolved too narrowly, then was corrected to the authorized ^3.0 adapter constraint and locked 3.35.3.

### K. Real Browser Verification Report

Actual URL: http://127.0.0.1:8009. Chromium 159.0.8154.6, Playwright headless, isolated news_app_test + actual local QA objects. **15 workflow groups PASS** in 106.34s. Tested library/upload/details/storage status, article/page editor and private preview, selector iframe/modal, branding/default social settings, public article/home/page, replacement/used denial/unused deletion, filters/pagination/reconciliation/CSRF.

Widths: 320, 360, 375, 390, 414, 430, 768, 820, 1024, 1280, 1366, 1440, 1920. **65 administrative/picker/page geometry rows plus 13 public image widths** passed with no document overflow. Visual inspection then improved the media table to a 740px minimum inside a keyboard-focusable scrolling region; media-responsive.cjs separately rechecked all 13 widths, readable rows and action reachability. Modal selection during opening, cancellation and focus return passed. Deliberate image request failure showed an accessible placeholder; the final run also compares its displayed bounds to the real image. Actual loaded image Content-Type/cache headers were recorded; no unexpected application error/network failures were found. Two console errors and failed requests are the deliberately aborted missing-image probes. Intentional 404/422/419 APIRequestContext probes are asserted separately; no errors were suppressed.

Actual screenshot evidence under storage/app/phase09/: `media-library-desktop.png`, `media-private-article-preview.png`, `media-public-article-desktop.png`, `media-library-375.png`, `media-public-article-375.png`, `media-library-1440.png`, `media-public-article-1440.png`, `media-selector-desktop.png`, `media-missing-image-fallback.png`, `media-storage-local-only.png`. Final readability/action images: media-list-readable-375.png, media-list-actions-375.png, media-list-readable-1440.png, media-list-actions-1440.png. Earlier media-failure.png/public-overflow.png/fallback-debug.png are intermediate diagnostic evidence, not final PASS captures. JSON evidence: browser-results.json, browser-db-state.json, responsive-results.json, concurrency.json, optimization.json, dev-audit.json, cleanup-final.json and phpunit.xml. Browser evidence remains local/private and is not a live-host claim.

### L. Performance Baseline Report

| Metric | Actual measurement | Environment | Status |
|---|---|---|---|
| JPEG input processing | 435.12ms; 15 variants | Native GD, synthetic 1200×800/89,371 bytes | MEASURED |
| PNG input processing | 114.5ms; 3 kept PNG variants | Native GD, synthetic 600×400/1,919 bytes | MEASURED |
| PHP reported peak allocation | 23068672 bytes | CLI process; excludes some native allocator behavior | MEASURED |
| Browser chosen article image | 5701 bytes, 960px AVIF | Local 1440px viewport, sizes chooses responsive source | MEASURED |
| Article TTFB | 54.80ms | One localhost navigation | LAB ONLY |
| DOMContentLoaded / load | 116.50 / 116.70ms | Same navigation | LAB ONLY |
| Document transfer / resource count | 7804 bytes / 6 resources | Same navigation | LAB ONLY |
| Observed LCP candidate / CLS | 120ms / 0 | PerformanceObserver, single local sample | LAB ONLY |
| Global CDN latency/cache HIT/Core Web Vitals | No approved live media endpoint | Cloudflare/cPanel unavailable | PENDING |

The fixture is a synthetic gradient, not representative photographic quality or field traffic. No guaranteed production LCP/CLS, global loading time, universal savings or Lighthouse audit is claimed. Full performance optimization remains Phase 18. API verification reads happen on writes/probes, not each public render; private/old retained copies consume storage until approved D09 retention.

### M. Bug Fixing Report

| Defect | Root cause | Applied fix | Retest |
|---|---|---|---|
| Initial null lock version | Database default not hydrated on create | Refresh inserted model before return | Upload/replay browser and unit PASS |
| Media detail binding error | Laravel singularized media resource as medium | Explicit resource parameter media | Details/replace/actions PASS |
| Early modal selection failed to close | Bootstrap ignores hide during opening transition | Defer dismissal until shown; restore opener focus after hidden | Immediate selection/cancel PASS |
| Focus assertion ran before backdrop completion | Hidden display preceded final hidden event | Wait for actual activeElement; retain explicit focus handling | Browser PASS |
| Private page image omitted on reload | Page options queried public only | Include ready private options for media-authorized actor | Draft/page tests PASS |
| Missing managed object accepted for publication | URL generation intentionally avoids remote reads | Check primary object only at strict publication/settings association | Missing-object unit PASS |
| Public design lost during asset sync | Old foundation source CSS overwrote locked public CSS | Recover exact baseline-hash stylesheet and sync source/public | Actual screenshots + 13 widths PASS |
| Fast missing-image fallback absent | Error occurred before deferred listener ran | Scan already failed images as well as capture future errors | Real request-abort browser PASS |
| Placeholder ratio / mobile rows | Intrinsic ratio differed from locked crop; narrow table fragmented words | Shared hero crop rule and readable scroll region | Final bounds and 13-width targeted PASS |
| New test fixture rejected | Missing required robots_directive; temporary UploadedFile lifetime | Correct synthetic test inputs; retain fake object until reading | Targeted/full suite PASS |

Initial unit/browser failures were investigated and corrected; intermediate full run was 104 passed / 1 failed (fixture robots field), preserved in regression-intermediate-failed.txt. No validation or access control was weakened to make tests pass. Latest final evidence supersedes failed diagnostic captures.

### N. File Modification Report

| Action | Actual managed file |
|---|---|
| CREATED | `app/Exceptions/MediaStorageException.php` |
| CREATED | `app/Http/Controllers/Admin/MediaController.php` |
| CREATED | `app/Http/Requests/Admin/Media/UpdateMediaRequest.php` |
| CREATED | `app/Http/Requests/Admin/Media/UploadMediaRequest.php` |
| CREATED | `app/Services/MediaImageProcessor.php` |
| CREATED | `app/Services/MediaLibraryService.php` |
| CREATED | `app/Services/MediaObjectStorage.php` |
| CREATED | `app/Services/MediaUsageService.php` |
| CREATED | `app/Services/R2ConnectionService.php` |
| CREATED | `app/Services/R2FilesystemFactory.php` |
| CREATED | `config/media.php` |
| CREATED | `database/migrations/2026_12_04_000111_extend_media_for_managed_storage.php` |
| CREATED | `resources/views/admin/media/edit.blade.php` |
| CREATED | `resources/views/admin/media/index.blade.php` |
| CREATED | `resources/views/admin/media/metadata.blade.php` |
| CREATED | `resources/views/admin/media/storage.blade.php` |
| CREATED | `resources/views/admin/media/upload.blade.php` |
| CREATED | `resources/views/components/cms/media-picker.blade.php` |
| CREATED | `resources/views/components/media/image.blade.php` |
| CREATED | `resources/views/layouts/media-picker.blade.php` |
| CREATED | `tests/Browser/media-benchmark.php` |
| CREATED | `tests/Browser/media-concurrency.cjs` |
| CREATED | `tests/Browser/media-fixtures.php` |
| CREATED | `tests/Browser/media-responsive.cjs` |
| CREATED | `tests/Browser/media-server.php` |
| CREATED | `tests/Browser/media.cjs` |
| CREATED | `tests/Feature/MediaLibraryTest.php` |
| MODIFIED | `.env.example` |
| MODIFIED | `app/Http/Controllers/Admin/ArticleCmsController.php` |
| MODIFIED | `app/Http/Controllers/Admin/PageCmsController.php` |
| MODIFIED | `app/Http/Controllers/Admin/WebsiteSettingsController.php` |
| MODIFIED | `app/Http/Controllers/Public/HomeController.php` |
| MODIFIED | `app/Http/Controllers/Public/PageController.php` |
| MODIFIED | `app/Http/Requests/Admin/Cms/SavePageRequest.php` |
| MODIFIED | `app/Http/Requests/Admin/Settings/UpdateSeoRequest.php` |
| MODIFIED | `app/Models/Media.php` |
| MODIFIED | `app/Providers/AppServiceProvider.php` |
| MODIFIED | `app/Services/AdminWebsiteSettingsService.php` |
| MODIFIED | `app/Services/ArticleCmsService.php` |
| MODIFIED | `app/Services/PageCmsService.php` |
| MODIFIED | `app/Services/PublicContentResolverService.php` |
| MODIFIED | `app/Support/CmsContent.php` |
| MODIFIED | `app/Support/PublicArticlePresenter.php` |
| MODIFIED | `app/Support/PublicMediaPresenter.php` |
| MODIFIED | `app/Support/PublicSitePresenter.php` |
| MODIFIED | `app/Support/SchemaRules.php` |
| MODIFIED | `bootstrap/app.php` |
| MODIFIED | `composer.json` |
| MODIFIED | `composer.lock` |
| MODIFIED | `config/filesystems.php` |
| MODIFIED | `docs/AI_ENGINE.md` |
| MODIFIED | `docs/API.md` |
| MODIFIED | `docs/ARCHITECTURE.md` |
| MODIFIED | `docs/BACKEND.md` |
| MODIFIED | `docs/CHANGELOG.md` |
| MODIFIED | `docs/DATABASE.md` |
| MODIFIED | `docs/DEPLOYMENT.md` |
| MODIFIED | `docs/ERD.md` |
| MODIFIED | `docs/FRONTEND.md` |
| MODIFIED | `docs/PERFORMANCE.md` |
| MODIFIED | `docs/SECURITY.md` |
| MODIFIED | `docs/SEO.md` |
| MODIFIED | `docs/TASKS.md` |
| MODIFIED | `docs/TECH_STACK.md` |
| MODIFIED | `docs/TESTING.md` |
| MODIFIED | `docs/UI_UX.md` |
| MODIFIED | `public/assets/css/admin-foundation.css` |
| MODIFIED | `public/assets/css/app.css` |
| MODIFIED | `public/assets/js/admin-foundation.js` |
| MODIFIED | `public/assets/js/app.js` |
| MODIFIED | `README.md` |
| MODIFIED | `resources/css/app.css` |
| MODIFIED | `resources/js/app.js` |
| MODIFIED | `resources/views/admin/cms/articles/edit.blade.php` |
| MODIFIED | `resources/views/admin/cms/pages/edit.blade.php` |
| MODIFIED | `resources/views/admin/settings/branding.blade.php` |
| MODIFIED | `resources/views/admin/settings/seo.blade.php` |
| MODIFIED | `resources/views/frontend/articles/show.blade.php` |
| MODIFIED | `resources/views/frontend/pages/show.blade.php` |
| MODIFIED | `resources/views/layouts/admin.blade.php` |
| MODIFIED | `resources/views/partials/article-card.blade.php` |
| MODIFIED | `resources/views/partials/header.blade.php` |
| MODIFIED | `resources/views/partials/story-list.blade.php` |
| MODIFIED | `routes/admin.php` |
| MODIFIED | `tests/bootstrap.php` |

Inventory compares current managed project files with the pre-Phase 09 SHA256 snapshot plus the recorded bootstrap/app.php edit (outside the initial hash scope); no Git repository was available. Every actual added/modified managed source/document file is listed above. No existing managed file was renamed/moved/deleted. A temporary tests/Browser/media-debug.cjs was created for diagnosis and removed before delivery. Normal vendor installs, compiled view/log/test cache runtime files are not maintained source changes. Private QA artifact paths are enumerated in storage/app/phase09/artifact-manifest.json; synthetic object files and temporary login/state files were deleted after verification. No real .env content or credentials are included.

### O. Pending Requirements and Decisions

| Requirement | Reason pending | Responsible phase / owner | Required action |
|---|---|---|---|
| Actual account/S3 key/secret/endpoint | Not supplied/configured | Phase 09 / owner | Supply secure environment values and isolated bucket-scoped object permissions |
| Private/public buckets and privacy settings | No resource creation authorized | Phase 09 / owner | Approve existing separate buckets or separately authorize provisioning; confirm private public access disabled |
| HTTPS media custom domain and CDN | No approved hostname or DNS/TLS configuration | Phase 09 / owner, production host Phase 22 | Configure approved domain; record real HTTP/content/cache/repeat HIT and private denial |
| Live roundtrip/cleanup | Credentials/buckets absent | Phase 09 | Enable scoped verification, run actual probe, inspect timestamp/results and cleanup |
| Unknown remote orphan inventory | No live bucket or approved inventory scope | Phase 09 operator acceptance | Bounded report-only inventory/recovery review; no blanket deletion |
| D09 retention/backups/access split | Existing owner decision remains pending | Owner / later approved operations | Approve retention/purge/backup policy; old objects remain retained |
| cPanel PHP codecs/limits/HTTPS | Host not inspected | D03 / Phase 22 | Verify PHP >=8.4.1 for the current lock, real SAPI limits, codecs, credentials/config cache and temp/recovery permissions |
| Production legal copy and provider settings | Existing D04/D02 dependencies | Owner / relevant later phases | Provide approved copy and explicit provider/cost authorization |

### P. Final Acceptance Gate

| Criterion | Status | Evidence |
|---|---|---|
| Laravel S3/R2 implementation/config safety | PASS, isolated | Adapter mock, config tests, no secrets |
| Live authorized R2 connect/upload/read/delete | BLOCKED | NOT CONFIGURED; no actual remote operations |
| Library/upload/metadata/selection/replace/delete | PASS locally | 17 media tests + actual Chromium workflow |
| Actual codec/variants/aspect/no-upscale | PASS locally | Four-format roundtrips and measured bytes |
| CMS/pages/branding/public rendering | PASS locally | MySQL, browser decoded images and publication guards |
| Cache/private boundaries | PASS locally; LIVE PENDING | Actual local headers and guest denial; owner Cloudflare verification absent |
| Safe failures/DB/concurrency/references | PASS, isolated | Compensation/journal/fault injection; two real MySQL workers |
| Previous regression/code integrity/docs | PASS | 105/1895; quality commands; 17 relevant docs synchronized |
| Full Phase 09 completion | NOT ACCEPTED | Mandatory live storage/CDN prerequisites outstanding |

### Q. Phase 10 Readiness

The existing adapter/service boundaries, isolated tests, manual editorial gates, metadata/rights and private-first pipeline provide implementation readiness for a separately authorized AI-provider phase. Live media-dependent acceptance is not ready until Phase 09 owner configuration is verified. AI provider/model, API credential management, quotas/cost and schedule remain owner decisions; no Phase 10 implementation or provider request was started. No claim of complete live AI readiness or automatic authorization is made.

### Reproduction and authoritative references

Run php artisan test --log-junit storage/app/phase09/phpunit.xml only after browser fixtures are cleaned. Browser scripts require Playwright (local existing npm cache module or PLAYWRIGHT_MODULE); no production Playwright dependency was added. On isolated news_app_test: php tests/Browser/media-fixtures.php setup; php -S 127.0.0.1:8009 -t public tests/Browser/media-server.php; node tests/Browser/media.cjs; node tests/Browser/media-concurrency.cjs; php tests/Browser/media-fixtures.php cleanup. The separate media-responsive.cjs uses setup + pagination fixtures. Never run fixture helpers against valuable data. QA router is outside public/ and is not registered in production routes. Final QA server is stopped.

Official contracts checked during implementation: [Laravel 13 filesystem](https://laravel.com/docs/13.x/filesystem), [validation](https://laravel.com/docs/13.x/validation), [requests](https://laravel.com/docs/13.x/requests); [R2 S3 compatibility](https://developers.cloudflare.com/r2/api/s3/api/), [R2 credentials](https://developers.cloudflare.com/r2/api/tokens/), [public buckets/custom domains](https://developers.cloudflare.com/r2/buckets/public-buckets/), [presigned URL restrictions](https://developers.cloudflare.com/r2/api/s3/presigned-urls/), [R2 caching](https://developers.cloudflare.com/cache/interaction-cloudflare-products/r2/), [pricing](https://developers.cloudflare.com/r2/pricing/). R2 ACL behavior was reconciled in the native adapter; installed SDK defaults for optional checksum calculation/validation are set to when_required, while application SHA256 verification remains explicit. No ETag-to-MD5 assumption or pricing guarantee is made.

PHASE 09 — PARTIALLY COMPLETE


---

## Phase 08 Final Execution Report (2026-12-04)

### A. Phase Summary

Workspace: `E:\news new`. Previous gates were revalidated before implementation: Laravel 13.45.0 / PHP 8.5.13; MySQL 8.4.9; 14/14 applied migrations; existing authentication/RBAC and isolated `news_app_test`; Phase 05 design lock and Phase 06/07 implementations; baseline **67 passed / 1176 assertions**. Prerequisite Chromium smoke verified the public home and guest admin redirect on port 8000. All 25 project documents and the historical execution records were inspected.

The authorized manual CMS is implemented on the existing stack/schema. There is no production deployment, upload pipeline, live AI/social/ad connection or automatic scheduler/deletion. Actual production legal copy and later integrations remain separate dependencies. No prerequisite exception or new role approval was invented.

### B. CMS Module Inventory

| Module | Implemented operations | Permission | Status |
|---|---|---|---|
| News / Blog | List/search/filter/paginate, create/read/edit, stored preview, revision history, safe draft delete | `ArticlePolicy`; manage drafts, publish permission for protected actions | PASS |
| Editorial / Sources | Attribution/evidence entry, submit, manual verify/reject, approve, publish, correction, withdraw | Existing manage/verify alias and publish grants | PASS |
| Scheduling readiness | Future UTC schedule, cancel, reject early publish, due manual publish | articles.publish | PASS; automatic execution deferred |
| Categories | Create/edit/translate/order/show/hide/SEO; delete only when unused | categories.manage → articles.manage | PASS |
| Public / Legal pages | Create optional pages, draft/edit/preview/publish, FAQ items, metadata, archive optional pages, delete never-published custom drafts | pages.manage / legal.manage alias | PASS |
| Homepage / Global content | Existing settings plus article story/featured selection and page/listing/search content | Existing settings/content permissions | PASS |
| Existing media references | Select eligible existing images; enforce rights/accessibility/alt text at review/publication | Existing article/page controls; no media write expansion | PASS; uploads Phase 09 |

### C. Article Lifecycle Report

| Working state | Allowed next operation/state | Authorization | Verification |
|---|---|---|---|
| draft / needs_review | Submit → verification_pending | articles.manage | Complete copy, active author/category, eligible image and primary/official source required |
| verification_pending | Verify → verified; reject → needs_review | articles.verify alias + update policy | Evidence and notes for every source; identified manual reviewer |
| verified | Approve → approved; reject → needs_review | Publish permission for approval; verify for rejection | Current revision retains manual report |
| approved | Publish → published; schedule → scheduled; reject → needs_review | articles.publish; verification permission for rejection | Approval, verification and publication checklist rechecked |
| scheduled | Due manual publish; cancel → approved | articles.publish | Early publish rejected; UTC timestamp retained |
| published | Stage correction → needs_review; withdraw → withdrawn | Both manage/publish to edit; publish to withdraw | Live copy remains unchanged until the new revision is approved/published |
| withdrawn | Remains hidden; a saved replacement re-enters review | Existing update/publish policy | Public 404; history and initial event retained |

For never-published content the article state column tracks the workflow. For an already-published article the live state remains published while the existing revision JSON tracks the pending replacement. This prevents draft corrections leaking into public translation rows. Every save invalidates working verification/approval. A substantive correction updates the actual correction notice; minor formatting preserves earlier notices and original publication time.

### D. News Source and Editorial Verification Report

Source entries persist HTTPS URL, publisher, source type, original publication/retrieval dates, evidence excerpt and verification notes. Fragment/host normalization detects duplicate source references while preserving case-sensitive paths. No URL is fetched. Syntax validation is never labeled proof of authenticity. Manual reviewer/approval identities and times are attached to the revision; source evidence stays internal while public attribution renders publisher/link only. Review requires primary/official evidence; responsible editors must record truthful independent corroboration where appropriate. All QA stories/evidence were explicitly synthetic, on `.example.test`, and removed afterward. No authentic news, legal approval or external verification outcome was fabricated.

### E. Database and ERD Report

| Entity | Operation | Relationship integrity | Status |
|---|---|---|---|
| articles + translations | Draft persistence; reviewed live copy; news/blog discrimination | Single category/author/media FKs; localized unique slugs | PASS |
| article_revisions + sources | Immutable snapshots/reports and current evidence | Existing current-revision/source relationships retained | PASS |
| publication_events | One unique initial publish event inside publication transaction | Article/revision restrictions; corrections do not repeat initial distribution | PASS |
| categories + translations | Localized CRUD/order/visibility/metadata | Used category deletion blocked; no article cascade | PASS |
| pages + revisions/translations/sections | Staged public/legal content and bounded section data | Mandatory/history protection, localized slug uniqueness | PASS |
| audit_logs / users / permissions | Accountable writes and existing grants | No new default admin/editor grant | PASS |
| Physical schema | No migrations added/changed; 38 tables and 14 applied migrations | Existing MySQL FK/unique/rollback suite passed | PASS |

The forced outbox-write failure test rolled back article state, revision pointer, audit changes and outbox together. Two independent PHP processes targeted the same approved revision: **one published, one received conflict; exactly one event persisted**. Evidence: `storage/app/phase08/concurrency-results.json`. Offset timestamps normalize to UTC. The read-only development audit confirmed users/articles/categories/settings/navigation remain 0, locales 2 and registered pages 17. Development data was not reset.

### F. Global Frontend Editability Report

| Public component | Management interface | Database source | Public update verified |
|---|---|---|---|
| Brand/logo/favicon/contact | Phase 07 Branding | settings + existing media | Previous-phase regression PASS |
| Header/footer/legal/social profile links | Navigation / Footer | navigation_items + settings | Previous-phase regression PASS |
| Hero/search labels/section visibility | Homepage settings | settings | Previous-phase regression PASS |
| Stories / featured News | Article editor flags | articles + translations + existing media | Browser + automated PASS |
| Latest / All News / Blog | Article workflow and page title/intro/empty copy | articles; pages/translations/sections | Browser + automated PASS |
| Article body/byline/sources/corrections | Article editor and editorial actions | Live article/translations/sources | Browser + automated PASS |
| Category name/description/visibility/order/SEO | Category editor | categories/translations | Browser + automated PASS |
| About/Contact/legal/editorial bodies | Page editor | pages/translations/revisions | Automated; custom legal browser workflow PASS |
| FAQ questions/answers | FAQ page editor | page_sections | Automated public output; browser add/remove controls PASS |
| Search page title/intro/placeholder/empty copy | Search page editor | pages/translations/page_sections | Automated PASS |
| Additional approved informational/legal page | Reusable page editor, /pages/{slug} | Existing pages/translations | Desktop/mobile browser PASS |
| Per-content metadata | Article/category/page editors | Translation metadata fields | Browser + automated PASS |

The approved homepage order and public shell remain fixed. No slider exists in the supplied design, so none was added. Generated detail/category surfaces use their content editor; error/status logic and future RSS/media/AI/social/ad/advanced SEO remain in their assigned phases. No executable customization was exposed.

### G. All Buttons and Functions Audit

| Element | Expected operation | Actual result / evidence | Status |
|---|---|---|---|
| Create/Open/Edit/Save Draft | Correct named form routes, persist validated copy | Real browser forms and CMS feature tests | PASS |
| All eight formatting buttons | Paragraph/heading/bold/italic/lists/quote/link markup | Each button clicked; saved output sanitized and previewed | PASS |
| Add/Remove source; FAQ item | Unique field rows and stored structured content | Browser add/remove; HTTP validation/public FAQ tests | PASS |
| Submit/Verify/Reject/Approve | Explicit permission/state checks and accountable records | Browser transitions; negative authorization/evidence tests | PASS |
| Publish | Atomic verified/approved live copy and single event | Browser public output; rollback and concurrent workers | PASS |
| Schedule/Cancel schedule | Store future UTC time; block early exposure | Browser schedule/early rejection/cancel; automated due/manual behavior | PASS |
| Preview/View | Authorized stored revision or actual public content | Browser private preview, noindex/no-store, XSS probe; public links | PASS |
| Correct/Withdraw/Delete article | Stage correction, retain history, remove eligible draft only | Browser correction/withdraw/delete; permission/history tests | PASS |
| Category Save/Visibility/Delete | Actual public update; protect associations | Browser save/hide/show/unused delete; used-category deletion rejected | PASS |
| Page Save/Publish/Review/Archive/Delete Draft | Staged copy, explicit review for legal/editorial, mandatory protection | Browser positive/negative legal workflow and optional draft delete; mandatory tests | PASS |
| Search/Filter/Reset/Pagination | Bound server queries and working navigation | Browser article search/page 2; enum/sort/date/locale/pagination tests | PASS |
| Cancel/language/navigation links | Valid named GET destinations and localized edit/read paths | Route/render assertions and localized save/render tests; standard browser navigation | PASS |
| Confirmation / logout | No destructive GET, verified session/token, sign-out revokes preview | Browser confirmations/logout; forged request 419 | PASS |

No fake upload/publish/connect button, empty link or simulated success handler was introduced. Confirmation remains inline, with no new backdrop, popup or focus-trapping layer.

### H. SEO Metadata Report

Article title/description, same-origin canonical, OG title/description/social-image reference and index preference persist and render through the existing layout. Category translation metadata and page canonical/robots fields are connected. Explicit duplicate slugs fail; generated duplicate-title slugs receive numeric suffixes. Published article/content-type/page URLs and used category URLs stay fixed; no unapproved redirect strategy was invented. Significant correction dates are genuine and initial publication dates are preserved. Pending translations are excluded from public read paths. Unproven same-slug hreflang links were removed rather than advertising missing equivalents. Full reciprocal locale SEO, RSS and sitemaps remain later-phase work; no indexing/ranking claim.

### I. Security Report

| Control | Expected behavior | Actual result | Status |
|---|---|---|---|
| Authentication/account eligibility | Reject guest/inactive/revoked access | Existing suite and new route/preview tests | PASS |
| RBAC/resource authorization | Separate drafting, verification and publication; protect published history | Wrong-permission actions rejected; default admin/editor grants remain 0 | PASS |
| CSRF | Reject writes without a valid session token | Real browser-session request returned 419 | PASS |
| Rich-text XSS | Allowlist tags/attributes/URLs; no script/event/style/iframe execution | Encoded, unquoted and malformed payload tests; browser marker stayed undefined | PASS |
| Input/SQL/mass assignment | Typed bounded allowlists; bind queries; reject privileged status fields | Negative requests, LIKE wildcard/sort tests, schema suite | PASS |
| Draft/private data | No public draft/pending translation or internal review evidence | Public 404/exclusion tests, isolated preview rendering | PASS |
| Private caching/indexing | no-store/private plus noindex | Header/meta checks; X-Robots-Tag added | PASS |
| Concurrency/atomicity | No stale overwrite, duplicate publish or partial write | 409 tests, real workers, forced rollback | PASS |
| Media/URLs | Existing eligible images/rights/alt, safe canonical/source URL | Request/service checks and existing-media browser decoding | PASS |

No external source fetch, arbitrary PHP/Blade execution, live provider credential or client-side permission bypass was added. Production CSP/TLS/hosting hardening remains its authorized phase.

### J. Responsive Verification

| Viewports | Forms | Lists/navigation | Overflow / imagery | Status |
|---|---|---|---|---|
| 320, 360, 375, 390, 414, 430 | Article/category/page creation forms reachable | Button navigation and contained tables | No document overflow | PASS |
| 768, 820 | Existing Bootstrap columns preserved | Editor/list navigation usable | No document overflow | PASS |
| 1024, 1280, 1366, 1440, 1920 | Forms and history/list views render | Desktop/tablet structure retained | No document overflow | PASS |
| Same 13 widths, public home/article/category/page | Published content rendered | Public header/content/footer | No overflow; one H1; images decoded | PASS |
| Existing page editor 320/375/768/1440/1920 | Actual saved page form checked | Publication controls available | No document overflow | PASS |

Recorded geometry: **78 admin checks + 52 public checks**; five additional existing-page-editor overflow assertions. Sixteen final screenshots (10 CMS workflow, 6 public responsive). The 375px editor and desktop/public captures were opened for visual inspection. Original references' SHA256 hashes remain unchanged. No full WCAG audit, physical-device test, pixel-diff percentage or owner visual sign-off is claimed.

### K. Automated Test Report

Final command: `php artisan test --compact --log-junit storage/app/phase08/phpunit.xml`.

- **88 passed, 1562 assertions, 0 failures, 0 errors, 0 skipped; 19.60 seconds.**
- Includes **21 new NewsCmsTest methods** and the full 67-test prior-phase regression (authentication/RBAC, MySQL schema/migration lifecycle, public frontend, settings and backend foundation).
- Required current-scope automated tests blocked: **0**. Live R2, external AI/social/ads, automatic scheduling/deletion, production deploy and Lighthouse: **NOT RUN / outside Phase 08**.
- Changed PHP paths passed Pint. `composer validate --strict`, `composer check-platform-reqs`, `composer audit --locked` passed; npm audit reported **0 vulnerabilities**. Route and view caches compiled and cleared successfully.
- Initial integration exposed two old test contracts requiring the new guest redirect and explicit verified translation fixture. New-test failures exposed category token normalization and missing preview header; later test-only failures were a missing import and a missing carried session cookie when following flashed input. These were corrected, not suppressed. Final JUnit records zero failures.

Evidence: `storage/app/phase08/phpunit.xml`, `automated-tests.txt`, `routes.json`.

### L. Real Browser Verification Report

Actual CMS/public QA URL: **http://127.0.0.1:8008**, separate from development smoke URL **http://127.0.0.1:8000**. Engine: real headless **Chromium 159.0.8154.6**, Playwright. QA server force-loads the isolated test DB, uses database sessions/cache, enables real CSRF by running as local rather than testing, and never changes `.env`. Private login fixtures are deleted afterward.

The main browser script passed **17 workflow groups**: guest/login; category validation/create/metadata/visibility; all rich-text controls; source rows; draft/private preview/XSS; review/verify/approve/publish; public home/category/search/stories/latest/all updates; staged correction; responsive forms/lists; legal review failure/success and archive; FAQ row controls; withdrawal; search/pagination; article delete; blog reject/resubmit/schedule/early-publish rejection/cancel/publish; optional page/category deletion; missing-CSRF 419; logout/preview revocation (some related operations share a recorded group).

No uncaught JavaScript exception or failed resource request remained. Main-run console messages: **five expected 404 document probes**, corresponding to hidden category, draft article, archived page, withdrawn article and wrong news URL for a blog. Missing-CSRF 419 was an explicit request assertion. Public responsive run: 52 successful geometry/HTTP/image checks and zero exceptions. Synthetic one-pixel media is deliberately plain and has no reporting significance. The test-only cache was cleared between action batches (five recorded resets) to exercise many independent scenarios without waiting for production rate windows; application middleware was not disabled.

Evidence/scripts:
- `tests/Browser/cms.cjs`, `public-responsive.cjs`, `server.php`, `fixtures.php`.
- `storage/app/phase08/browser-results.json`, `public-responsive-results.json`.
- Screenshots: `category-editor-desktop.png`, `article-private-preview.png`, `published-article-desktop.png`, `article-editor-desktop.png`, `article-editor-{320,375,768,1440}.png`, `page-editor-desktop.png`, `page-editor-mobile.png`, `public-{home,article,page}-{375,1440}.png`.

Firefox/WebKit, physical mobile devices, production host and Lighthouse were not tested. Browser fixtures were removed; `fixture-cleanup.json` confirms zero remaining fixture articles/users.

### M. Bug Fixing Report

| Defect | Root cause | Applied fix | Retest |
|---|---|---|---|
| Unsafe rich-text attribute/encoded URL variants | Regex did not reconstruct a strict attribute allowlist | DOM parse/rebuild with safe tag/link allowlist | Adversarial unit payloads and actual browser XSS probe PASS |
| Create form POST went to /create (405) | Default button.formAction resolved to current document even without an override | Honor formAction only when the submitter has a formaction attribute | Real article/category/page saves and multi-action forms PASS |
| Category version mismatch | In-memory attribute order/date representation differed from persisted values | Compute token from fresh persisted category/translation rows | Real save/delete and stale-conflict tests PASS |
| Missing private preview crawler header | Existing no-cache middleware set caching only | Add X-Robots-Tag alongside HTML robots | Preview tests and browser checks PASS |
| Duplicate source/FAQ names after removed-row validation | Next index used row count on sparse keys | Advance from largest existing numeric key | Stored-form rendering and repeat-control checks PASS |
| Missing localized verification / article metadata | Public resolver/presenter omitted translation gate and some saved overrides | Require verified localized copy; render canonical/OG metadata | Multilingual/public metadata tests PASS |
| Incorrect offset time / whitespace publication readiness | Datetime offset could be stripped by SQL formatting; plain trim missed nonbreaking spaces | UTC normalization and Unicode letter/number content check | Dedicated timestamp/empty-body test PASS |
| QA image returned HTML | Test router rejected Windows public-storage junction target | Permit the existing public-storage root for static files | Actual image decode and 52 public responsive checks PASS |
| QA fixture boot broke after formatting | Newly shortened class alias appeared below executable code | Move imports before boot | Current setup/worker/cleanup retest PASS |

### N. File Modification Report

The exact source/document inventory below is generated by comparing SHA256 hashes against the pre-implementation snapshot. No source file was renamed, moved or deleted. Dependencies, migrations, original design assets and environment files were not changed. Generated runtime artifacts are listed after the inventory.

| Action | File |
|---|---|
| Created | `app/Http/Controllers/Admin/ArticleCmsController.php` |
| Created | `app/Http/Controllers/Admin/CategoryCmsController.php` |
| Created | `app/Http/Controllers/Admin/PageCmsController.php` |
| Modified | `app/Http/Controllers/Public/ArticleController.php` |
| Modified | `app/Http/Controllers/Public/ListingController.php` |
| Modified | `app/Http/Controllers/Public/PageController.php` |
| Modified | `app/Http/Controllers/Public/SearchController.php` |
| Modified | `app/Http/Middleware/PreventPrivateResponseCaching.php` |
| Created | `app/Http/Requests/Admin/Cms/ArticleActionRequest.php` |
| Created | `app/Http/Requests/Admin/Cms/SaveArticleRequest.php` |
| Created | `app/Http/Requests/Admin/Cms/SaveCategoryRequest.php` |
| Created | `app/Http/Requests/Admin/Cms/SavePageRequest.php` |
| Modified | `app/Policies/ArticlePolicy.php` |
| Modified | `app/Providers/AppServiceProvider.php` |
| Created | `app/Services/ArticleCmsService.php` |
| Created | `app/Services/CategoryCmsService.php` |
| Created | `app/Services/PageCmsService.php` |
| Modified | `app/Services/PublicContentResolverService.php` |
| Created | `app/Support/CmsContent.php` |
| Modified | `app/Support/InputSanitizer.php` |
| Modified | `app/Support/PublicArticlePresenter.php` |
| Modified | `app/Support/ReservedRoutes.php` |
| Modified | `docs/API.md` |
| Modified | `docs/ARCHITECTURE.md` |
| Modified | `docs/BACKEND.md` |
| Modified | `docs/CHANGELOG.md` |
| Modified | `docs/DATABASE.md` |
| Modified | `docs/EDITORIAL_POLICY.md` |
| Modified | `docs/ERD.md` |
| Modified | `docs/FRONTEND.md` |
| Modified | `docs/PERFORMANCE.md` |
| Modified | `docs/SECURITY.md` |
| Modified | `docs/SEO.md` |
| Modified | `docs/TASKS.md` |
| Modified | `docs/TESTING.md` |
| Modified | `docs/UI_UX.md` |
| Modified | `public/assets/css/admin-foundation.css` |
| Modified | `public/assets/js/admin-foundation.js` |
| Modified | `README.md` |
| Created | `resources/views/admin/cms/articles/edit.blade.php` |
| Created | `resources/views/admin/cms/articles/index.blade.php` |
| Created | `resources/views/admin/cms/articles/source.blade.php` |
| Created | `resources/views/admin/cms/categories/edit.blade.php` |
| Created | `resources/views/admin/cms/categories/index.blade.php` |
| Created | `resources/views/admin/cms/history.blade.php` |
| Created | `resources/views/admin/cms/pages/edit.blade.php` |
| Created | `resources/views/admin/cms/pages/faq-item.blade.php` |
| Created | `resources/views/admin/cms/pages/index.blade.php` |
| Created | `resources/views/components/cms/check.blade.php` |
| Created | `resources/views/components/cms/field.blade.php` |
| Modified | `resources/views/frontend/listings/index.blade.php` |
| Modified | `resources/views/frontend/search/index.blade.php` |
| Modified | `resources/views/layouts/admin.blade.php` |
| Modified | `resources/views/layouts/frontend.blade.php` |
| Modified | `routes/admin.php` |
| Modified | `routes/web.php` |
| Created | `tests/Browser/cms.cjs` |
| Created | `tests/Browser/fixtures.php` |
| Created | `tests/Browser/public-responsive.cjs` |
| Created | `tests/Browser/server.php` |
| Modified | `tests/Feature/CoreBackendFoundationTest.php` |
| Created | `tests/Feature/NewsCmsTest.php` |

Runtime evidence root: `storage/app/phase08/`; exact retained runtime filenames and sizes are in `artifact-manifest.json`. This contains the baseline/hash inventory, JUnit/log/route evidence, browser/geometry/concurrency results, cleanup/development audit and screenshots, including two early debug captures. `development-audit.json` is a read-only DB count record; `dev-audit.php` is its local helper. Generated password/login and fixture-state files were deleted after QA; temporary image files were deleted by exact recorded storage key. Artisan generated/cleared compiled view/route caches; PHPUnit updated its disposable result cache and normal application/testing logs were appended. These are runtime artifacts rather than product source changes.

### O. Outstanding Requirements

| Requirement | Why pending | Responsible phase | Required action |
|---|---|---|---|
| Actual production legal/contact copy | Publisher identity, jurisdiction and approved practices not supplied (D04) | Owner review / 23 | Supply/review truthful copy, then use the completed editor |
| Default admin/editor role split and retention policy | D09 remains unapproved | Owner / 22 / authorized automation phase | Approve grants/retention; current deny-by-default roles stay unchanged |
| Cloudflare R2/media upload/optimization | Intentionally outside this CMS phase | 09 | Authorized prompt plus approved R2/storage configuration |
| Automatic generation/scheduling/seven-day AI lifecycle | No approved execution/retention activation in this phase | 10–12 | Implement approved origin-specific policy and operational jobs |
| External social dispatch / ads | No live accounts/providers authorized | 13–14 | Approved provider access and later-phase implementation |
| Advanced SEO/RSS/sitemap/locale alternates | Assigned later scope | 15–17 | Complete truthful discovery/locale contracts |
| Field performance/full accessibility/hosting deployment | Local CMS proof does not establish production readiness | 18–23 | Authorized measurement/hardening/host verification and release approval |

No outstanding item above blocks the implemented manual CMS acceptance; none is represented as an activated integration or production legal approval.

### P. Final Acceptance Gate

| Criterion | Status | Evidence |
|---|---|---|
| Article/news/blog/editor/category/page/legal CRUD scope | PASS | Feature tests and real browser form/actions |
| Editorial review/evidence/approval/manual publication/corrections/withdrawal | PASS | Positive/negative workflow, preview/public output, history checks |
| Current-scope global frontend integration and metadata | PASS | Settings regression, CMS public assertions, published browser checks |
| MySQL integrity/ERD/atomicity/no duplicate architecture | PASS | Existing integrity suite, unchanged 14 migrations/38 tables, rollback/concurrency |
| Authentication/RBAC/validation/XSS/CSRF/private cache | PASS | Existing security suite plus CMS attacks, live revocation and real CSRF |
| Locked visual identity and responsive usability | PASS for phase scope | Existing shell, viewed captures, 130 recorded geometry checks; owner launch sign-off still pending |
| Tests, defect retests, prior regression and documentation | PASS | 88/1562, browser result files, synchronized existing documents |
| Boundary preserved | PASS | No upload/AI/social/ad activation, destructive automation or deployment |

### Q. Phase 09 Readiness

The verified CMS is ready for authorized Phase 09 media work: it already references the existing Media entity and rejects unavailable/private/uncleared images. Phase 09 must supply validated uploads, metadata/rights management, R2 access and delivery, image processing/optimization, reference protection and provider failure tests. Live R2 compatibility is not claimed. Phase 09 has not been started.

Final cleanup: the isolated QA server on port 8008 was stopped; fixture credentials/state and synthetic media were removed. No new development/production administrator account was left behind. Final syntax verification passed for all 28 changed PHP source/test files (excluding Blade, which also compiled successfully); Pint passed on those same paths.


No tests have been executed on an application at this planning stage. The build agent must produce evidence for every applicable gate, never fabricate PASS. Test with disposable fixtures, approved sandbox accounts and a real browser; do not make live social posts, paid AI requests or ad clicks without permission.

## Test matrix
| ID | Coverage | Required checks |
|---|---|---|
| QA01 | Environment/build | PHP/Composer compatibility, dependencies, assets, config, routes, migrations |
| QA02 | Database/ERD | Foreign keys, uniqueness, nullability, state transitions, concurrent publish, rollback, query plans, backup restore |
| QA03 | Public routes | HTTP status, published data, all navigation, search/category/pagination, article, stories, blog, FAQ, RSS, legal, errors |
| QA04 | Page editability | Inventory every public route; admin edit -> preview -> publish -> public DOM/cache/SEO -> restore; invalid and unauthorized cases |
| QA05 | Admin | Every button/form/link/action, list/filter/pagination, validation, role permissions, error/empty states, no fake success |
| QA06 | AI/editorial | Evidence, malformed output, false sources, conflicts, duplicate, rights, schedule overlap, timeout, quota, no unsafe auto-publish |
| QA07 | Social | Post-commit trigger, unique jobs, disabled platform, partial failure, 429, unknown result, retry/reconcile, sandbox proof |
| QA08 | R2 | Upload, MIME, rights, access control, missing object, replacement, cache, unavailable storage |
| QA09 | Ads | Enabled/disabled, slot IDs, blocked script/no fill, interstitial dismissal, focus, overlay/z-index, CLS, consent where applicable |
| QA10 | SEO | Canonical, title/description, schema, hreflang if enabled, XML sitemap/news/RSS, robots, status and crawlability |
| QA11 | Browser/responsive | Real Chromium plus Firefox/WebKit as available; 320/375/768/1024/1440 px representative widths; actual mobile if available; zoom/reflow, keyboard, contrast |
| QA12 | Security | Auth, CSRF, IDOR, XSS, SSRF, upload, secrets, rate limits, cache isolation, dependency audit |
| QA13 | Performance | Cold/warm cache, ads on/off, query profile, web vitals, waterfall, layout stability |
| QA14 | Operations | Scheduler/worker, restart, backup/restore, deployment smoke, rollback |

## Browser execution protocol
Start the actual application in an isolated test environment, create deterministic test content, sign in with test credentials and navigate all registered routes. Inspect DOM, visual screenshot, computed layout, console and network. Test real interactions: click, type, submit, invalid input, edit and publish, back/forward, refresh and mobile touch/keyboard where available. Assert persisted DB state and matching public UI; compare reference layouts, no overflow, blink, duplicate overlays or broken images. Test failure/retry with controlled network/provider stubs; inspect HTTP codes and unexpected JS errors. Record browser version, viewport, screenshot/log path and outcome. Automation may use an approved browser tool; manual real-browser checks supplement it. If real browser cannot run, mark NOT RUN and block browser acceptance.

## Systematic debugging cycle
1. Reproduce on known revision with exact steps and inputs; capture error/log/network evidence safely.
2. Classify severity and trace UI -> request -> controller -> service -> database/provider -> response; isolate root cause, not symptom.
3. Apply smallest authorized correction; do not suppress exceptions or bypass validation merely to pass tests.
4. Add regression test; rerun affected tests, then required prior phase gates. Verify in browser for UI defects.
5. Record before/after evidence, affected files, result and remaining risks. If fix exceeds scope, document blocker and seek approval.

## Evidence format
`Test ID | phase | environment | command / browser steps | expected | actual | PASS/FAIL/NOT RUN | evidence | defect/fix | rerun`. Run appropriate Laravel tests (e.g. `php artisan test` once installed), lint/static checks, Composer audit and real browser suite; verify actual commands against environment. Keep secrets out of screenshots/logs. Critical/high defects block phase/launch; medium/low exceptions need explicit owner acceptance. Final audit reruns all applicable QA IDs and previous phase gates, not just latest changes.

## Phase 01 foundation execution record (2026-12-04)
- `php artisan test` (`tests/Unit/ExampleTest.php`, `tests/Feature/ExampleTest.php`, `tests/Feature/FoundationTest.php`): **9 passed (52 assertions)** covering `P01-T01`–`P01-T10` without requiring an unauthorized SQLite or MySQL database (`phpunit.xml` SQLite override removed).
- `P01-T11` (Database connectivity): **NOT RUN** (owner explicitly kept `D01` pending until Phase 02).
- `P01-T12` (Browser smoke test): **PASS** via real Chromium (`158.0.0.0`, Playwright MCP) on `http://127.0.0.1:8000/` at `1440×900` and `375×812` (all 6 local requests `200`, 0 console errors, 0 external CDN calls on `/`, jQuery `3.8.0` & Bootstrap `5.3.9` toggle verified, 0 horizontal overflow; `/up` `200`, `/.env` `404`). Note: Laravel's built-in `vendor` `/up` template still loads upstream CDN assets; public app templates do not.

## Phase 02 database & regression execution record (2026-12-04)
- Executed against isolated MySQL `8.4.9` (`news_app_test`) via `.env.testing` (no SQLite fallback):
  - `php artisan test` (`ExampleTest`, `FoundationTest`, `DatabaseIntegrityTest`, `MigrationLifecycleTest`): **22 passed (258 assertions)** covering `P02-T01`–`P02-T29` (MySQL connectivity/isolation, fresh/rollback/reapply migrations, PK/FK integrity, unique constraints, `SchemaRules`, mass assignment, encryption/redaction, global Unicode/UTC, InnoDB transactions, deletion rules, reference seeder idempotency, and Phase 01 regression).
  - Real Chromium browser regression (`P02-T30`): **PASS** (`1440×900` & `375×812`, `GET /` `200`, 0 console errors, 0 overflow, `/up` `200`, `/.env` `404`, `storage/logs/laravel.log` empty).
  - Full CLI rollback rehearsal (`php artisan migrate:rollback --env=testing --step=14` + reapply) and MySQL `SHOW TABLE STATUS` (`38/38` `InnoDB` + `utf8mb4_unicode_ci`) + `EXPLAIN` (on empty/synthetic table) verified.

## Phase 03 core backend, API & browser verification record (2026-12-04)
- Executed against isolated MySQL `8.4.9` (`news_app_test`) via `.env.testing`:
  - `php artisan test` (`ExampleTest`, `FoundationTest`, `DatabaseIntegrityTest`, `MigrationLifecycleTest`, `CoreBackendFoundationTest`): **29 passed (434 assertions)** covering `P03-T01`–`T26` (route uniqueness, HTTP method enforcement `405`, DI container service resolution, published-only visibility, public/operational setting separation, atomic cache invalidation, `AuditLogService` secret redaction, request validation/sanitization, XSS/URL filtering, reserved route guards, global correlation UUID + security headers even on `404`/`405`, `no-store` API caching, zero exposed `/admin` routes, safe JSON exceptions `404`/`405`/`409`/`422`/`503` without SQL/trace leaks, and `api-public` rate limiting `429`) plus full Phase 01 & 02 regressions.
  - Code quality & dependency checks: `pint --test` (Phase 03 PHP targets) passed (`exit 0`), `composer validate --strict` passed, `composer check-platform-reqs` passed (`PHP 8.5.13`), `composer audit` found 0 advisories.
  - Real Chromium browser verification (`P03-T27`, `P03-T28`) on `http://127.0.0.1:8000`: `/` (`1440×900` & `375×812`) returned `200`, `lang="en"`, `dir="ltr"`, `0` console errors, `0` horizontal overflow, all 5 local assets `200`, `"Toggle Foundation Check"` interactive DOM state verified, `/api/v1/system/status` & `?locale=bn` returned `200` JSON with `X-Request-ID` & `no-store`, `?locale=zz` & `?locale=ar` returned `422`, `POST /api/v1/system/status` returned `405`, `/admin` & `/.env` returned `404` with global `nosniff` + `SAMEORIGIN` headers, and `/up` returned `200`. `storage/logs/laravel.log` contained only intentional negative-test exception logs (`testing.ERROR` with `correlation_id`).

## Phase 04 authentication, RBAC & browser execution record (2026-12-04)
- Executed against isolated MySQL `8.4.9` (`news_app_test` / `news_app_dev`):
  - `php artisan test` (`ExampleTest`, `FoundationTest`, `DatabaseIntegrityTest`, `MigrationLifecycleTest`, `CoreBackendFoundationTest`, `AuthenticationAndRbacTest`): **36 passed (615 assertions)** covering `P04-T01`–`T39` (login availability, valid/invalid/disabled/ungranted login rejection, generic non-enumerating errors, session regeneration, POST logout invalidation, RBAC permissions/Policies/Gates, privilege escalation & last-owner lock protection, live revocation & mid-session disable termination, stale `AuthenticateSession` password-hash invalidation, `PreventRequestForgery` CSRF verification outside unit-test bypass, dual-key throttling `429` & reset, safe internal redirect validation, Bcrypt 72-byte limit & password change device logout, config-gated password recovery tested locally via `Notification::fake()`, CLI `app:provision-admin`, SQL/XSS sanitization, `role_user` composite PK enforcement, and zero secret leaks in `audit_logs` / `laravel.log`). Phase 03's `GET /admin` assertion was updated from `404` to `302 -> /admin/login` (JSON `401`), while `/admin/pages`, `/admin/articles`, and `/api/v1/admin/settings` remain `404`.
  - Code quality & dependency checks: `pint --test` passed (`exit 0`), `composer validate --strict` valid, `composer check-platform-reqs` passed (`PHP 8.5.13`), `composer audit` `0` advisories.
  - Real Chromium browser verification (`P04-T40`) on `http://127.0.0.1:8000`: verified guest redirect `/admin -> /admin/login`, empty submit & disabled-account generic error banner, HttpOnly session cookie exclusion from `document.cookie`, owner login -> `/admin`, `Access & Permissions`, `Password Security`, POST `/admin/logout` + browser Back-button `no-store` protection, scoped-account hidden nav + direct `/admin/security/permissions` `403` enforcement, responsive mobile (`375×812`) & desktop (`1440×900`) checks (`0` overflow, `0` unexpected JS/console errors), public `/` & `/api/v1/system/status` `200`, and zero passwords in `storage/logs/laravel.log`. Ephemeral browser test accounts were deleted after testing (`DEV_USERS=0`).
  - Live SMTP password reset delivery (`D03`), production HTTPS cookie flags (Phase 22), and final visual reference matching (`D08` Phase 05) remain **NOT RUN / PENDING**.

## Phase 05 design analysis, browser baseline & regression record (2026-12-04)
- **Design reference gate (`P05-T01`–`T06`, `T27`):** **BLOCKED** — verified `E:\news new\design\` does not exist and zero `.webp` or `.make` files exist in `E:\news new\` (`Frontend-Reference.webp` / `gofullpage-localhost-3000-en-2026-12-01-01_58_16(1).webp` and `News Publishing Dashboard(1).make` missing). Phase 06 & Phase 07 visual implementation remain blocked pending `design/` assets (`D08`).
- **Non-visual architecture, editability & policy mapping (`P05-T07`–`T23`, `T26`):** **PASS** — synchronized component traceability, 17 seeded public page mappings to Phase 02 DB tables and Phase 04 RBAC permissions, red/white/black button/list admin contract, responsive target widths (`320`–`1920`), WCAG 2.2 AA, Bootstrap 5 stacking, non-intrusive ad slot plan, SEO SSR & asset plans across `UI_UX.md` and `FRONTEND.md`.
- **Browser baseline (`P05-T24`):** **PASS** via Playwright Chromium on `http://127.0.0.1:8000` at Tablet (`768×1024`: `/` `200`, `/api/v1/system/status` `200`, `/admin -> /admin/login` `200`, all local vendor/custom CSS & JS `200`, `0` console errors, `0` horizontal overflow) and Small Mobile (`320×640`: `0` horizontal overflow on `/admin/login`), complementing Phase 04 `1440×900` & `375×812` captures.
- **Previous-phase regression (`P05-T25`):** **PASS** — `pint --test` passed (`exit 0`), `composer audit` `0` advisories, and `php artisan test` passed **36 passed (615 assertions)** across Phases 01–04.

## Phase 06 acceptance-gate verification & test-environment isolation fix record (2026-12-04)
- **Design-reference gate (Phase 06 Sections 04/06; carry-over of `P05-T01`–`T06`, `T27`):** **BLOCKED** — re-verified `E:\news new\design\` does not exist and zero `.webp`/`.make`/image assets exist anywhere in the workspace. No Phase 06 public UI implementation was started; no visual tokens, screenshots or design measurements were fabricated.
- **Defect discovered (host environment, not application code):** initial `php artisan test` run failed **24 failed / 12 passed (128 assertions)**. Root cause: this execution host injects the workspace `.env` values (`APP_ENV=local`, `DB_DATABASE=news_app_dev`, `SESSION_DRIVER=database`, `CACHE_STORE=file`, etc.) as real process environment variables (confirmed absent from HKCU/HKLM registry, i.e. per-process injection). PHPUnit non-forced `<env>` entries and Laravel's immutable Dotenv cannot override real env vars, so `.env.testing` was masked: the suite booted as `local`, failed the `news_app_test` isolation assertions, and lost the unit-test CSRF bypass (`419` on POST).
- **Root-cause fix (minimal; no assertion weakened, no secrets in tracked files):** added `tests/bootstrap.php` (requires Composer autoload, then force-loads the gitignored `.env.testing` via `Dotenv::createMutable` when present); `phpunit.xml` now uses that bootstrap and sets `force="true"` on every `<env>` entry. Test assertions and application code unchanged.
- **Rerun:** `php artisan test` → **36 passed (615 assertions)** against isolated MySQL `8.4.9` `news_app_test` (full Phases 01–04 regression incl. generic login error rendering, CSRF, throttling, RBAC, session pinning, migration rollback/reapply). `pint --test tests/bootstrap.php` passed; `composer validate --strict` valid; `composer check-platform-reqs` passed (PHP `8.5.13`); `composer audit` `0` advisories.
- **Real Chromium gate smoke (Playwright `1.65.2`, Chromium build `1255`) on `http://127.0.0.1:8000`:** `/` `200` at `1440×900` and `375×812` with `0` horizontal overflow; `/up` `200`; `/.env` `404`; guest `/admin` → `/admin/login` `200`; invalid credentials stayed on the login page with the generic alert “The provided credentials are invalid or your account is not authorized for administrative access.” and no stack-trace/SQL/path leak; `0` page errors, `0` failed requests; the single console error was the intentional `/.env` `404` probe. Server access log confirms all local CSS/JS assets `200`. Evidence: `storage/app/browser-evidence/phase06/` (`gate-smoke.cjs`, `results.json`, 3 screenshots; gitignored).
- **Phase 06 test matrix (`P06-T01`–`T45`):** **NOT RUN / BLOCKED** — public frontend implementation is blocked pending the `design/` references (`D08`); no public CMS routes exist yet beyond the Phase 01 foundation `/`.
- **Infrastructure note:** the approved isolated MySQL instance was found stopped and was restarted non-destructively (`"C:\Program Files\MySQL\MySQL Server 8.4\bin\mysqld.exe" --defaults-file="C:\Users\User\AppData\Local\NewsAppMysql84\my.ini"`); it remains listening on `127.0.0.1:3307`. The temporary `php artisan serve` used for the smoke test was stopped afterwards.

## Phase 05.1 corrective re-audit record (2026-12-04)
- **Design-availability re-check:** **BLOCKED** — fresh workspace-wide search confirmed `E:\news new\design\` still absent and zero `.webp`/`.make` files present; `P05-T01`–`T06` and `T27` remain owner-dependent (`D08`). No repeated failing checks beyond this single fresh verification.
- **Previous-phase verification:** Phase 04 login error-rendering, login/logout, RBAC and session security confirmed green; no unresolved previous-phase defect. No separate “Phase 04.1” record exists in the workspace; actual Phase 04 state verified directly.
- **Automated regression (fresh run):** `php artisan test` → **36 passed (615 assertions)** on isolated MySQL `8.4.9` `news_app_test`; the entry-1.8 forced-env isolation mechanism (`tests/bootstrap.php`, `phpunit.xml force="true"`) verified effective.
- **Browser regression:** same-session real-Chromium gate-smoke evidence reused (`storage/app/browser-evidence/phase06/`, Playwright `1.65.2`): `/` `200` at `1440×900`/`375×812` (0 overflow), `/up` `200`, `/.env` `404`, guest `/admin` → `/admin/login`, generic login error without diagnostics leak, 0 page errors, 0 failed requests. No application code changed since that run; no duplicate browser execution performed.
- **Phase 05 classification:** `P05-T07`–`T26` **PASS** (20 requirements); `P05-T01`–`T06`, `T27` **BLOCKED** (7 requirements, root cause: design assets never supplied).

## Phase 05.2 D08 final resolution & design-gate PASS (2026-12-04)
- **Design-reference gate (`P05-T01`–`T06`, `T27`):** **PASS** — owner-supplied assets present at `E:\news new\design\`:
  - Frontend: `gofullpage-localhost-3000-en-2026-12-01-01_58_16.png` (PNG 1920×2737, SHA256 `4CE18150…B53258`).
  - Admin: `News Publishing Dashboard.make` (ZIP OK, 9 entries, SHA256 `A9EE4F7E…B8EA6B`); static exports under `storage/app/design-inspection/` (admin screen 2560×2160, thumbnail 400×353).
- **Inspection evidence:** integrity (magic bytes + hashes), System.Drawing dimensions/pixel samples, WinRT OCR region text; locks recorded in `docs/UI_UX.md` Phase 05.2. Prototype navy/blue accents overridden by approved red/white/black admin contract. Demo content excluded from implementation.
- **Targeted regression:** `php artisan test --filter=AuthenticationAndRbacTest` → **7 passed (168 assertions)**. Prior full suite **36 passed (615 assertions)** and Chromium gate-smoke evidence remain authoritative; no unnecessary full re-run.
- **Phase 05 classification (final):** all mandatory Phase 05 requirements **PASS** (27/27). `D08` **RESOLVED**. Phase 06 public UI implementation remains **NOT RUN** pending owner authorization (design gate cleared).

## Phase 06 public frontend execution record (2026-12-04)
This section supersedes the “NOT RUN / BLOCKED” matrix note above. Historical blocker entries stay in place.

- **Automated:** `php artisan test` after the final featured/latest CSS cap → **54 passed (903 assertions, 15.33s)** on MySQL `news_app_test`. `tests/Feature/PublicFrontendTest.php` is 18 of those tests and covers `P06-T01`–`T36` (homepage and foundation assets, branding, navigation, hero, search match/empty/invalid/XSS/SQL, categories, stories, featured news, latest order, All News pagination, article detail and rich-text safety, missing/draft/scheduled/withdrawn exclusion, legal pages and unpublished 404, footer and social links, media rights, empty database, dynamic metadata and non-production `noindex`, error status, content update without a full cache flush, admin protection, blog/news URL separation, locale switch). `P06-T37`–`T39` are the Phase 01–04 tests in the same run (authentication, database integrity, core backend). No tests were skipped.
- **Composer (same day, after the CSS cap):** `composer validate --strict` valid; `composer check-platform-reqs` passed on PHP 8.5.13; `composer audit` reported no security vulnerability advisories. Pint was not run in this closing pass.
- **Browser (`P06-T40`–`T44`):** Microsoft Edge headless `Edg/158.0.4370.45` through CDP against `http://127.0.0.1:8000`. Populated synthetic fixtures (headlines prefixed `[P06 Synthetic Fixture]`, removed afterward) exercised search, empty search, reflected XSS escaping, category, article, blog, All News page 2, about/privacy/faq/contact/editorial/corrections/terms, Bengali and English locale switch, 404, guest `/admin` → `/admin/login`, and mobile nav. Console errors: none, except the expected 404 document. Broken images: none. `href="#"` links: none. Contact forms: 0. Horizontal overflow: false on the measured widths.
- **Geometry (`P06-T42`):** post-cap remeasure at 375, 768, 1024, 1440, 1920. At 1920: shell 1650, header 114, hero 1570×334, featured image 635×395, latest cards 375, search control 44px tall, pills 36px, overflow false. Screenshots exist from the browser runs. The agent could not decode those PNGs or the design PNG, so this is a measurement comparison, not a viewed pixel match. No design-match percentage is claimed.
- **Performance (`P06-T45`):** one localhost navigation at 1440 before the CSS cap: DOMContentLoaded 108ms, load 109ms, TTFB 82ms, transfer 22761 bytes, 7 resources, layout-shift score 0. Populated homepage kernel log: 38 queries, 34.27ms, eager-loaded per section (not one query per card). Empty homepage after cleanup: HTTP 200, 3907 bytes, 12 queries / 8.02ms on the earlier empty kernel log. Lighthouse is not installed. These figures are a local lab baseline, not field Core Web Vitals.
- **Fixture cleanup:** dev content counts for locales, categories, articles, pages, media, settings, navigation items, and the fixture user returned to 0. Follow-up `GET /` was HTTP 200, 3907 bytes, h1 `News Web Application`, empty-state copy present, fixture strings absent.

## Phase 07 admin dashboard execution record (2026-12-04)
- **Automated:** `php artisan test` after Pint → **67 passed (1176 assertions, 22.10s)** on MySQL `news_app_test` (`127.0.0.1:3307`). `tests/Feature/AdminDashboardTest.php` is 13 of those tests (260 assertions in the earlier filtered run; the full run does not print a per-file assertion total). No tests were skipped or failed. The same run includes `PublicFrontendTest` (18), `AuthenticationAndRbacTest` (7), `DatabaseIntegrityTest` (12), `CoreBackendFoundationTest` (7), `FoundationTest` (7), and `MigrationLifecycleTest` (1).
- **Two defects fixed before that green run:** switching `actingAs()` inside one test logged the second user out because `AuthenticateSession` stores `password_hash_web`; the test now calls `flushSession()` before each user switch. Cache-Control was asserted as the four directives `no-store`, `no-cache`, `must-revalidate`, and `private`, because Symfony reorders the header. Middleware was not weakened.
- **Commands:** `php artisan route:list` → 45 routes, no `--columns` flag. Pint `--test` on the Phase 07 PHP paths reported 11 files; Pint then formatted only those files; the suite above is the retest. Project-wide Pint was not applied. Earlier in the phase, `composer validate --strict`, `composer check-platform-reqs` (PHP 8.5.13), and `composer audit` (no advisories) passed. They were not repeated after the style-only Pint pass.
- **Browser:** Microsoft Edge headless `Edg/158.0.4370.45`, CDP, `http://127.0.0.1:8000`. Guest `/admin` landed on `/admin/login`. A bad password stayed on the login page with the generic credential sentence and no exception text. A valid temporary owner reached Overview. Branding, Navigation, Homepage, Footer, SEO, Password, and Permissions each returned one `h1` and a CSRF token at 1440 with overflow false. A brand value of `<script>alert(1)</script>` stayed on the form with an error and was not present as a raw script tag. Saving hero text “Phase 07 Browser Heading” showed “Homepage settings saved.” and `/` rendered that `h1` without `admin-foundation`. Clearing it restored “News Web Application”. Navigation label “Browser Home” saved and, after the confirm checkbox, deleted. `GET /admin/news` was a safe 404. Logout returned to login, and a following `/admin` stayed on login. Console array was empty. Network list contained only that 404.
- **Widths:** dashboard overflow false at 320, 360, 375, 390, 414, 430, 768, 820, 1024, 1280, 1366, 1440, 1920. At 768 and above, `scrollWidth` equals `clientWidth` and both are 15px below the requested width. Public home was measured at 320, 375, 768, 1024, 1440, and 1920 while the temporary heading was still visible. Settings forms were overflow-checked at 1440 only.
- **Matrix:** P07-T01 through T42 and T50 map to the passing automated suite (dashboard, auth, permissions, branding, media ids, navigation, homepage, footer, SEO, cache, list search/filter/pagination, delete confirmation, XSS, SQL-safe search, mass assignment, CSRF, private cache, public regression, schema). P07-T43, T44, T46, and T47 are the Edge pass. P07-T45 is the computed-color and structure comparison; PNG pixels were not decoded. P07-T48 checked one `h1`, labels, and `noindex`; a full WCAG audit was not run. P07-T49 checked that the public HTML did not include admin CSS. News CMS, category CRUD, page CRUD, uploads, AI, social connections, ads, and advanced SEO are deferred, not failed.
- **Cleanup:** temporary owner removed from `news_app_dev`. Settings 0, navigation items 0, users 0. Reference seed kept (roles 3, pages 17, locales 2).
