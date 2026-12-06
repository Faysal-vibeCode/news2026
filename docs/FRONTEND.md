# Public Frontend & Editable Page Contract

**Settings → Footer → Social Media Links** controls the clickable icons in the public Follow Us block. Each of the 14 supported platforms has a corresponding icon. The footer renders enabled profiles in the reader's language and saved display order, using their configured destinations and accessible labels.

## Category catalog and primary navigation

The public category catalog at `/categories` lists active categories in CMS display order with their localized names, descriptions and listing links. Category visibility applies to the catalog, homepage pills and header links. English and Bengali requests use the category's active localized slug. Listings continue to show only articles eligible for public reading.

In **Categories**, **Add reference categories and menu** provisions AI News, Technology, Business, Sports and Entertainment and the localized header links for the active English and Bengali locales. The action requires both category and website settings permissions. It adds missing entries for the reference slugs and preserves existing matching links, including disabled links. Site owners manage category text, slugs and visibility in **Categories** and link labels, order and visibility in **Website Settings → Navigation**.

The reference Follow Us block is a standalone, localized footer section. It renders configured HTTPS profiles as 50 px icon tiles in their saved order. The RSS tile follows the existing enabled footer feed entry for the current language. The reference's outline marks include GitHub. Footer link groups and publishing-account settings keep their existing contracts.

Phase 22.2 adds local platform icons and localized accessible labels to the existing footer, retaining its two link columns, contact and branding settings, copyright, and conditional advertisement preferences. The approved design's About, Editorial Policy, Privacy, Blog, RSS, Contact, Corrections, Terms and FAQ destinations continue to come from the existing route and CMS configuration. Unpublished destinations stay hidden. Follow Us works independently of social publishing configuration and uses the saved HTTPS profile URL. [Acceptance](TESTING.md#phase-222-ai-news-editor-and-site-controls)

