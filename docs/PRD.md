# Product Requirements Document

## Phase 22.2 AI News Editor and site controls

The unified workspace supports manual writing, bounded evidence-grounded generation, comparative rewrite and translation, claim and duplicate checks, private illustration fixtures, and editable metadata. All editorial and publication actions use the existing newsroom lifecycle. Administrators manage verified provider models and task defaults from AI Providers & Connections. Website settings manage localized Follow Us destinations independently of outbound social distribution. [Implementation and acceptance](TESTING.md#phase-222-ai-news-editor-and-site-controls)

## Objective
Build a globally accessible, fast, responsive news web application with credible daily AI-assisted publishing, an editable public site, a simple admin dashboard, search visibility and advertising/distribution support.

## Scope and outcomes
| ID | Requirement | Acceptance outcome |
|---|---|---|
| P01 | Public site matches reference | Visual and browser review against owner reference |
| P02 | All public pages editable/customizable | Every public route mapped to an admin editor or approved generated template settings; published changes visible after cache refresh |
| P03 | Simple admin dashboard | Button-like sections, list-style interface, red/white/black; no needless widgets |
| P04 | News management | Validated create/edit/preview/publish/correct; category and author display |
| P05 | AI daily authentic news | Sources retained, verification gate, no fabricated facts or duplicate publishing |
| P06 | Automatic distribution | Publication triggers eligible configured channels; delivery evidence and retries |
| P07 | Advertising | Banner/interstitial placements configurable; dismissible and policy-compliant |
| P08 | Search optimization | Crawlable SSR, metadata, sitemaps, article schema, people-first content |
| P09 | Performance and global access | Measured mobile/desktop performance and responsive accessibility |
| P10 | Necessary legal pages | Editable, reviewed truthful policies and contact information |
| P11 | Production operations | cPanel runtime, secure config, R2, backups, queues and health checks verified |
| P12 | QA and debugging | All in-scope UI actions and APIs tested; defects fixed and regression-tested |

## Public inventory (initial; exact route naming proposed)
Home, category listing (AI News, Technology, Business, Sports, Entertainment shown in reference), article detail, Stories listing/detail presentation, Latest News, All News, search, Blog list/detail, FAQ, About Us, Editorial Policy, Privacy Policy, Contact, Corrections, Terms of Use, RSS feed; necessary error states. The reference navigation and footer determine visible items. Do not add unrelated categories or navigation. Bengali and English are indicated in the reference; confirm final language rollout before translating or indexing both.

## Required legal/editorial coverage
About/publisher identity, contact, editorial policy, corrections, privacy, terms; cookie policy/consent when applicable to actual cookies and jurisdiction, copyright/takedown contact and advertising/sponsored disclosure as applicable (may be sections of existing pages to keep UI simple). Drafts require owner/legal review based on actual business, data and ads practices; no fabricated business details or legal compliance guarantees. No jurisdiction-specific policy claims until determined.

## Administration and boundaries
An authorized admin manages pages, reusable section content, branding text/logo, menu/footer links, category display, article content/metadata, sources, media, AI settings, social delivery and ad settings. Use structured fields, bounded layout choices and preview/publish, not raw PHP/JS editing. No arbitrary drag-and-drop builder, extra analytics dashboard, reader accounts, payments, comments or unrelated features unless separately approved. Exact permissions and identity fields are pending.

## Success measures
Measure editorial accuracy, publishing reliability, delivery outcomes, Core Web Vitals, search crawlability and user task completion. No promise of 0ms load, guaranteed rankings, traffic or universal platform access. Production access and vendor credentials are launch dependencies.
