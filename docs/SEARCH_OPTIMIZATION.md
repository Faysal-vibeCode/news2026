# AEO, AIO, GEO & SXO

The Phase 19 keyboard journey uses the existing search form, verified results and language-aware article URLs. Search ranking and editorial eligibility remain covered by the query and feature regression suite. [Search workflow evidence](TESTING.md#phase-19-responsive-and-accessibility-verification)

Phase 18 keeps exact, prefix, partial, summary and localized category relevance ordering. The verified translation join now supplies both the match and public-translation eligibility, with stable date/ID ties and bound literal query values. [MySQL plans and relevance coverage](TESTING.md#phase-18-performance-optimization)

Phase 17.1 verified the large-image preview gate using a real 1,200 × 675 synthetic PNG and the simulated production rules. The live CDN artwork, relevance and cropping require verification against approved articles. Helpful original reporting, accurate headline framing and transparent bylines remain editorial decisions. [Audit evidence](TESTING.md#phase-171-news-discover-and-international-seo-audit) · [Google Discover guidance](https://developers.google.com/search/docs/appearance/google-discover)

## Phase 17 Google News and Discover readiness

Google News considers eligible publisher content automatically. The dedicated sitemap describes recent canonical news. Discover depends on indexability and its content policies. The local implementation supplies metadata and the publication controls used to prepare pages for those surfaces. [Google News publication pages](https://support.google.com/news/publisher-center/answer/14859160) · [Google Discover guidance](https://developers.google.com/search/docs/appearance/google-discover)

With `SEO_DISCOVER_LARGE_IMAGES=true`, an indexable, self-canonical news page can emit `max-image-preview:large` for a public rights-cleared, ready HTTPS featured image. The image must be a supported raster format, at least 1,200 pixels wide and greater than 300,000 total pixels. Editors review relevance, cropping and composition, including whether a 16:9 treatment represents the story well. Existing NewsArticle image, OG overrides and media attribution remain authoritative. [Discover image guidance](https://developers.google.com/search/docs/appearance/google-discover) · [Robots preview directives](https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag)

Use Search Console's Google News report for `news.google.com` and the app, Search filtered to its News type for the Search News tab, and the Discover report when the property qualifies. Record the surface, verified property, date range, canonical URL, clicks, impressions and CTR. Record unavailable reports explicitly. [Google News performance report](https://support.google.com/webmasters/answer/10083653) · [Discover performance report](https://support.google.com/webmasters/answer/9216516)

## Phase 16 advanced search and editorial quality

The existing exact-revision validation screen reviews the saved headline and summary, heading order, link text, internal destinations, source attribution and featured-image alt text. These findings guide human review. Exact claims, uncertainty, original contribution and high-impact reporting still require the existing evidence checks and approvals. Editors can prepare headlines and summaries through the evidence-bound draft flow and review claim support through the existing factual advisory.

Public articles use verified source rows and validate publisher references without fetching external URLs. The same public citation labels and links appear in HTML and JSON-LD. The article schema aligns URL, canonical, language and visible section and only includes publisher identity when configured from verified information.

Internal search orders exact headline, headline prefix, headline substring, summary and active localized category matches. Equal relevance uses publication date and then stable ID. Eligibility and locale constrain every match tier. Bound parameters treat SQL wildcard characters as literal input. Pagination carries normalized text and language. The resulting relevance evidence pertains to the synthetic corpus and does not establish semantic understanding or editorial quality on live articles.

### Crawler and measurement readiness

| Control | Operational scope and decision |
|---|---|
| Google Search and generative Search | Maintain index-eligible, visible HTML. Verified owners can review Search Console's generative Search controls and any available performance reports separately from ordinary Search impressions and clicks. [AI optimization guide](https://developers.google.com/search/docs/fundamentals/ai-optimization-guide) · [Search control](https://support.google.com/webmasters/answer/16908024) · [Performance report](https://support.google.com/webmasters/answer/16984139) |
| Google-Extended | Review documented Gemini training and grounding separately from ordinary Googlebot discovery under D10. [Product-token documentation](https://developers.google.com/crawling/docs/google-extended) |
| OpenAI | Search discovery via OAI-SearchBot, potential training via GPTBot and user-triggered retrieval via ChatGPT-User are distinct. Access control protects private content regardless of crawler preferences. [Crawler reference](https://developers.openai.com/api/docs/bots) |
| Bing and Copilot | Review the verified webmaster property, available AI Performance citations and cited URLs, and Bing's separate AI preferences under D10. Citation counts and sampled grounding queries differ from traffic and rankings. [Bing guidelines](https://www.bing.com/webmasters/help/bing-webmaster-guidelines-30fba23a) · [AI preferences](https://www.bing.com/webmasters/help/new-ai-preferences-2t1cc16d) · [AI Performance](https://blogs.bing.com/webmaster/2026/2/Introducing-AI-Performance-in-Bing-Webmaster-Tools-Public-Preview/) |
| Production measurement | After owner authorization, record property scope, date range, inspected URLs and supported measures. Review approved referral data separately. Capture unavailable dimensions explicitly. |

D10 remains pending. Local robots retain existing restrictions and the production-only sitemap rule. Actual provider eligibility, ranking, citation, indexing and field performance await applicable live evidence.

### Official implementation decisions reviewed on 2026-12-05

- Use useful summaries, clear factual context and original editorial value. Avoid scaled low-value pages, hidden prompts, formulaic snippet lengths and artificial authority. [Helpful content](https://developers.google.com/search/docs/fundamentals/creating-helpful-content) · [Generative AI content](https://developers.google.com/search/docs/fundamentals/using-gen-ai-content) · [Spam policies](https://developers.google.com/search/docs/essentials/spam-policies) · [Featured snippets](https://developers.google.com/search/docs/appearance/featured-snippets)
- Keep factual markup aligned with visible HTML. Use the existing article and breadcrumb types and standard citation property. [Article markup](https://developers.google.com/search/docs/appearance/structured-data/article) · [Structured data policies](https://developers.google.com/search/docs/appearance/structured-data/sd-policies) · [Schema.org citation](https://schema.org/citation)
- Retain staging noindex and current editorial directives. Policy approval precedes provider-specific preview controls. Keep laboratory performance distinct from actual field evidence. [Robots meta controls](https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag) · [Core Web Vitals](https://web.dev/articles/vitals)

See the [Phase 16 evaluation and acceptance report](TESTING.md#phase-16-advanced-search-and-editorial-quality).

Phase 15 provides canonical URLs, locale-stable internal links, crawler-readable XML and RSS, and structured data grounded in visible content. Live crawl and search performance require production verification. Phase 16 retains AEO, AIO, GEO and SXO scope. [Technical SEO](SEO.md#phase-15-technical-seo)

The Phase 15.1 isolated audit verified the SEO foundations needed for Phase 16. Site ownership verification, observed crawl behavior, index coverage and citations in search products remain unmeasured. [Audit evidence](TESTING.md#phase-151-technical-seo-completeness-audit)

## Editorial discovery with advertising

Advertising eligibility leaves the article text, source links and structured data authoritative. Search, legal and insufficient-content pages carry no advertisements. Preserve readable article order and compare off and consented layout evidence when Phase 15 work is authorized. [Frontend and evidence](TESTING.md#phase-14-advertising-execution-report)

## Phase 10 implementation status (2026-12-04)

AI drafting does not establish source authenticity, independent corroboration, search visibility or AEO/AIO/GEO/SXO success. New drafts remain unpublished/unverified and excluded from public search. Perplexity Agent text calls explicitly disable tools/search; this phase does not activate automatic news discovery. Full source credibility/retrieval belongs to Phase 11 and advanced search optimization remains later scope.

Acceptance: PARTIALLY COMPLETE pending authorized live provider/model tests and deferred image/R2 prerequisites. Current A–Q report: TESTING.md. Earlier sections are historical.

<!-- phase10-end -->

These terms are working descriptions, not official ranking guarantees or mandatory special markup. SEO remains foundational; no promise of being cited by AI systems.

| Discipline | Implementation | Evidence |
|---|---|---|
| AEO (Answer Engine Optimization) | Clear factual headline, concise summary, readable question/answer format only when useful, attribution and headings | Reader and rendered-content review |
| AIO (AI Optimization) | Crawlable accessible text, consistent entities, source evidence and accurate metadata | Render/crawl tests, source audit |
| GEO (Generative Engine Optimization) | Original reporting, precise facts, source references, clearly stated uncertainty, meaningful topical context | Editorial verification and public source links |
| SXO (Search Experience Optimization) | Search intent alignment, legibility, mobile UX, fast navigation, useful internal search, nonintrusive ads | Browser tests, performance and task completion |

## Implementation principles
No keyword stuffing, cloaking, fabricated citations, fake authors, mass thin pages, irrelevant FAQ schema or manipulative links. Do not create extra UI components solely for AI search. Do not use AI-generated pages as a substitute for verified reporting. Make important content accessible as text, images with meaningful alt text, stable URLs and accurate publication dates. Use genuine translations rather than machine-generated spam. Let owner approve crawler policy balancing visibility and content rights; don't assume access by every bot or add unapproved crawler directives.

## Validation
Review sample articles for evidence, concise answers, context and readability; ensure markup reflects visible content, metadata and snippets are not misleading, all canonical pages work without JS and ads do not obstruct reading. Compare real search performance after launch if available; do not interpret speculative AI visibility metrics as proven. Report findings by URL, issue, fix and retest.

## Reference
Google Search AI guidance (checked 2026-12-03): https://developers.google.com/search/docs/appearance/ai-features
Search guidance: https://developers.google.com/search/docs/fundamentals/ai-optimization-guide

## Phase 06 readiness (2026-12-04)
Public articles render a headline, summary, byline, publication time, category, and source links when those fields exist. FAQ items render only from published page-section JSON. No extra FAQ block was added to articles. Bodies are sanitized rich text. This is structural readiness only. It is not a citation, Discover, or traffic claim. Full AEO/AIO/GEO/SXO work remains Phases 16 and 17.