Phase 22.2 restores the approved footer link inventory through Footer settings. English and Bengali reference links use named routes, and blog and RSS can appear before the owner publishes legal copy. Existing footer and legal groups support stable custom CMS route keys and resolve only published translations. The description uses its own setting with the branding tagline as fallback. The wordmark, contact fields, reference columns, divider, copyright, optional social links and gated advertising surfaces keep the existing dark footer structure. [Footer acceptance](TESTING.md#phase-222-completeness-audit-and-footer-corrections)

Phase 19 gives the existing skip link a focusable main destination, adds Escape dismissal to mobile navigation and exposes the same links with scripting disabled in supporting browsers. Media cards with a photo use the destination headline as the link name. Placeholder-only cards retain their headline link. Bengali language controls, article labels and supported error messages use the active locale. [Browser acceptance](TESTING.md#phase-19-responsive-and-accessibility-verification)

Phase 18.1 delivers existing CSS and JavaScript with gzip when the Apache asset rule and compatible client are available. Stylesheets remain in the original order. Deferred scripts, CSP and image source selection keep the existing contracts. [Asset and mobile evidence](TESTING.md#phase-181-targeted-performance-validation)

Phase 18 minifies the compiled public CSS and shared JavaScript without changing layouts or vendor files. The existing npm asset sync emits content-version query values and requires Node only on the build machine. Article and listing image hints follow the responsive grid and retain native lazy loading for secondary cards. The system type stack and Bengali fallback stay in place. [Performance evidence](TESTING.md#phase-18-performance-optimization)

Phase 17.1 keeps the bare canonical stable on article and category routes when the reader has a different session language or no active locale is flagged as the site default. Invalid legacy translation paths are omitted from the document head. [Route coverage](SEO.md#phase-171-discovery-audit)

Phase 16 retains the search and article layouts. Public article citations use the existing source list. Browser and crawler views receive the same headline, summary, body, dates, references and visible provenance. [Phase 16 scope](SEARCH_OPTIMIZATION.md#phase-16-advanced-search-and-editorial-quality)

## Phase 15 discovery and metadata

Phase 15.1 keeps the same layout while switching published articles to their localized slugs, hiding unavailable managed menu links, and rendering explicit social card tags. The locale control falls back to the selected-language homepage when a published equivalent is unavailable. [Browser and accessibility scope](TESTING.md#phase-151-technical-seo-completeness-audit)

Existing public templates render canonical, robots, Open Graph and RSS discovery metadata without adding a public navigation surface. Article breadcrumbs use the visible category and headline. Translated card, category and navigation links include the resolved locale. The SEO settings form displays the configured origin and publisher and manages content redirects using the existing admin design. [Technical SEO](SEO.md#phase-15-technical-seo)

## Phase 14.1 AdSense runtime

Approved Google slots reuse the existing banner surfaces and editorial eligibility. One asynchronous loader is shared across eligible units, with viewport, consent and duplicate checks before initialization. The isolated loader uses a loopback fixture. Consent-dependent HTML remains private and no-store. [Serving conditions](ADS_MANAGEMENT.md#phase-141-serving-and-reporting)

## Advertising surfaces

The existing layouts expose top, left and right rails, in-article and bottom banner surfaces under request-level eligibility. Consent-off or runtime-off pages omit ad slots and the local ad asset. Rails require at least 1,440 CSS pixels. The English/Bengali preference sits in the footer on enabled public pages and is directly accessible. [Placement details](ADS_MANAGEMENT.md#inventory-and-controls)

## Phase 13.1 social integration (2026-12-05)

Published news continues to expose locale-qualified URLs, canonical metadata and the existing footer profiles. External publication uses only the exact approved revision and rights-cleared public media eligible for the configured destination.

## Phase 13 social distribution (2026-12-05)

The existing footer renders enabled public social profiles from Website Settings navigation. The save and render paths validate provider/profile URLs, and the footer retains its current structure. Article metadata uses the existing canonical and Open Graph fields. Social workers consume first-publication events independently of public rendering.

## Phase 12.1 corrective scope (2026-12-05)

Research screens add credibility criteria, claim suggestions, pair comparison, human adjudication, a bounded additional retrieval and developing-news context. Article editing links to claim assessment, duplicate candidates and independent risk endorsement. Automation settings expose review policy and secondary provider. The same admin layout and native disclosure controls are used.

## Phase 12 current implementation (2026-12-05)

No public template, design asset or stylesheet was changed. Draft-only outputs stay draft/pending and are excluded by existing visibility queries. In isolated tests an exact manually approved scheduled revision became visible through existing article/home/search paths, with existing attribution/media; correction publication did not duplicate the initial publication event. Retention preview/holds do not hide or delete any public content, change URLs or assign invented expiry timestamps. Production publication/retention behavior remains unactivated.

Conditional Phase 12 independent implementation passes isolated QA. Phases 09–12 remain PARTIALLY COMPLETE for outstanding live/policy/production acceptance. No real API/source/image/R2 call, production automated publication, destructive retention, provisioning or Phase 13 work. **152 tests / 2564 assertions PASS**. Current readiness classifications, evidence and consolidated Phase09–12 dependency register: TESTING.md. Earlier current-status sections are historical and apply to their stated scopes.

<!-- phase12-end -->

## Phase 10 implementation status (2026-12-04)

Public layout/assets are unchanged. Generated draft results are excluded by the existing published-and-verified queries from news URLs, home, listings and search. Saving generated content sets is_ai_assisted and the review disclosure, keeps draft/pending verification, and does not create publication/social events. Any later publication still requires the existing CMS editorial and media gates. No public AI generation UI, external model script or live image dependency was introduced.

Acceptance: PARTIALLY COMPLETE pending authorized live provider/model tests and deferred image/R2 prerequisites. Current A–Q report: TESTING.md. Earlier sections are historical.

<!-- phase10-end -->

## Phase 09 implementation status (2026-12-04)

Managed media renders from the approved public-domain configuration and verified manifest; ordinary public rendering performs no R2 HEAD/GET calls. Legacy cleared public/local images remain compatible. Shared x-media.image emits actual AVIF/WebP sources, fallback srcset/sizes, intrinsic width/height, async decode and native lazy loading. Article/page hero images are eager/high priority; branding is eager without a competing high priority. Secondary cards/stories remain lazy. Browser failure handling replaces missing images with an accessible placeholder of the retained aspect ratio.

Article cards, stories, article detail, page images, logo/favicon and home default OG image use the existing layout and existing settings/content. Public CSS was restored from a snapshot whose SHA256 matched the pre-phase baseline after sync:assets exposed an outdated source stylesheet; source and public stylesheet now both contain the locked design plus small media rules. No redesign was authorized. CDN/global latency and production cache HIT behavior are not proven by localhost delivery.

Current acceptance: PARTIALLY COMPLETE until actual owner-approved R2/private-public/CDN verification. Evidence and pending matrix: TESTING.md, Phase 09 A–Q report. Earlier phase records below are historical.

## Phase 08 current editability (2026-12-04)
Article/news/blog, category and page editors now complete the current CMS paths in the matrix below. Branding/navigation/hero/footer/default metadata continue to use the Phase 07 settings screens. Published articles drive Stories, News, Latest and All News using the existing flags and publication order; no new slider or reorderable layout was introduced. Page revisions manage public/legal bodies and FAQ items; Stories/Latest/All/Blog listing introductions and empty copy, and Search title/body/placeholder/empty message, now render saved page-section data. Home page metadata uses the page editor while hero/section visibility stays in Homepage settings. News/blog detail and category templates point to the corresponding content editor. RSS remains unimplemented in its later phase.

Additional approved informational/legal content can use the existing page model and `/pages/{slug}`; no per-page controller/table is created. Registered fixed routes keep their route keys. Missing article/page languages do not expose a pending translation. Article read queries require verified localized copy. Unconditional hreflang links were removed because a same-slug link does not prove a translated equivalent; complete reciprocal locale SEO remains Phase 17. Pending working revisions never replace public copy until publication. Previews retain the public layout, display a private-preview notice and omit article JSON-LD. The public shell/CSS and reference originals were not redesigned. Evidence: `TESTING.md` Phase 08.

Use Blade layouts, partials and semantic HTML5, Bootstrap 5, CSS and minified jQuery. Match the supplied screenshot; render dynamic data and no demonstration content. Public reading must work without JS except optional enhancements. Do not invent new page layouts before owner review.

## Public route/editor coverage matrix (proposed paths)
| Public surface | Admin editable fields | Rendering rules |
|---|---|---|
| Home `/` or approved locale root | Brand, hero title/subtitle/search labels, section titles, enabled items, approved ordering, links, story and featured selection | Preserve header/hero/pills/stories/news/latest/all/footer hierarchy |
| Category `/category/{slug}` | Name, slug, description, SEO fields, template display settings | Published category articles only, real pagination |
| News detail `/news/{slug}` | Headline, summary, body, author, category, media, source, SEO | Current published revision, correction dates, stable URL |
| Stories, Latest News, All News | Titles, intro, section labels, approved filters and display settings | Derived from published news; not duplicate copied content |
| Search `/search` | Page title, placeholder, empty-state copy | Validated query, pagination, escaped results; noindex internal search |
| Blog listing/detail | Title, description, entries, media, SEO | Use shared editorial workflow where suitable |
| FAQ | Title, structured question/answer items, metadata | Accessible controls if design requires them |
| About, Privacy, Terms, Editorial Policy, Corrections | Localized title, sanitized body, metadata, publication/revision dates | Owner-reviewed content, footer links |
| Contact | Business contact fields, labels, instructions, approved form settings | Valid links; if form is included, validation, rate limit and delivery checks |
| Required additional legal content | Approved structured pages or sections, metadata, effective date | Cookie/copyright/advertising content only as applicable |
| Shared header/footer | Logo, brand, navigation, language labels, footer links and contact information | Valid internal routes or safe external URLs |
| RSS and error pages | Feed name/description, error messages and navigation links | Machine-readable feed; preserve correct HTTP status |

## Editor behavior
Every public page created during build must register a route key and admin management path; new approved pages cannot pass acceptance without a matching editor. Separate editable content from fixed template/security logic. Validate required fields, slug, URL, locale, length, file type, content sanitization and allowable section keys; bounded layout customization only. Preview authenticated revision, save draft, publish atomically, invalidate public cache, show actual status and errors. Restrict disabling mandatory policies; confirm changes that affect URLs and retain redirect mappings. No raw PHP, JS or unrestricted HTML injection.

## Frontend implementation and accessibility
Use responsive grids, intrinsic image dimensions and accessible buttons/links. Reserve ad space and do not lazy-load the LCP hero image. Lazy-load below-fold images/ads where allowed. Preserve focus, keyboard navigation, labels, error messaging, contrast, text reflow and language attributes; avoid horizontal scrolling and unnecessary animation. Use `lang`, canonical and alternate links consistently with approved language rollout. Keep layout stable when ads/scripts fail or news is empty.

## Acceptance
For every route, edit a field via admin, preview, publish and verify public DOM in a real browser, cache behavior, SEO and authorization. Test all menus, language controls, links, category filters, search, pagination, Stories interaction, footer, ad close actions and errors. If interactions are not observable in the static reference, seek approval before defining materially different behavior. No dead buttons or placeholder URLs.

## Phase 05 Frontend-to-Backend Traceability & Planned Page Inventory (`P05-T12`–`T16`, `T23`)
*All CMS routes below remain unimplemented (`404`) until Phases 06–17. Visual design lock is established (`D08` resolved — see Phase 05.2 below and `UI_UX.md`). Database coverage uses verified Phase 02 tables and Phase 04 RBAC permissions.*

| Frontend Component / Public Route | Admin Management Section | Editable Fields | Database Entity | Backend Operation & Cache Invalidation | Validation & Permission | Planned Phase |
|---|---|---|---|---|---|---|
| Brand, Logo, Favicon, Header/Footer Labels | Settings & Branding | `key`, `scope_key`, `value`, `value_type` | `settings`, `media` | `SiteConfigurationService::upsertSetting` -> flush `site_config:{locale}:public` | `SchemaRules::settingRules()`, `InputSanitizer`, `settings.manage` | 06, 07 |
| Header, Footer & Legal Navigation | Navigation Manager | `menu_group`, `locale`, `label`, `route_key`, `url`, `sort_order`, `is_enabled` | `navigation_items` | Ordered menu sync -> flush `site_config:{locale}:public` | `normalizeSafeUrl`, `ReservedRoutes`, active locale, `settings.manage` / `pages.manage` | 06, 07 |
| Homepage Hero, Search Labels, Section Order/Visibility (`/` / `home`) | Pages & Section Manager | `title`, `settings_json`, `sort_order`, `is_enabled`, SEO fields | `pages`, `page_revisions`, `page_translations`, `page_sections` | Transactional draft/preview/publish -> flush public page/home cache | `SchemaRules::pageRules()`, `pages.manage` | 06, 07 |
| Category Filters & Listing (`/category/{slug}`, `category`) | Category Manager | `name`, `slug`, `description`, `seo_*`, `sort_order`, `display_settings` | `categories`, `category_translations` | Localized CRUD + unique `(locale, slug)` -> flush category/home cache | `SchemaRules::categoryRules()`, `articles.manage` / `categories.manage` | 06, 08 |
| Stories, News, Latest News, All News, News/Blog Detail (`stories`, `latest-news`, `all-news`, `news.detail`, `blog.*`) | News / Blog & AI Verification | `content_type`, `headline`, `slug`, `summary`, `body`, `category_id`, `featured_media_id`, `is_story`, `is_featured`, `verification_status`, `correction_reason` | `articles`, `article_revisions`, `article_translations`, `article_sources`, `article_media`, `media`, `publication_events` | Verified publish / correction + outbox transaction -> flush article/listing cache | `SchemaRules::articleRules()`, `InputSanitizer::sanitizeBasicRichText`, `articles.manage` / `articles.publish` | 06, 08, 11, 12 |
| Internal Search (`/search`, `search`) | Pages & Search Labels | `title`, search placeholder & empty-state settings (`robots_directive = noindex,follow`) | `pages`, `page_translations`, `articles`, `article_translations` | Read-only SSR query (`throttle:search` 30/min), escaped output | Bound pagination `1`–`50`, trimmed query, `pages.manage` | 06, 07, 15 |
| Informational & Legal Pages (`about`, `contact`, `faq`, `editorial-policy`, `corrections`, `privacy-policy`, `terms`) | Public & Legal CMS | `title`, `slug`, `body_sanitized`, `effective_at`, FAQ JSON, SEO metadata | `pages`, `page_revisions`, `page_translations`, `page_sections` (`contact_submissions` deferred pending `D04`) | Draft -> preview -> publish; block deleting `is_system_mandatory`; optional `redirects` | `SchemaRules::pageTranslationRules()`, `sanitizeBasicRichText`, `pages.manage` / `legal.manage` | 06, 07, 08 |
| Banner & Interstitial Ads | Ad Manager | `provider_key`, `slot_identifier`, `safe_config_json`, `device_visibility`, `frequency_cap_minutes`, `is_active` | `ad_placements`, `ad_configurations` | Slot toggle/config save -> invalidate ad config cache | `SchemaRules::adConfigurationRules()`, no raw `<script>`, `ads.manage` | 14 |
| RSS (`rss`), Sitemaps & Robots | SEO & Feeds Manager | Feed metadata, canonical/robots defaults, redirects | `pages`, `articles`, `redirects`, `settings` | Dynamic XML/feed cache invalidation on publish/redirect change | `SchemaRules::redirectRules()`, `seo.manage` / `settings.manage` | 15, 17 |

## Phase 05.2 reference-confirmed rendering contract (2026-12-04)
- Design references supplied and inspected (`D08` resolved); verified tokens, geometry and component inventory locked in `UI_UX.md` (Phase 05.2 section). The traceability matrix above is confirmed 1:1 against the reference: header/nav/language → `settings` + `navigation_items`; hero/search labels/section order → `pages` + `page_sections`; category pills & listing → `categories` (+translations); Stories circular avatars → `articles.is_story`; News featured split → `articles.is_featured` + `featured_media_id`; Latest News cards → publication-timestamp ordering; All News grouped rows → category-grouped published listings; footer brand/contact/links/copyright → `settings` + `navigation_items` (footer group).
- **Demo-content exclusion (mandatory):** reference demonstration headlines (“E2E Expiring AI News …”), demo summaries, “Newsroom Admin”, `newsroom@example.com`, “Daily News Portal” branding, floating debug badges and gradient placeholder art must never be copied into seeds, views or fixtures. Empty states use approved fallbacks, never fabricated news.
- Rendering rules unchanged: SSR Blade, escaped output, sanitized rich text, published-only visibility, eager loading, bounded pagination, LCP image eager + below-fold lazy, reserved ad slots (Phase 14), `noindex` internal search.

## Phase 06 implemented public frontend (2026-12-04)
The matrix above is the editability contract. Public rendering now exists. Administrative create/edit screens do not. Phase 07 owns those screens. RSS, sitemaps, and `robots.txt` remain Phases 15 and 17. Cookie Policy and Advertising Disclosure are not in the page registry. Contact is CMS body only; `contact_submissions` stays deferred pending `D04`. No contact form is rendered.

| Public page | Route name | Blade | Data source | Status |
|---|---|---|---|---|
| Home | `home` | `frontend/home.blade.php` | settings, navigation, pages/sections, categories, articles | Rendering verified. Admin editor pending |
| Search | `search.index` | `frontend/search/index.blade.php` | articles (headline or summary), page labels | Verified. `noindex`. Throttle 30/min |
| Category | `categories.show` | `frontend/categories/show.blade.php` | categories, articles | Inactive or missing category returns 404 |
| News detail | `news.show` | `frontend/articles/show.blade.php` | articles, translations, media, sources | Draft, scheduled, withdrawn, and unverified articles return 404 |
| Stories / Latest / All News | `stories.index`, `latest-news.index`, `all-news.index` | `frontend/listings/index.blade.php` | articles | Server pagination, 12 per page |
| Blog list / detail | `blog.index`, `blog.show` | listing + article templates | articles where `content_type=blog` | Separate from news URLs |
| FAQ, About, Contact, Editorial Policy, Corrections, Privacy, Terms | `pages.*` | `frontend/pages/show.blade.php` | pages, translations, sections | Unpublished pages return 404. Approved legal copy is not loaded; publication readiness is pending |
| Locale switch | `locale.switch` | header forms | locales | Shown only when more than one active locale exists |
| 403, 404, 429, 500, 503 | framework | `errors/*.blade.php` | — | Status preserved. No exception text |

Layout: `layouts/frontend.blade.php` (extends the foundation asset contract). Partials: `header`, `footer`, `search-form`, `category-pills`, `story-list`, `article-card`. Ad slot: `components/ad-slot.blade.php` emits a comment only. Public controllers live under `app/Http/Controllers/Public/`. Presentation helpers: `PublicSitePresenter`, `PublicNavigation`, `PublicMediaPresenter`, `PublicArticlePresenter`, `PublicContentResolverService`. Visibility uses `Article::scopePubliclyVisible`. `Article::scopePublished()` is unchanged. Local media uses the `public` disk until Phase 09 R2. Dev database content tables were returned to empty after synthetic browser fixtures were removed.

## Phase 07 public fields an administrator can save (2026-12-04)
The Phase 06 table above remains the page inventory. These website-wide fields now have a working admin form. Article bodies, category records, and legal-page bodies do not.

| Public piece | Admin route | Stored in | Public result verified |
|---|---|---|---|
| Brand name, tagline, copyright, public contact | `admin.settings.branding` | `settings` `site.brand_name`, `site.tagline`, `site.copyright_text`, `site.public_email`, `site.public_phone`, `site.public_address` | Feature test renders saved brand text |
| Logo and favicon | same | `site.logo_media_id`, `site.favicon_media_id` | Only a public, cleared, existing image id is accepted |
| Header, footer, legal, and social links | `admin.settings.navigation` | `navigation_items` | Create, disable, and confirmed delete change the public menu |
| Hero heading, support text, search labels, section visibility and titles | `admin.settings.homepage` | `site.hero_*`, `site.search_*`, `site.section.{key}.*` | Browser: temporary heading appeared on `/` and was then cleared. Automated test covers search labels and visibility |
| Default title, description, share title, share description | `admin.settings.seo` | `site.default_meta_*`, `site.social_share_*` | Used when the home page has no own metadata |

Homepage section order stays header, hero, categories, stories, news, latest news, all news, footer. Admin CSS is not linked from the public layout. An Edge check of `/` after a settings save did not find `admin-foundation` in the HTML.
