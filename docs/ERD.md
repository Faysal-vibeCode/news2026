# Entity Relationship Diagram — Phase 02 Verified Design

## Phase 22.2 AI News Editor and Follow Us

```mermaid
erDiagram
    AI_PROVIDERS ||--o{ AI_RUNS : executes
    USERS o|--o{ AI_RUNS : requests
    ARTICLES o|--o{ AI_RUNS : saves_draft
    ARTICLES ||--o{ ARTICLE_REVISIONS : retains
    ARTICLES ||--o{ ARTICLE_TRANSLATIONS : localizes
    MEDIA o|--o{ ARTICLES : features
    LOCALES ||--o{ NAVIGATION_ITEMS : localizes
    USERS o|--o{ SETTINGS : updates
    AI_RUNS }o..o{ ARTICLE_REVISIONS : "proposal provenance in JSON"
    AI_RUNS }o..o{ MEDIA : "fixture result in JSON"
```

Solid relationships are existing database foreign keys. Dotted relationships are logical references. The revision snapshot carries accepted AI proposal metadata and private focus keywords. The media manifest carries fixture origin and prompt hash. The localized social navigation group uses no relationship to publishing-account credentials or delivery records. This update adds no migration.

## Phase 14.2 physical verification

The advertising and reporting diagrams below match the development and isolated MySQL definitions. Verification covered the optional creative FK to `media` with RESTRICT, the placement eligibility index, unique reporting owner and row identities, OAuth owner CASCADE and expiry index, and restrictive report-row and run connections. Both schemas contain 52 tables and 76 foreign keys with zero orphans. [Phase 14.2 checks](TESTING.md#phase-142-development-synchronization-and-handover)

## Phase 14.1 AdSense reporting

```mermaid
erDiagram
    USERS ||--o| ADSENSE_CONNECTIONS : "unique owner"
    USERS ||--o{ ADSENSE_OAUTH_ATTEMPTS : "initiates"
    ADSENSE_CONNECTIONS ||--o{ ADSENSE_REPORT_ROWS : "retains measurements"
    ADSENSE_CONNECTIONS ||--o{ ADSENSE_REPORT_RUNS : "records synchronization"
```

Connection ownership is unique and restrictive. OAuth attempts cascade with their owner, use a unique state hash and index expiration. Both report tables use restrictive connection foreign keys. Report rows uniquely identify the connection, account, calendar date, ad unit, currency and reporting timezone. Disconnection clears credentials while retaining historic rows and runs.

## Phase 14 advertising

```mermaid
erDiagram
    AD_PLACEMENTS ||--o{ AD_CONFIGURATIONS : "placement FK RESTRICT"
    MEDIA o|--o{ AD_CONFIGURATIONS : "creative FK RESTRICT"
    USERS o|--o{ AD_CONFIGURATIONS : "updated_by FK SET NULL"
    USERS o|--o{ SETTINGS : "updated_by FK SET NULL"
    ARTICLES {
        bigint id PK
        string advertising_review_hash "nullable SHA-256 of reviewed editorial copy"
    }
    AD_CONFIGURATIONS {
        string name "nullable campaign name"
        bigint ad_placement_id FK
        bigint creative_media_id FK "nullable"
        smallint priority
        timestamp archived_at
        int lock_version
    }
```

The eligibility index orders placement, activity, archive timestamp and priority. Existing audit entries identify actor, record and action. Locale and category targets are validated structured values in the configuration JSON and do not add foreign keys. [Initial MySQL migration evidence](TESTING.md#phase-14-advertising-execution-report)

## Phase 13.1 social integration (2026-12-05)

SOCIAL_DELIVERIES has one optional provider_media_json object containing the provider-issued media ID, readiness, bounded preparation-step count and optional expiry. It is part of the existing delivery entity. No new relation. The publication event, destination, delivery attempt and retention references retain their existing keys and deletion rules.

## Phase 13 social distribution (2026-12-05)

~~~mermaid
erDiagram
    ARTICLES ||--o{ PUBLICATION_EVENTS : emits
    ARTICLE_REVISIONS ||--o{ PUBLICATION_EVENTS : approved_revision
    USERS o|--o{ SOCIAL_ACCOUNTS : authorizes
    USERS ||--o{ SOCIAL_OAUTH_ATTEMPTS : owns_short_lived_state
    PUBLICATION_EVENTS ||--o{ SOCIAL_DELIVERIES : fans_out
    SOCIAL_ACCOUNTS ||--o{ SOCIAL_DELIVERIES : destination
    SOCIAL_DELIVERIES ||--o{ SOCIAL_ATTEMPTS : audit_history
~~~

Publication and delivery-history foreign keys restrict deletion. The nullable destination authorizer uses SET NULL and closes authority upon deletion. Short-lived OAuth attempts cascade with their actor. Account authorization versions and event watermarks are scalar guards.

## Phase 12.2 targeted hardening (2026-12-05)

The derived lookup has one cascade-owned set of hashed keys per saved translation. It has no article ownership, publication-event or retention relationship.

```mermaid
erDiagram
    ARTICLE_TRANSLATIONS ||--o{ ARTICLE_DUPLICATE_KEYS : indexes
    ARTICLE_DUPLICATE_KEYS {
        char term PK
        bigint translation_id PK, FK
    }
```

## Phase 12.1 corrective scope (2026-12-05)

```mermaid
erDiagram
    ARTICLES ||--o{ EDITORIAL_CHECKS : has
    ARTICLE_REVISIONS ||--o| EDITORIAL_CHECKS : assessed_as
    ARTICLE_REVISIONS o|--o{ AI_RUNS : advisory_context
    USERS o|--o{ EDITORIAL_CHECKS : claim_reviewer
    USERS o|--o{ EDITORIAL_CHECKS : risk_reviewer
    AI_RUNS o|--o{ AUTOMATION_RUNS : primary_advisory
    AI_RUNS o|--o{ AUTOMATION_RUNS : secondary_advisory
```

The review associations use separate restrictive FKs. The check has a unique revision FK. Research claims and audit history preserve source decisions and reviewer identities.

## Phase 12 current implementation (2026-12-05)

Phase12 additions reuse existing settings/research/AI/CMS/media entities:

```mermaid
erDiagram
    users ||--o{ automation_runs : authorized_actor
    categories ||--o{ automation_runs : scopes
    research_requests o|--o{ automation_runs : evidence_stage
    ai_runs o|--o{ automation_runs : generation_stage
    articles o|--o{ automation_runs : drafts_or_schedules
    article_revisions o|--o{ automation_runs : exact_revision
    articles ||--o{ retention_cases : protected_review
    article_revisions ||--o| retention_cases : classified_revision
    users ||--o{ retention_cases : human_classifier
```

automation.control uses existing private settings JSON; no duplicate scheduler/configuration table. Media remains protected through existing article associations/revision references and MediaUsageService; no ownership transfer, orphan deletion or new media store.

Conditional Phase 12 independent implementation passes isolated QA. Phases 09–12 remain PARTIALLY COMPLETE for outstanding live/policy/production acceptance. No real API/source/image/R2 call, production automated publication, destructive retention, provisioning or Phase 13 work. **152 tests / 2564 assertions PASS**. Current readiness classifications, evidence and consolidated Phase09–12 dependency register: TESTING.md. Earlier current-status sections are historical and apply to their stated scopes.

<!-- phase12-end -->

## Phase 11 current implementation (2026-12-04)

Phase 11 additive relationships (existing identity, AI and CMS entities retained):

```mermaid
erDiagram
    users ||--o{ research_sources : approves
    users ||--o{ research_requests : requests
    research_sources ||--o{ research_evidence : supplies
    research_requests ||--o{ research_evidence : retains
    research_requests ||--o{ research_claims : assesses
    research_claims ||--o{ research_claim_evidence : cites
    research_evidence ||--o{ research_claim_evidence : supports_or_contradicts
    research_requests o|--o{ ai_runs : links_reviews_and_drafts
```

Evidence FKs restrict removal; claim-link rows cascade only when a claim is explicitly removed in isolated QA. Product corrections retire claims with audit history. Research-linked AI drafts retain existing ai_runs.article_id and encrypted evidence fingerprint; no parallel article table.

Owner-authorized independent Phase 11 implementation passes isolated QA; live AI/model/search/image/R2/cPanel requirements remain pending. Phase 09 and Phase 10 remain PARTIALLY COMPLETE. No paid request, provider-native web search, production publication, provisioning or Phase 12 work. Full regression: **135 tests / 2404 assertions PASS**. Current implementation/live/production classifications and consolidated dependency register: TESTING.md, Phase 11 report. Earlier phase sections are historical.

<!-- phase11-end -->

## Phase 10 implementation status (2026-12-04)

No new table was introduced. Existing AI_PROVIDERS 1:N AI_RUNS and AI_RUNS nullable ARTICLE relationships remain; AI_RUNS.actor_id now references USERS with restrictive deletion. Request payload is encrypted and hidden; result JSON holds only validated unverified output. Default-provider selection is an application-managed private settings reference.

```mermaid
flowchart LR
    U[Authorized user] -->|actor_id FK| R[Existing AI runs]
    P[Existing AI providers] -->|ai_provider_id FK| R
    R -->|optional article_id FK| A[Existing articles]
    A --> V[Existing revision snapshot: AI provenance and unresolved claims]
    P --> C[Encrypted credential and model configuration]
```

There are 16 migrations / 38 physical tables. Full schema, integrity and migration test evidence is in TESTING.md.

Acceptance: PARTIALLY COMPLETE pending authorized live provider/model tests and deferred image/R2 prerequisites. Current A–Q report: TESTING.md. Earlier sections are historical.

<!-- phase10-end -->

## Phase 09 implementation status (2026-12-04)

The Phase 09 migration adds five columns to MEDIA; existing table relationships below remain valid. There are 15 migrations / 38 physical tables. The following diagram identifies the application-managed JSON/settings references; it does not claim new database foreign keys.

```mermaid
flowchart LR
    U[Users] -->|uploaded_by FK| M[Media: existing IDs and metadata]
    M --> V[variants_json: verified current files]
    M --> R[retired_objects_json: retained versions]
    A[Articles and article translations] -->|existing media FKs| M
    AR[Article revisions] -->|snapshot media IDs| M
    PR[Page revisions] -->|locale section media_id| M
    PS[Page sections] -->|settings_json media_id| M
    S[Branding and default social settings] -->|value_type media_id| M
    AD[Ad configuration readiness] -->|safe JSON media IDs| M
```

MediaUsageService checks current and retained references before deletion. CmsContent locks a selected media row inside the association transaction and rejects deleting/unavailable media. No approved ad activation or AI image provider was implemented.

Current acceptance: PARTIALLY COMPLETE until actual owner-approved R2/private-public/CDN verification. Evidence and pending matrix: TESTING.md, Phase 09 A–Q report. Earlier phase records below are historical.

**Phase 08 audit (2026-12-04):** The diagram and physical schema remain unchanged (14 applied migrations, 38 physical tables including `migrations`). CMS writes now exercise the existing 1:N article/category relationship, locale translations, article/page revision pointers, source evidence, media references, audit records and publication outbox. News/blog share `articles.content_type`; no duplicate blog or CMS tables were introduced. Draft deletion respects the documented restrictive foreign keys; published revisions/outbox history cannot be deleted through the CMS. Test/transaction/concurrency evidence: `TESTING.md`, Phase 08.

Physical target: **MySQL 8.4+ (`InnoDB`, `utf8mb4`, `utf8mb4_unicode_ci`)**, unsigned `BIGINT` primary keys (`D01` approved), global multi-locale design (`D05` approved), and unified `articles` + localized `categories` (`D10` approved). Framework-managed tables (`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`) are retained from Laravel 13. Conditional `contact_submissions` remains **deferred to Phase 08** pending `D04`.

```mermaid
erDiagram
    USERS ||--o{ ROLE_USER : assigned
    ROLES ||--o{ ROLE_USER : grants
    ROLES ||--o{ PERMISSION_ROLE : holds
    PERMISSIONS ||--o{ PERMISSION_ROLE : defines

    USERS ||--o{ ARTICLES : authors
    USERS ||--o{ MEDIA : uploads
    USERS ||--o{ AUDIT_LOGS : triggers
    USERS ||--o{ SETTINGS : updates
    USERS ||--o{ AD_CONFIGURATIONS : configures

    LOCALES ||--o{ CATEGORY_TRANSLATIONS : localizes
    LOCALES ||--o{ ARTICLE_TRANSLATIONS : localizes
    LOCALES ||--o{ PAGE_TRANSLATIONS : localizes
    LOCALES ||--o{ PAGE_SECTIONS : scopes
    LOCALES ||--o{ SETTINGS : scopes
    LOCALES ||--o{ NAVIGATION_ITEMS : scopes
    LOCALES ||--o{ REDIRECTS : scopes
    LOCALES ||--o{ AI_RUNS : targets

    CATEGORIES ||--o{ CATEGORY_TRANSLATIONS : translates
    CATEGORIES ||--o{ ARTICLES : primary_category

    MEDIA ||--o{ ARTICLES : features
    MEDIA ||--o{ ARTICLE_MEDIA : attached_to
    MEDIA ||--o{ ARTICLE_TRANSLATIONS : og_image

    ARTICLES ||--o{ ARTICLE_REVISIONS : versions
    ARTICLES ||--o{ ARTICLE_TRANSLATIONS : localizes
    ARTICLES ||--o{ ARTICLE_SOURCES : evidences
    ARTICLES ||--o{ ARTICLE_MEDIA : embeds
    ARTICLES ||--o{ PUBLICATION_EVENTS : emits
    ARTICLES o|--o{ AI_RUNS : generated_by
    ARTICLE_REVISIONS ||--o{ ARTICLE_SOURCES : snapshots
    ARTICLE_REVISIONS ||--o{ PUBLICATION_EVENTS : publishes

    PAGES ||--o{ PAGE_REVISIONS : versions
    PAGES ||--o{ PAGE_TRANSLATIONS : localizes
    PAGES ||--o{ PAGE_SECTIONS : configures

    AI_PROVIDERS ||--o{ AI_RUNS : executes
    PUBLICATION_EVENTS ||--o{ SOCIAL_DELIVERIES : dispatches
    SOCIAL_ACCOUNTS ||--o{ SOCIAL_DELIVERIES : targets
    SOCIAL_DELIVERIES ||--o{ SOCIAL_ATTEMPTS : records
    AD_PLACEMENTS ||--o{ AD_CONFIGURATIONS : configures
```

## Consistency & Relationship Rules
- **Single-category articles (`categories` 1:N `articles`)** with unified `content_type` (`news` | `blog`), `is_story`, and `is_featured` flags (`D10`); no separate duplicate blog table.
- **Global localization (`D05`):** All active country/language locales live in `locales`; `category_translations`, `article_translations`, `page_translations`, `page_sections`, `settings`, `navigation_items`, `redirects`, and `ai_runs` bind to `locales.code` (`restrictOnDelete`, `cascadeOnUpdate`).
- **Circular revision pointers:** `articles.current_revision_id` and `pages.current_revision_id` are added as nullable foreign keys *after* creating `article_revisions` and `page_revisions` (dropped first in `down()`).
- **Protected historical/published integrity:** `restrictOnDelete` protects published `articles`, `article_revisions`, `article_translations`, `article_sources`, `pages`, `page_revisions`, `page_translations`, `media` referenced by articles, `publication_events`, `social_deliveries`, and append-only `social_attempts`.
- **Deferrals:** `contact_submissions` deferred to Phase 08 (`D04` pending); R2 binary uploads deferred to Phase 09; AI/social/ad provider integration deferred to Phases 10–14.
