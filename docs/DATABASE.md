# Database Design & Data Dictionary

Phase 22.2 stores private task defaults in `settings`, editor requests in encrypted `ai_runs.request_payload`, accepted proposal identifiers and focus keywords in `article_revisions.snapshot_json`, and illustrative provenance in `media.variants_json`. Follow Us uses the existing localized `navigation_items` social group. The platform icon derives from the validated URL. The original schema and application key stay in use. [Phase 22.2 ERD](ERD.md#phase-222-ai-news-editor-and-follow-us)

Phase 22 reverified the 24-migration, 52-table, 76-foreign-key schema on MySQL 8.4.9. The release uses the existing schema and ERD. Target changes require a verified database identity, separate migration and runtime principals and a restore check using the original environment key. [Execution evidence](TESTING.md#phase-22-deployment-preparation-and-rehearsal) · [Migration and recovery procedure](DEPLOYMENT.md#mysql-migration-workers-and-recovery)

Phase 21.1 reconfirmed MySQL 8.4.9 definition parity, 24 migrations, 52 physical tables, 561 columns, 76 foreign keys and zero orphans. The read-only development comparison matched records and application key. The locale and disclosure corrections use existing article and revision data, so the ERD requires no revision. [Current acceptance evidence](TESTING.md#phase-211-final-system-acceptance)

Phase 21 verified matching development and isolated MySQL definitions. Reference seeding now preserves existing page publication states and initializes missing reference pages as drafts. The schema and ERD require no changes. [Physical schema and recovery evidence](TESTING.md#phase-21-system-verification-and-release-gate)

Phase 18.1 keeps the existing MySQL schema and indexes. The matched repeats cover publication eligibility, localized search and sitemap/RSS reads using the same fixture corpus across builds. [Query and integrity evidence](TESTING.md#phase-181-targeted-performance-validation)

## Phase 18 read-path optimization

The populated MySQL profiles used the existing publication, category, translation and queue indexes. The changes batch relationship loads and remove redundant search joins. There is no new migration, schema change or ERD change. [Plans and measurements](TESTING.md#phase-18-performance-optimization)

## Phase 16 schema verification

The search and editorial changes reuse existing article, translation, category, source, media and revision relationships. The phase requires no migration or ERD change. [Development and isolated verification](TESTING.md#phase-16-advanced-search-and-editorial-quality)

## Phase 15.1 SEO database verification

The audit reused the article, translation, page, category, settings, navigation and redirect entities. Development and isolated testing matched at 24 migrations, 52 physical tables and 76 foreign keys with zero detected orphan relationships. The ERD requires no update. [Audit evidence](TESTING.md#phase-151-technical-seo-completeness-audit)

## Phase 14.2 verified development schema

Local `news_app_dev` and isolated `news_app_test` each have 24 applied migrations and 52 InnoDB tables. Phase 14.2 applied `000119` and `000120` to development in batch 10 after a verified restore. All 91 pre-existing records matched, and 76 foreign-key relationships passed orphan checks on both schemas. The two new sidebar placements are inactive, and the four reporting tables and campaign inventory are empty. [Recovery and comparison evidence](TESTING.md#phase-142-development-synchronization-and-handover) · [Advertising and reporting ERD](ERD.md#phase-142-physical-verification)

## Phase 14.1 AdSense reporting

Migration `2026_12_05_000120_create_adsense_reporting_tables` adds `adsense_connections`, `adsense_oauth_attempts`, `adsense_report_rows` and `adsense_report_runs`. An administrator owns one connection. Encrypted credentials and hashed state are separate from provider rows and synchronization history. The unique report identity includes connection, account, date, ad unit, currency and reporting timezone. [Reporting ERD](ERD.md#phase-141-adsense-reporting)

At the end of Phase 14.1, development had 22 migrations and 48 tables, with `000119_extend_advertising_inventory` and `000120_create_adsense_reporting_tables` pending. The isolated environment reapplied `000120` and returned to 24 migrations and 52 tables, retaining the populated ad configuration probe.

## Phase 14 advertising (2026-12-05)

Migration `2026_12_05_000119_extend_advertising_inventory` adds campaign name, optional restrictive `creative_media_id`, priority, archive timestamp and optimistic version to `ad_configurations`. It adds a placement/activity/archive/priority eligibility index, an article advertising review hash, and inactive left/right placements. The global `advertising.controls` settings row holds private versioned switches and publisher authorization. MySQL retained 48 tables through the scoped rollback and reapply. [Advertising relationships](ERD.md#phase-14-advertising)

## Phase 13.1 social integration (2026-12-05)

Additive migration 2026_12_05_000118_add_social_delivery_preparation adds nullable provider_media_json to social_deliveries. The worker persists the verified media identifier, readiness, preparation count and optional expiration under the existing delivery lock. No new table. Phase 13.1 ends with 22 migrations and 48 tables. The existing event/destination uniqueness, due/recovery indexes and restricted publication and retention links were checked in isolated MySQL.

## Phase 13 social distribution (2026-12-05)

Migration 2026_12_05_000117_activate_social_distribution_schema adds short-lived social_oauth_attempts, destination verification/expiry/lease/version/watermark fields and delivery payload/recovery fields. Existing unique platform/destination, publication event, event/account and delivery/attempt constraints remain authoritative. The delivery claim uses a locked private settings row plus row-level delivery and destination locks. See [Phase 13 ERD](ERD.md#phase-13-social-distribution-2026-12-05).

## Phase 12.2 targeted hardening (2026-12-05)

Migration 2026_12_05_000116_index_article_duplicate_candidates adds article_duplicate_keys, a derived index with primary key (term, translation_id), a reverse translation index and a cascade FK to article_translations. It backfills existing rows in batches of 100 articles. Each translation has at most 36 hashed keys. CMS apply refreshes keys transactionally with translations and sources. Rollback drops only derived keys. Development has 20 applied migrations and 47 tables. Run the additive migration before serving traffic on the new code. Direct imports must refresh keys in the same transaction.

## Phase 12.1 corrective scope (2026-12-05)

Additive migration 2026_12_05_000115_add_editorial_validation adds editorial_checks with one row per revision, material SHA256, report, advisories, human findings, reviewer references and optimistic version. It adds research source credibility, research editorial context, AI validation and revision reference, and two automation advisory child FKs. Development has 19 applied migrations and 46 physical tables. Restrictive links protect historical records.

## Phase 12 current implementation (2026-12-05)

Additive migration 2026_12_05_000114_create_automation_tracking adds two tables; development now **18 migrations / 45 physical tables**. No existing table was reset. Existing settings holds private JSON automation.control with optimistic version, enable/mode, daily time/IANA timezone, bounded configured category/language/source IDs, provider ID, topic, caps and actual configured actor ID.

| Table | Persisted fields / integrity |
|---|---|
| automation_runs | Unique SHA256 run_key, request UUID, mode/state, actor/category FKs, locale, immutable configuration JSON/hash, restrictive research/AI/article/exact-revision FKs, research/revision SHA256, due time, resumable prior state, safe error, bounded transition history, optimistic version and finished time |
| retention_cases | Restrictive article/exact-revision/classifying-user FKs, unique revision classification, explicit fully_ai_generated origin, human findings, classified/policy_hold state, version/timestamps |

No automatic classification or expiration is inferred from is_ai_assisted. Timing proposals are computed in read-only previews and do not set a production expiry/deletion policy. Link restrictions retain evidence/publication/audit history. Existing CMS delete now gives an explicit protected-review validation error for automation-linked or retention-classified articles, rather than falling through to a restrictive-FK error.

Conditional Phase 12 independent implementation passes isolated QA. Phases 09–12 remain PARTIALLY COMPLETE for outstanding live/policy/production acceptance. No real API/source/image/R2 call, production automated publication, destructive retention, provisioning or Phase 13 work. **152 tests / 2564 assertions PASS**. Current readiness classifications, evidence and consolidated Phase09–12 dependency register: TESTING.md. Earlier current-status sections are historical and apply to their stated scopes.

<!-- phase12-end -->

## Phase 11 current implementation (2026-12-04)

Migration 2026_12_04_000113_create_research_tables adds five InnoDB tables and a nullable restrictive ai_runs.research_request_id FK. Current development: **17 applied migrations / 43 physical tables**.

| Table | Stored contract / constraints |
|---|---|
| research_sources | Unique normalized feed SHA256; exact host; publisher type/ownership/permission notes; active approval actor/time; integer optimistic version; UTC quota date/count |
| research_requests | Actor FK; unique actor/request-token hash; topic/locale/status/decision; source approval snapshot; safe retrieval report; lifecycle timestamps/version |
| research_evidence | Request/source restrictive FKs; unique request+normalized URL hash; plain bounded title/excerpt; URL/content/story hashes; distinct published/updated/retrieved times; provenance/flags |
| research_claims | Request/reviewer FKs; bounded individual claim; active/retired flag; reviewed event date/confirmation/notes and timestamps |
| research_claim_evidence | Claim cascade FK, restrictive evidence FK; explicitly named unique pair; supports/contradicts/context and exact quotation |

No raw full feed, binary media, provider credentials or prompt is stored in these research tables. AiRun encrypted request payload retains bounded approved review/draft inputs; job payloads carry IDs only. Source evidence and retired assessments are retained; no retention/deletion policy was activated. JSON source_snapshot is historical approval metadata; current readiness is recomputed from current approvals/reviews and may differ from the stored decision at its last human assessment.

Owner-authorized independent Phase 11 implementation passes isolated QA; live AI/model/search/image/R2/cPanel requirements remain pending. Phase 09 and Phase 10 remain PARTIALLY COMPLETE. No paid request, provider-native web search, production publication, provisioning or Phase 12 work. Full regression: **135 tests / 2404 assertions PASS**. Current implementation/live/production classifications and consolidated dependency register: TESTING.md, Phase 11 report. Earlier phase sections are historical.

<!-- phase11-end -->

## Phase 10 implementation status (2026-12-04)

Migration 2026_12_04_000112_extend_ai_engine_tracking extends existing ai_providers and ai_runs: provider lock_version unsigned integer/default 1; run actor_id nullable users FK/restrict, task varchar24/default draft, model_identifier varchar120 nullable, request_payload encrypted longtext nullable, result_json JSON nullable, reserved_tokens unsigned/default 0 and (ai_provider_id,created_at) index. Development has 16 applied migrations and still 38 physical tables. No credentials/prompts are serialized into queue job payloads; encrypted run inputs are hidden from model serialization.

Existing provider encrypted:array and Hidden protection are retained. Models/capability declarations, bounded discovery list, last probe/fingerprint, limits and editorial preferences use settings_json; runs store actual provider-reported numeric usage when available, not invented zeros. Existing ai.default_provider_id uses the private settings architecture. Unknown billing remains unknown. MySQL down migration restores the single-column provider-FK index before dropping the composite index; actual rollback/reapply was retested after discovering index substitution.

Acceptance: PARTIALLY COMPLETE pending authorized live provider/model tests and deferred image/R2 prerequisites. Current A–Q report: TESTING.md. Earlier sections are historical.

<!-- phase10-end -->

## Phase 09 implementation status (2026-12-04)

Migration 2026_12_04_000111_extend_media_for_managed_storage extends only media. Development now has 15 applied migrations and the same 38 physical tables. Existing IDs, unique disk/object reference, uploader FK, article FKs and restrictive associations are retained. No binary data, credentials, duplicate media table or variant table was added.

| Added column | Type / constraints | Purpose |
|---|---|---|
| variants_json | nullable JSON | Verified file descriptors: disk/key/format/MIME/bytes/SHA256/dimensions; source/processing metrics; manual_upload origin |
| retired_objects_json | nullable JSON | Private retained derivatives and previous immutable versions |
| processing_status | varchar(24), indexed, default ready | ready, deleting, delete_failed |
| lock_version | unsigned integer, default 1 | Optimistic concurrency |
| upload_key | nullable char(64), unique | SHA256 of actor + request UUID for idempotency |

PageRevision.config_snapshot_json.sections[locale].media_id and PageSection.settings_json.media_id reuse existing structures. site.default_social_media_id joins existing logo/favicon media_id settings. These JSON/settings references are protected by application usage scanning and transaction guards rather than invented SQL FKs. Retained history intentionally blocks deletion; retention approval D09 is still pending. No schema reset or production migration occurred.

Current acceptance: PARTIALLY COMPLETE until actual owner-approved R2/private-public/CDN verification. Evidence and pending matrix: TESTING.md, Phase 09 A–Q report. Earlier phase records below are historical.

## Phase 08 persistence audit (2026-12-04)
No table or column was added, removed or renamed. The original 14 migrations and 38 physical tables remain. `articles`/`article_translations` and `pages`/`page_translations` hold the live records; existing revision JSON stores working copies and historical snapshots. Article snapshots contain allowlisted article fields, locale-keyed translations, source evidence, approved enum `status`, verification report, approval identity/time, correction classification and optional UTC scheduled time. Page snapshots contain locale-keyed translations, bounded FAQ/search/listing section values and draft/published/archived status. `current_revision_id` is the optimistic concurrency token. Published edits update revisions first; publication applies translations transactionally. Category forms use a SHA256 version of persisted category/translation values rather than second-resolution timestamps. All offset-bearing editorial times normalize to UTC before SQL persistence.

Protected foreign keys remain in force. Only never-published article drafts and optional custom page drafts can be deleted; their dependent draft rows are removed explicitly in one transaction. Published history is retained and removed from public access by withdrawal/archive. Used categories cannot be deleted. Current source rows point at the applied article revision; prior evidence remains in immutable revision snapshots. `publication_events.event_key = article:{id}:publish` is unique; corrections do not create another initial publish event. MySQL rollback and two-process concurrent publication evidence are in `TESTING.md`.

**Approved Engine (`D01`):** MySQL (`InnoDB`, `utf8mb4`, `utf8mb4_unicode_ci`), unsigned `BIGINT` primary keys (`$table->id()`), UTC timestamps in storage, and explicit foreign keys. Verified locally on **MySQL `8.4.9`** (`news_app_dev` & `news_app_test`); production cPanel DB server version (`D03`) remains pending host verification (collation `utf8mb4_unicode_ci` selected for broad MySQL 5.7/8.0/8.4 & MariaDB 10.3+ compatibility).

## Implemented Table Inventory (37 Tables Total: 8 Laravel Framework + 29 Application)

### Framework Tables (`0001_01_01_000000` – `0001_01_01_000002`)
`users` (extended by `000100`), `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

### Application Data Dictionary (`2026_12_04_000100` – `2026_12_04_000110`)

#### 1. Identity & RBAC (`users`, `roles`, `permissions`, `role_user`, `permission_role` — Phase 02/04)
- **`users`:** `id` (BIGINT UNSIGNED PK), `name` (VARCHAR 255), `email` (VARCHAR 255 UNIQUE), `email_verified_at` (TIMESTAMP NULL), `password` (VARCHAR 255, hidden/hashed), `status` (VARCHAR 32, default `'active'`, INDEX), `remember_token` (VARCHAR 100 NULL, hidden), `last_login_at` (TIMESTAMP NULL), `created_at`/`updated_at` (TIMESTAMP NULL).
- **`roles`:** `id` (PK), `key` (VARCHAR 64 UNIQUE), `name` (VARCHAR 120), `description` (VARCHAR 255 NULL), `is_system` (TINYINT(1) default 0), `timestamps`.
- **`permissions`:** `id` (PK), `key` (VARCHAR 96 UNIQUE), `group` (VARCHAR 64 INDEX), `description` (VARCHAR 255 NULL), `timestamps`.
- **`role_user`:** `role_id` (FK `roles.id` CASCADE), `user_id` (FK `users.id` CASCADE), `created_at` (TIMESTAMP NULL), PK(`role_id`, `user_id`).
- **`permission_role`:** `permission_id` (FK `permissions.id` CASCADE), `role_id` (FK `roles.id` CASCADE), `created_at` (TIMESTAMP NULL), PK(`permission_id`, `role_id`).

#### 2. Localization & Categories (`locales`, `categories`, `category_translations` — Phase 02/08)
- **`locales`:** `id` (PK), `code` (VARCHAR 16 UNIQUE), `name` (VARCHAR 100), `native_name` (VARCHAR 100), `script` (VARCHAR 32 NULL), `direction` (VARCHAR 3 default `'ltr'`), `is_default` (TINYINT(1) default 0 INDEX), `is_active` (TINYINT(1) default 1 INDEX), `sort_order` (INT UNSIGNED default 0), `timestamps`.
- **`categories`:** `id` (PK), `slug` (VARCHAR 190 UNIQUE), `default_name` (VARCHAR 120), `sort_order` (INT UNSIGNED default 0), `is_active` (TINYINT(1) default 1), `display_settings` (JSON NULL), `timestamps`; INDEX(`is_active`, `sort_order`).
- **`category_translations`:** `id` (PK), `category_id` (FK `categories.id` CASCADE), `locale` (VARCHAR 16 FK `locales.code` RESTRICT/CASCADE UPDATE), `name` (VARCHAR 120), `slug` (VARCHAR 190), `description` (TEXT NULL), `seo_title` (VARCHAR 255 NULL), `seo_description` (TEXT NULL), `is_active` (TINYINT(1) default 1), `timestamps`; UNIQUE(`category_id`, `locale`), UNIQUE(`locale`, `slug`).

#### 3. Media & Cloudflare R2 Metadata (`media` — Phase 02/09)
- **`media`:** `id` (PK), `disk` (VARCHAR 32 default `'local'`), `storage_key` (VARCHAR 190 UNIQUE), `original_filename` (VARCHAR 255 NULL), `mime_type` (VARCHAR 127), `byte_size` (BIGINT UNSIGNED), `width` (INT UNSIGNED NULL), `height` (INT UNSIGNED NULL), `checksum_sha256` (CHAR 64 NULL INDEX), `visibility` (VARCHAR 16 default `'private'` INDEX), `alt_text` (VARCHAR 255 NULL), `caption` (TEXT NULL), `attribution` (VARCHAR 255 NULL), `rights_source` (VARCHAR 255 NULL), `rights_status` (VARCHAR 32 default `'pending'` INDEX), `uploaded_by` (FK `users.id` NULL, SET NULL), `timestamps`.

#### 4. News/Blog Articles, Revisions, Translations & Sources (`articles`, `article_revisions`, `article_translations`, `article_sources`, `article_media` — Phase 02/08/11/12)
- **`articles`:** `id` (PK), `author_id` (FK `users.id` RESTRICT), `category_id` (FK `categories.id` RESTRICT), `featured_media_id` (FK `media.id` NULL RESTRICT), `content_type` (VARCHAR 16 default `'news'`), `status` (VARCHAR 32 default `'draft'`), `verification_status` (VARCHAR 32 default `'pending'`), `is_featured` (TINYINT(1) default 0), `is_story` (TINYINT(1) default 0), `story_expires_at` (TIMESTAMP NULL), `is_ai_assisted` (TINYINT(1) default 0), `ai_disclosure_label` (VARCHAR 120 NULL), `event_date` (DATE NULL), `event_occurred_at` (TIMESTAMP NULL), `scheduled_at` (TIMESTAMP NULL), `published_at` (TIMESTAMP NULL), `last_significant_corrected_at` (TIMESTAMP NULL), `correction_reason` (TEXT NULL), `current_revision_id` (FK `article_revisions.id` NULL SET NULL), `timestamps`. Indexes: (`status`, `published_at`), (`category_id`, `status`, `published_at`), (`content_type`, `status`, `published_at`), (`status`, `scheduled_at`), (`is_story`, `status`, `published_at`), (`is_featured`, `status`, `published_at`).
- **`article_revisions`:** `id` (PK), `article_id` (FK `articles.id` RESTRICT), `revision_no` (INT UNSIGNED), `editor_id` (FK `users.id` NULL SET NULL), `snapshot_json` (JSON), `verification_status` (VARCHAR 32 default `'pending'`), `verification_report_json` (JSON NULL), `is_significant_correction` (TINYINT(1) default 0), `correction_note` (TEXT NULL), `created_at` (TIMESTAMP); UNIQUE(`article_id`, `revision_no`).
- **`article_translations`:** `id` (PK), `article_id` (FK `articles.id` RESTRICT), `locale` (VARCHAR 16 FK `locales.code` RESTRICT/CASCADE UPDATE), `slug` (VARCHAR 190), `headline` (VARCHAR 255), `summary` (TEXT NULL), `body` (LONGTEXT), `seo_title` (VARCHAR 255 NULL), `seo_description` (TEXT NULL), `canonical_url` (VARCHAR 500 NULL), `og_title` (VARCHAR 255 NULL), `og_description` (TEXT NULL), `og_image_media_id` (FK `media.id` NULL SET NULL), `robots_index` (TINYINT(1) default 1), `verification_status` (VARCHAR 32 default `'pending'`), `published_snapshot_at` (TIMESTAMP NULL), `timestamps`; UNIQUE(`article_id`, `locale`), UNIQUE(`locale`, `slug`).
- **`article_sources`:** `id` (PK), `article_id` (FK `articles.id` RESTRICT), `revision_id` (FK `article_revisions.id` NULL SET NULL), `url` (VARCHAR 1000), `normalized_url_hash` (CHAR 64 INDEX), `publisher_name` (VARCHAR 190), `source_type` (VARCHAR 32 default `'secondary'`), `source_published_at` (TIMESTAMP NULL), `retrieved_at` (TIMESTAMP), `evidence_excerpt` (TEXT NULL), `content_fingerprint` (CHAR 64 NULL INDEX), `verification_status` (VARCHAR 32 default `'pending'` INDEX), `verification_notes` (TEXT NULL), `timestamps`.
- **`article_media`:** `id` (PK), `article_id` (FK `articles.id` CASCADE), `media_id` (FK `media.id` RESTRICT), `role` (VARCHAR 32 default `'inline'`), `sort_order` (INT UNSIGNED default 0), `caption_override` (TEXT NULL), `timestamps`; UNIQUE(`article_id`, `media_id`, `role`).

#### 5. Editable Public Pages, Sections, Settings, Navigation & Redirects (`pages`, `page_revisions`, `page_translations`, `page_sections`, `settings`, `navigation_items`, `redirects` — Phase 02/06/07/08)
- **`pages`:** `id` (PK), `route_key` (VARCHAR 100 UNIQUE), `template_key` (VARCHAR 64), `page_group` (VARCHAR 32 default `'public'` INDEX), `status` (VARCHAR 32 default `'draft'` INDEX), `is_system_mandatory` (TINYINT(1) default 0), `current_revision_id` (FK `page_revisions.id` NULL SET NULL), `timestamps`.
- **`page_revisions`:** `id` (PK), `page_id` (FK `pages.id` RESTRICT), `revision_no` (INT UNSIGNED), `editor_id` (FK `users.id` NULL SET NULL), `config_snapshot_json` (JSON), `change_note` (VARCHAR 255 NULL), `created_at` (TIMESTAMP); UNIQUE(`page_id`, `revision_no`).
- **`page_translations`:** `id` (PK), `page_id` (FK `pages.id` RESTRICT), `locale` (VARCHAR 16 FK `locales.code` RESTRICT/CASCADE UPDATE), `title` (VARCHAR 255), `slug` (VARCHAR 190 NULL), `body_sanitized` (LONGTEXT NULL), `seo_title` (VARCHAR 255 NULL), `seo_description` (TEXT NULL), `canonical_url` (VARCHAR 500 NULL), `robots_directive` (VARCHAR 64 default `'index,follow'`), `effective_at` (TIMESTAMP NULL), `published_at` (TIMESTAMP NULL), `timestamps`; UNIQUE(`page_id`, `locale`), UNIQUE(`locale`, `slug`).
- **`page_sections`:** `id` (PK), `page_id` (FK `pages.id` CASCADE), `section_key` (VARCHAR 64), `locale` (VARCHAR 16 NULL FK `locales.code` RESTRICT/CASCADE UPDATE), `locale_scope` (VARCHAR 16 default `'global'`), `settings_json` (JSON NULL), `sort_order` (INT UNSIGNED default 0), `is_enabled` (TINYINT(1) default 1), `timestamps`; UNIQUE(`page_id`, `section_key`, `locale_scope`), INDEX(`page_id`, `is_enabled`, `sort_order`).
- **`settings`:** `id` (PK), `key` (VARCHAR 120), `group` (VARCHAR 48 default `'general'` INDEX), `locale` (VARCHAR 16 NULL FK `locales.code` RESTRICT/CASCADE UPDATE), `scope_key` (VARCHAR 16 default `'global'`), `value_type` (VARCHAR 24 default `'string'`), `value` (LONGTEXT NULL), `is_public` (TINYINT(1) default 0 INDEX), `is_sensitive` (TINYINT(1) default 0), `validation_rule` (VARCHAR 255 NULL), `updated_by` (FK `users.id` NULL SET NULL), `timestamps`; UNIQUE(`key`, `scope_key`).
- **`navigation_items`:** `id` (PK), `menu_group` (VARCHAR 32), `locale` (VARCHAR 16 FK `locales.code` RESTRICT/CASCADE UPDATE), `label` (VARCHAR 120), `route_key` (VARCHAR 100 NULL), `url` (VARCHAR 500 NULL), `open_in_new_tab` (TINYINT(1) default 0), `sort_order` (INT UNSIGNED default 0), `is_enabled` (TINYINT(1) default 1), `timestamps`; INDEX(`menu_group`, `locale`, `is_enabled`, `sort_order`).
- **`redirects`:** `id` (PK), `locale` (VARCHAR 16 FK `locales.code` RESTRICT/CASCADE UPDATE), `old_path` (VARCHAR 190), `destination_path` (VARCHAR 500), `status_code` (SMALLINT UNSIGNED default 301), `is_active` (TINYINT(1) default 1), `timestamps`; UNIQUE(`locale`, `old_path`), INDEX(`locale`, `is_active`).

#### 6. AI Engine, Publication Outbox, Social, Ads & Audit (`ai_providers`, `ai_runs`, `publication_events`, `social_accounts`, `social_deliveries`, `social_attempts`, `ad_placements`, `ad_configurations`, `audit_logs`)
- **`ai_providers`:** `id` (PK), `provider_key` (VARCHAR 64 UNIQUE), `display_name` (VARCHAR 120), `model_identifier` (VARCHAR 120 NULL), `encrypted_credentials` (TEXT NULL, encrypted cast, hidden), `is_active` (TINYINT(1) default 0 INDEX), `daily_quota_limit` (INT UNSIGNED NULL), `timeout_seconds` (SMALLINT UNSIGNED default 30), `schedule_cron` (VARCHAR 64 NULL), `settings_json` (JSON NULL), `timestamps`.
- **`ai_runs`:** `id` (PK), `ai_provider_id` (FK `ai_providers.id` RESTRICT), `article_id` (FK `articles.id` NULL SET NULL), `run_key` (VARCHAR 120 UNIQUE), `locale` (VARCHAR 16 NULL FK `locales.code` RESTRICT/CASCADE UPDATE), `status` (VARCHAR 32 default `'queued'`), `source_reference_hash` (CHAR 64 NULL), `prompt_version` (VARCHAR 32 NULL), `usage_json` (JSON NULL), `error_category` (VARCHAR 64 NULL), `error_message_redacted` (TEXT NULL), `started_at` (TIMESTAMP NULL), `finished_at` (TIMESTAMP NULL), `timestamps`; INDEX(`status`, `created_at`).
- **`publication_events`:** `id` (PK), `article_id` (FK `articles.id` RESTRICT), `revision_id` (FK `article_revisions.id` RESTRICT), `event_key` (VARCHAR 120 UNIQUE), `event_type` (VARCHAR 32 default `'publish'`), `state` (VARCHAR 32 default `'pending'`), `correlation_id` (CHAR 36 NULL INDEX), `dispatched_at` (TIMESTAMP NULL), `timestamps`; INDEX(`state`, `created_at`).
- **`social_accounts`:** `id` (PK), `platform` (VARCHAR 32), `account_name` (VARCHAR 120), `remote_account_key` (VARCHAR 190), `encrypted_credentials` (TEXT NULL, encrypted cast, hidden), `permissions_json` (JSON NULL), `permission_state` (VARCHAR 32 default `'pending'`), `is_active` (TINYINT(1) default 0 INDEX), `timestamps`; UNIQUE(`platform`, `remote_account_key`).
- **`social_deliveries`:** `id` (PK), `publication_event_id` (FK `publication_events.id` RESTRICT), `social_account_id` (FK `social_accounts.id` RESTRICT), `status` (VARCHAR 32 default `'pending'`), `remote_post_id` (VARCHAR 190 NULL), `remote_post_url` (VARCHAR 500 NULL), `payload_hash` (CHAR 64), `attempt_count` (SMALLINT UNSIGNED default 0), `next_retry_at` (TIMESTAMP NULL), `delivered_at` (TIMESTAMP NULL), `last_error_redacted` (TEXT NULL), `timestamps`; UNIQUE(`publication_event_id`, `social_account_id`), INDEX(`status`, `next_retry_at`).
- **`social_attempts`:** `id` (PK), `social_delivery_id` (FK `social_deliveries.id` RESTRICT), `attempt_no` (INT UNSIGNED), `result_category` (VARCHAR 32), `http_status` (SMALLINT UNSIGNED NULL), `redacted_response` (TEXT NULL), `created_at` (TIMESTAMP); UNIQUE(`social_delivery_id`, `attempt_no`).
- **`ad_placements`:** `id` (PK), `placement_key` (VARCHAR 64 UNIQUE), `placement_type` (VARCHAR 32 INDEX), `description` (VARCHAR 255 NULL), `is_active` (TINYINT(1) default 0 INDEX), `timestamps`.
- **`ad_configurations`:** `id` (PK), `ad_placement_id` (FK `ad_placements.id` RESTRICT), `provider_key` (VARCHAR 64), `slot_identifier` (VARCHAR 190 NULL), `safe_config_json` (JSON NULL), `device_visibility` (VARCHAR 32 default `'all'`), `frequency_cap_minutes` (INT UNSIGNED NULL), `starts_at` (TIMESTAMP NULL), `ends_at` (TIMESTAMP NULL), `is_active` (TINYINT(1) default 0), `updated_by` (FK `users.id` NULL SET NULL), `timestamps`; INDEX(`ad_placement_id`, `is_active`).
- **`audit_logs`:** `id` (PK), `actor_id` (FK `users.id` NULL SET NULL), `actor_type` (VARCHAR 32 default `'user'`), `action` (VARCHAR 80), `entity_type` (VARCHAR 80), `entity_id` (BIGINT UNSIGNED NULL), `changes_summary_json` (JSON NULL), `correlation_id` (CHAR 36 NULL INDEX), `ip_address` (VARCHAR 45 NULL), `created_at` (TIMESTAMP); INDEX(`entity_type`, `entity_id`), INDEX(`created_at`).

## Global Editable Public Page Traceability Matrix

| Public Page / Component | Admin Management Section | Storage Entity | Editable Fields | Validation (`SchemaRules`) | Future Phase |
|---|---|---|---|---|---|
| Brand, Logo, Favicon, Footer Info, Social URLs, Crawler/SEO Defaults | Settings & Site Identity | `settings`, `media` | `key`, `scope_key`, `value`, `value_type` | Allowlisted keys, `is_public`, safe URL/media ID | 06, 07, 15 |
| Header / Footer / Legal Menus | Navigation Manager | `navigation_items` | `menu_group`, `locale`, `label`, `route_key`, `url`, `sort_order`, `is_enabled` | Valid group, active locale, internal route key or `http(s)` URL | 06, 07 |
| Home, Stories, Latest News, All News, Search, RSS, Error Pages | Pages & Section Manager | `pages`, `page_revisions`, `page_translations`, `page_sections` | `title`, `seo_title`, `seo_description`, `robots_directive`, `settings_json`, `sort_order`, `is_enabled` | Bounded template section keys & JSON schema; no raw code | 06, 07, 15 |
| Legal, Editorial, About, Contact, FAQ Pages | Pages & Legal CMS | `pages`, `page_revisions`, `page_translations`, `page_sections` | `title`, `slug`, `body_sanitized`, `effective_at`, `seo_*`, FAQ JSON | Sanitized HTML allowlist, mandatory page disable block, unique `(locale, slug)` | 07, 08 |
| Categories (`/category/{slug}`) | Category Manager | `categories`, `category_translations` | `name`, `slug`, `description`, `seo_title`, `seo_description`, `display_settings`, `sort_order` | Unique `(locale, slug)`, active locale, valid display JSON | 06, 08 |
| News & Blog Detail (`/news/{slug}`, `/blog/{slug}`) | News / Blog CMS & AI | `articles`, `article_revisions`, `article_translations`, `article_sources`, `article_media` | `content_type`, `headline`, `slug`, `summary`, `body`, `category_id`, `featured_media_id`, `seo_*`, `event_date`, `correction_reason` | Lifecycle enum, unique `(locale, slug)`, verified sources & media rights | 08, 11, 12 |
| URL Slug Redirects | Redirect Manager | `redirects` | `locale`, `old_path`, `destination_path`, `status_code`, `is_active` | Unique `(locale, old_path)`, 301/302/307/308, anti-loop check | 07, 15 |
| Banner & Interstitial Ads | Ad Management | `ad_placements`, `ad_configurations` | `provider_key`, `slot_identifier`, `safe_config_json`, `device_visibility`, `frequency_cap_minutes`, `is_active` | Allowlisted slot IDs & providers; no raw executable `<script>` | 14 |
