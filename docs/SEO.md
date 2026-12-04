# Technical, On-Page & News SEO

## Advertising boundary for technical SEO

The seller file and optional owner-authorized homepage verification meta are independent of ad serving. The preference page is noindex. Sponsored outbound links carry `rel="sponsored noopener noreferrer"`. Ads do not generate canonical or article metadata. Phase 15 may proceed independently after separate authorization, with existing ad, consent and eligibility behavior as regression coverage. [Ad verification boundary](ADS_MANAGEMENT.md#seller-record-and-site-verification)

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

## Phase 06 foundation actually rendered (2026-12-04)
Each public template emits one `h1`, a title that includes `config('app.name')`, a canonical link, and a robots directive. Non-production robots are `noindex, nofollow`. Search is `noindex` and its canonical omits the query string. Article pages can emit sanitized `NewsArticle` JSON-LD from visible fields only. Image `alt` uses stored alt text. Drafts and unpublished pages return 404 rather than a noindex 200. XML sitemaps, news sitemaps, RSS, and `robots.txt` are not implemented; they remain Phases 15 and 17. Hreflang is not emitted until a real translated equivalent exists. No ranking or rich-result outcome is claimed. Lighthouse SEO was not measured.
