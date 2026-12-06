# Technical, On-Page & News SEO

The admin SEO & AI form stores localized profiles by same-site public path. SEO/meta supplies the description, AEO and GEO supply WebPage JSON-LD, and SXO controls the social preview. The banner uses a rights-cleared media selection. The code field accepts a WebPage JSON-LD object containing @context, @type and name. The application constructs the public JSON-LD using the page URL and validated fields. Profiles cannot change canonical URLs, indexing rules or publication state.

Phase 19 retains server-rendered article headings, canonical URLs and reciprocal language links during keyboard navigation and language switching. The new skip link and menu behavior leave crawl-visible content in the same page structure. [Language and discovery regression](TESTING.md#phase-19-responsive-and-accessibility-verification)

Phase 18 preserves visible, server-rendered canonical documents and live publication eligibility. News and standard XML, RSS, robots, hreflang and Discover image rules still use the existing discovery workflow. The performance changes add no field, ranking or indexing claim. [Acceptance evidence](TESTING.md#phase-18-performance-optimization)

## Phase 17.1 discovery audit

Production News XML requires an HTTPS canonical origin in the application configuration. Local HTTP remains available to isolated tests. Standard XML rules, the original publication date and the 48-hour window use the approved Phase 17 contract. Discovery and the language switch validate stored slugs against the CMS rules. Public article cards omit stored slugs that point to nested paths. When no active locale is flagged as default, the first active locale by sort order and ID supplies the same bare canonical to the renderer, News XML and reciprocal language links. [Audit and defect retests](TESTING.md#phase-171-news-discover-and-international-seo-audit)

| Public route family | Language annotation policy |
|---|---|
| Individual news and blog posts | Reciprocal en/bn links and self-references for eligible translations of the same article. Missing, invalid, unverified, inactive, noindex and overridden canonicals are omitted. |
| Category listings | The first page uses equivalent active translations of the same category. Later pages keep their own language-qualified canonical because the sets of articles can differ by language. |
| Homepage, stories, latest news, all news and blog index | Existing locale-specific canonicals. Editorial homepage sections and archive membership can differ, so translations are outside the approved article/category annotation scope. |
| About, Contact, Editorial Policy, Corrections, Privacy Policy, Terms, FAQ and custom pages | Published localized content and canonicals. Informational and legal variants have no approved annotation policy. |
| Search, advertising preferences, errors and protected previews | No language annotation group. Search and preferences retain their indexing and privacy boundaries. |
| Robots, News XML, general XML, RSS, health, API and static assets | Resource responses. HTML language annotations apply to the published page documents. |

Use explicit en/bn codes on qualifying equivalents. The site has no designated language-neutral fallback destination for those pairs, so x-default is omitted. [Google localized page guidelines](https://developers.google.com/search/docs/specialty/international/localized-versions)

## Phase 17 news and international discovery

`/news-sitemap.xml` indexes root-level numbered News XML files. Each file has at most 1,000 entries from the previous 48 hours, including the exact cutoff. Each entry uses its original publication timestamp, localized visible headline, and canonical URL. The shared public visibility scope excludes unpublished, withdrawn, unverified, future or expired articles. Verified, indexable translations in enabled English and Bengali locales are eligible. Blog posts and translations with another valid canonical are excluded. With no valid configured publisher or suitable news, the first file is a valid empty feed. The approved publication name comes from `SEO_PUBLISHER_NAME`. The News XML value omits parenthetical text and is limited to 190 characters after normalization. Confirm the Google-visible name before submission. [Google News sitemap requirements](https://developers.google.com/search/docs/crawling-indexing/sitemaps/news-sitemap)

English and Bengali article, blog and first-page category equivalents use absolute reciprocal HTML `hreflang` links and include their own canonical URL. The relationship comes from the same article or category ID and an eligible translation in each language. Bare detail and category URLs resolve to the default site language. Other versions use `?locale=…` with their own slug. Single-language, paginated category, unpublished, noindex and canonical-duplicate pages are excluded from alternate groups. Language-independent fallback targeting remains unset. [Google localized-page guidance](https://developers.google.com/search/docs/specialty/international/localized-versions)

`NewsArticle` continues to use the visible headline, saved publication and validated correction times, confirmed publisher where configured, actual byline and verified public citations. Use approved About, Contact, Editorial Policy and Corrections content for real ownership, author and editorial transparency. [Article structured data](https://developers.google.com/search/docs/appearance/structured-data/article) · [Google News transparency policies](https://support.google.com/news/publisher-center/answer/6204050)

The news sitemap advertisement and large image preview settings default off. The D10 crawler controls are separately gated. [Deployment controls and measurement](DEPLOYMENT.md#phase-17-production-discovery)

Phase 16 extends NewsArticle and BlogPosting with public verified citation links, content language and the eligible visible category. Canonical URLs, significant corrections, publisher omission and preview protections retain their existing contracts. D10 and provider-specific preview preferences are pending. [Structured data and crawler decisions](SEARCH_OPTIMIZATION.md#phase-16-advanced-search-and-editorial-quality)

## Phase 15.1 audit corrections

Production requests require the hostname configured in `APP_URL`. Trusted proxies may supply client IP, HTTPS and port metadata. Forwarded host and standardized Forwarded authority are excluded. The language switch validates the exact previous origin, resolves a verified equivalent article, localized category or published page, and falls back to the selected-language homepage when no equivalent exists. The default RSS feed is session-independent. [Phase 17 language annotations](#phase-17-news-and-international-discovery)

Titles distinguish pagination pages. Descriptions fall back to visible published text where a page has no manual description or article summary. Editorial overrides can repeat and empty categories can lack suitable copy. Custom page canonicals use the stored slug. Managed navigation excludes unavailable legal pages and resolves localized category links. Corrected dates used in article HTML, JSON-LD and sitemap XML must fall between publication and the current time.

The live Search Console property, D10 crawler policy, and production origin, rewrite and cache verification remain open. No sitemap was submitted and no indexing or ranking result was measured. [55-item acceptance inventory](TESTING.md#phase-151-technical-seo-completeness-audit)

Official guidance reviewed on 2026-12-05. [Google crawling and indexing](https://developers.google.com/search/docs/crawling-indexing) · [Meta descriptions](https://developers.google.com/search/docs/appearance/snippet) · [Sitemap limits and dates](https://developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap) · [Google structured data](https://developers.google.com/search/docs/appearance/structured-data) · [Schema.org NewsArticle](https://schema.org/NewsArticle) · [Laravel request and proxy settings](https://laravel.com/docs/13.x/requests#configuring-trusted-proxies) · [Search Console ownership verification](https://support.google.com/webmasters/answer/9008080)

## Phase 15 technical SEO

Public canonicals and Open Graph URLs use the configured `APP_URL` origin. The application preserves the base paths for the default language and uses an explicit `?locale=CODE` for translated URLs. Translated links work without an existing locale session. Existing session-based navigation remains compatible. Session-dependent translated responses use private, no-store. Subsequent listing pages use their own canonical and drop unrelated parameters. Malformed page values return 400, and out-of-range pages return 404. Editorial canonical overrides are constrained to the exact configured origin and an eligible public destination.

`/robots.txt` is rendered by Laravel. Production advertises `/sitemap.xml` when the configured origin is HTTPS. Non-production HTML and discovery responses use noindex. Authentication, editorial visibility, and media permissions protect private content. The XML sitemap indexes bounded locale and resource shards. `/rss.xml` lists up to 50 recent indexable articles for the resolved locale. Discovery uses current published data, omits noindex and unverified content, and avoids advertising duplicate canonical sources. D10 AI crawler policy remains an owner decision.

NewsArticle and BlogPosting identify the same URL as the HTML canonical and Open Graph metadata. The visible byline, publication date, significant corrections and rights-cleared images supply article structured data. Publisher markup requires an owner-verified name in `SEO_PUBLISHER_NAME`. The existing category link and article heading supply breadcrumb markup. Private previews omit structured data.

Authorized owners can save, update or disable existing path mappings under **Settings → SEO**. An active redirect requires a published destination in the same locale and content section. The resolver accepts 301, 302, 307 and 308 and refuses external URLs, private routes and redirect chains. Published pages keep precedence over stored redirects. The route and redirect settings reuse the existing schema and administrative permissions.

Official guidance reviewed on 2026-12-05. [Canonical URLs](https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls) · [Pagination](https://developers.google.com/search/docs/specialty/ecommerce/pagination-and-incremental-page-loading) · [Multilingual URLs](https://developers.google.com/search/docs/specialty/international/managing-multi-regional-sites) · [Robots](https://developers.google.com/search/docs/crawling-indexing/robots/intro) · [Sitemaps and RSS](https://developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap) · [Article structured data](https://developers.google.com/search/docs/appearance/structured-data/article) · [Breadcrumb markup](https://developers.google.com/search/docs/appearance/structured-data/breadcrumb)

## Advertising boundary for technical SEO

The seller file and optional owner-authorized homepage verification meta are independent of ad serving. The preference page is noindex. Sponsored outbound links carry `rel="sponsored noopener noreferrer"`. Advertising gates and consent are regression cases for Phase 15. [Ad verification boundary](ADS_MANAGEMENT.md#seller-record-and-site-verification)

## Phase 13 social distribution (2026-12-05)

Social posts link to the approved article route and locale on a configured HTTPS origin. Public article canonical and Open Graph metadata still come from the existing article resolver. External preview crawls and D09 HTTP 410 remain pending their applicable live and owner approvals.

## Phase 12.1 corrective scope (2026-12-05)

Exact revision assessment includes SEO and Open Graph text in all saved languages. D09 proposes HTTP 410 after approved permanent article-content removal. An approved executor must remove eligibility from article routes, homepage, category listings and search atomically, handle sitemap integration where available, and invalidate relevant caches. Existing public expiry behavior is unchanged.

## Phase 10 implementation status (2026-12-04)

AI-assisted metadata is suggested within the source-constrained structured draft, length/markup checked and saved with the existing article translation. It does not alter canonical/robots/publication permissions; drafts save with indexing disabled. Editors must confirm headlines/descriptions match evidence. No automatic trending keywords, fake author/verification markup, ranking guarantee or advanced SEO completion is claimed.

Acceptance: PARTIALLY COMPLETE pending authorized live provider/model tests and deferred image/R2 prerequisites. Current A–Q report: TESTING.md. Earlier sections are historical.

<!-- phase10-end -->

## Phase 09 implementation status (2026-12-04)

The shared media picture component exposes real responsive variants and intrinsic dimensions; meaningful alt text is required before public release. Captions/creator attribution/license source remain escaped metadata. Published article media, page heroes, logo/favicon and home default social image resolve through existing public cleared media IDs. Article-specific OG image controls remain with the article editor. Critical hero loading is eager/high priority; secondary images are lazy. Private previews remain noindex/no-store; raw inputs and credentials are never placed in public markup. No ranking benefit, universal image compression ratio or advanced Phase 17 SEO completion is claimed.

Current acceptance: PARTIALLY COMPLETE until actual owner-approved R2/private-public/CDN verification. Evidence and pending matrix: TESTING.md, Phase 09 A–Q report. Earlier phase records below are historical.

## Phase 08 content metadata (2026-12-04)
Article translation editors persist SEO title/description, same-origin canonical override, OG title/description, eligible social image reference and index preference. Public article HTML now renders those saved overrides; category translation SEO and page canonical/robots metadata render through the existing templates. Blank overrides keep content-derived defaults. Generated duplicate article-title slugs receive a safe numeric suffix; explicit duplicates fail validation. Published article, category-with-publication-history and page URLs remain fixed; no automatic headline-to-URL mutation or speculative redirect manager was added. Private previews send noindex/nofollow and no-store and omit article JSON-LD. Per-language article visibility requires verified translated copy; missing page translations return 404. Unconditional same-slug hreflang links were removed; actual reciprocal equivalents remain Phase 17 work. RSS, sitemap, advanced SEO and production indexing are not claimed. See `TESTING.md` for actual metadata/publication tests.

Goal: eligible crawlable and trustworthy pages, not guaranteed rankings, traffic, Google News inclusion or rich results.

## Public URL and discovery
Render meaningful article/page HTML server-side with one descriptive H1, heading hierarchy, semantic landmarks, real anchor links and stable readable locale-aware URLs. Centralize canonical URL generation from configured trusted domain. Use self canonical for original indexable pages; avoid duplicate parameter URLs; validate pagination, 301 redirects for changed slugs, 404/410 for missing/removed pages when appropriate. Do not redirect all errors to home. Noindex search, preview and private admin; protect drafts by authentication rather than robots alone. Robots.txt must not block required assets or prevent intended indexing; staging must not leak.

## Metadata and structured data
Editable defaults and overrides: title, description, canonical where authorized, social preview, image alt text and metadata. Validate length, content and URL; escape JSON-LD safely. Generate NewsArticle/Article with accurate headline, representative image, datePublished/dateModified, author and publisher identity when supported. Add Organization and BreadcrumbList where truthful and applicable. Never invent ratings, dates, identities or hidden schema content. Check rendered metadata for every indexable template.

## News and international readiness
Generate XML sitemap for canonical published URLs; split as needed. News sitemap includes eligible recent articles within Google News sitemap window (currently last two days; verify official guidance at implementation), correct title, publication name, language and publication date. Update feeds/sitemaps on publish/correct/unpublish. RSS feed valid XML. If Bengali/English rollout approved, implement reciprocal hreflang only for real equivalent published pages with consistent canonical, lang and optional x-default. Never index missing/AI-unverified translations. No automatically generated thin duplicate pages.

## Quality and measurement
Use original source-grounded articles, truthful bylines, publisher/contact/editorial/corrections pages, internal links, readable content and accessible UX. Use Search Console domain verification and submit sitemaps only with owner access; monitor crawl/index errors and search performance, not guaranteed outcomes. Validate Rich Results Test where applicable, actual status/canonical, sitemap XML, robots, structured data and mobile render. A Lighthouse SEO score is not evidence of indexing or ranking.

## Official references to recheck
https://developers.google.com/search/docs/fundamentals/seo-starter-guide
https://developers.google.com/search/docs/appearance/structured-data/article
https://developers.google.com/search/docs/crawling-indexing/sitemaps/news-sitemap
https://developers.google.com/search/docs/appearance/ai-features

## Historical Phase 06 foundation (2026-12-04)
Each public template emits one `h1`, a title that includes `config('app.name')`, a canonical link, and a robots directive. Non-production robots are `noindex, nofollow`. Search is `noindex` and its canonical omits the query string. Article pages can emit sanitized `NewsArticle` JSON-LD from visible fields only. Image `alt` uses stored alt text. Drafts and unpublished pages return 404 rather than a noindex 200. XML sitemaps, news sitemaps, RSS, and `robots.txt` are not implemented; they remain Phases 15 and 17. Hreflang is not emitted until a real translated equivalent exists. No ranking or rich-result outcome is claimed. Lighthouse SEO was not measured.
