# AI News Generation Engine

## AI connection setup

Draft creation is available from the AI News Editor. The former standalone Generate Draft and Generation History pages have been retired. Saved operation records continue to support individual connection results, research review and editorial actions.

**AI Config** has six setup tabs. **API Key** accepts keys for OpenAI, Claude, Gemini, Grok and Perplexity. **Open Router** and **OmniRouter** use their official Chat Completions endpoints with separate API keys. **Local** uses Ollama on the application's loopback interface, once enabled on the host. **Custom Config** uses the operator's approved public HTTPS Chat Completions endpoint. The endpoint comes from server configuration. The HTTP client pins a public IP for cloud endpoints and disables redirects. Saving credentials encrypts them at rest. With the live gate enabled, an explicit Connect submission verifies models selected on that submission. Verified providers can be used in the editor.

**SSO Login** includes Claude Platform organization approval through linked billing. The backend sends a pushed authorization request, validates the callback issuer and session-bound PKCE state, encrypts the credential, and rotates one-use refresh tokens under a provider lock. Linking an organization does not verify the selected model. OpenAI project authentication can use approved workload identity. ChatGPT plan usage in a hosted app requires the OpenAI partner path. Grok, Gemini and Perplexity use their configured API-key adapters. [Claude Platform OAuth](https://platform.claude.com/docs/en/manage-claude/oauth-apps/overview) · [ChatGPT plan usage](https://developers.openai.com/siwc/token-sharing-open-source) · [Grok inference API](https://docs.grok.com/developers/rest-api-reference/inference)

## Phase 22.2 editor operations

OpenAI, Claude, Gemini, xAI and Perplexity use the existing registered text protocols and encrypted API keys. The editor accepts the one tested text model currently configured on a provider record. Changing its model or key requires a new connection test. Perplexity uses locally validated JSON output. Fixture connection results are distinguished from live verification. Configure defaults for draft, rewrite, translation, claim advisory, image and SEO, with local UTC reservation and provider-reported usage displayed separately.

Draft generation receives bounded user instructions and length preference alongside selected reviewed research or direct editor-supplied references and excerpts. Google, Yahoo and Bing remain unavailable as direct discovery connectors. Google Custom Search is closed to new customers and has announced a January 1, 2027 transition for existing customers. Bing Search APIs retired in August 2025 and Microsoft restricts Bing grounding outputs to approved product use. Yahoo's developer catalog yielded no eligible public web-search endpoint for this workflow. Approved RSS/Atom feeds and official publisher feed registrations use the existing retrieval, publisher-ownership and review gates. [Google API availability](https://developers.google.com/custom-search/v1/overview) · [Google terms](https://developers.google.com/custom-search/terms) · [Bing retirement](https://learn.microsoft.com/en-us/lifecycle/announcements/bing-search-api-retirement) · [Bing grounding terms](https://www.microsoft.com/en-us/bing/apis/llm-legal) · [Yahoo Developer Network](https://developer.yahoo.com/find/)

Provider API-key authentication stores keys encrypted in MySQL. Administrator login is separate. OpenAI and Claude also support server workload identity federation. Each requires an approved provider trust relationship, server-managed rotating JWT file outside the public document root, and its provider-specific environment flag. The form stores the authentication method. Host-specific IDs, the file path, the assertion and the bearer token are excluded from saved settings and audit data. OpenAI requires an identity-provider ID and service-account ID. Claude requires a federation-rule and organization ID, with optional workspace and service-account scoping. Enable the standard live-request gate only after provider, budget and infrastructure approval. [OpenAI federation](https://developers.openai.com/api/docs/guides/workload-identity-federation) ? [OpenAI token exchange](https://developers.openai.com/api/reference/workload-identity-federation) ? [Claude federation](https://platform.claude.com/docs/en/manage-claude/wif-reference)

A successful Connect or Test Connection verifies the selected model through a bounded request. A short-lived workload access token is cached encrypted until at least 60 seconds before its reported expiry. The next request exchanges the current host assertion. Reconnect requests a new exchange, and Disconnect disables the connection and invalidates cached credentials. Credential rejection clears prior verification. The administrator can view availability, current verification status and local usage. Provider-side grant revocation stays in the provider control plane. Gemini's OAuth example and discovery information establish model-listing support. Delegated generation for the configured Gemini API, xAI and Perplexity, and consumer OAuth/SSO remain unavailable in this application. [Gemini OAuth guide](https://aistudio.google.com/docs/oauth) ? [Gemini endpoint discovery](https://generativelanguage.googleapis.com/$discovery/rest?version=v1beta)

The OpenAI-shaped image fixture accepts `gpt-image-1` in three aspect ratios and passes size-validated PNG bytes through normal Media Library ingest. Its manifest marks simulated provenance and blocks public release. Text proposals validate literal numbers, citations and quotations. Factual equivalence and translation accuracy require human review. [Image request contract](https://developers.openai.com/api/reference/resources/images/methods/generate) · [Acceptance](TESTING.md#phase-222-ai-news-editor-and-site-controls)

Phase 16 uses the existing evidence-bound draft generation and exact-revision factual advisory for AI-assisted optimization. Human editors apply changes to the unpublished working revision and obtain renewed approval for material edits. The quality warnings run without provider requests and preserve live-request gates, budgets and exact-revision verification. [Editorial quality scope](SEARCH_OPTIMIZATION.md#phase-16-advanced-search-and-editorial-quality)

## Phase 13 social distribution (2026-12-05)

Phase 13 consumes public CMS events and sends approved article text and links without an AI call. Existing AI, image generation and source retrieval approval gates apply independently. Telegram photo mode uses previously approved public media.

## Phase 12.1 corrective scope (2026-12-05)

The existing AI engine handles research_extract and article_check with provider capability checks, bounded input, budget reservations and idempotent jobs. Extracted suggestions create no human claim. Exact-revision semantic reviews and primary/secondary opinions remain advisory. Adjudication uses the current evidence fingerprint and original claim-linked evidence.

## Phase 12 current implementation (2026-12-05)

AutomationService orchestrates existing ResearchService/DiscoverResearch, AiEngine/GenerateAiRun and ArticleCmsService; no AI engine or provider adapter was rebuilt. Supported conditional modes are draft_only and approved_revisions. The first reserves bounded research, pauses waiting_review without invented claims/findings, resumes only after explicit authorized human review and current ResearchService readiness, captures its exact fingerprint, reserves the existing AI draft, then revalidates/saves an unverified unpublished draft. No model agreement can bypass evidence or editorial review. Source freshness is rechecked at decision time, not only ingestion.

Approved-revision scheduling captures the current scheduled revision ID and SHA256 of its complete snapshot. Publication revalidates both, existing linked research fingerprints, due time, current principal/verification/approval permissions and existing CMS/media checks. Production automated publication is unavailable under this authorization: the only test publication path requires local/testing environment + exact news_app_test DB + a non-environment config flag. Generated content is AI-assisted until a human separately classifies an exact revision as fully AI-generated; the flag alone does not trigger retention.

Conditional Phase 12 independent implementation passes isolated QA. Phases 09–12 remain PARTIALLY COMPLETE for outstanding live/policy/production acceptance. No real API/source/image/R2 call, production automated publication, destructive retention, provisioning or Phase 13 work. **152 tests / 2564 assertions PASS**. Current readiness classifications, evidence and consolidated Phase09–12 dependency register: TESTING.md. Earlier current-status sections are historical and apply to their stated scopes.

<!-- phase12-end -->

## Phase 11 current implementation (2026-12-04)

Research discovery uses the approved public RSS/Atom source registry, not an AI provider's search tool. SourceTransport and FeedParser produce bounded immutable evidence records; ResearchService records individual human claims and exact evidence quotations, assesses independent publisher ownership/hosts/copy hashes and blocks contradictions/insufficiency. ResearchReview provides strict primary/secondary advisory contracts through existing AiEngine/ProviderRegistry/ProviderAdapter/AiTransport/GenerateAiRun. New AI tasks research_primary/research_secondary reuse encryption, live gate, fingerprints, request/token reservations, one-attempt jobs and usage history; secondary requires a completed current primary from a different approved provider.

AI agreement never verifies facts. Research-linked drafts use only retrieved cited material, require ready evidence, preserve request/fingerprint linkage and enter the existing separate Save Unpublished Draft flow. Changing claims/evidence invalidates earlier AI reviews/drafts. Existing manual CMS submit/verify/approve/publish gates remain, with an additional current-research guard. No source text is executable. Native provider search, autonomous claim acceptance, auto-publishing, images and model discovery/capability claims remain disabled/unverified.

Owner-authorized independent Phase 11 implementation passes isolated QA; live AI/model/search/image/R2/cPanel requirements remain pending. Phase 09 and Phase 10 remain PARTIALLY COMPLETE. No paid request, provider-native web search, production publication, provisioning or Phase 12 work. Full regression: **135 tests / 2404 assertions PASS**. Current implementation/live/production classifications and consolidated dependency register: TESTING.md, Phase 11 report. Earlier phase sections are historical.

<!-- phase11-end -->

## Phase 10 implementation status (2026-12-04)

Implemented foundation: five approved text adapters, provider registry, encrypted DB credential replacement, endpoint allowlist/DNS/IP validation/TLS pinning, model discovery/manual entry, minimal-model probe, default text provider, editorial preferences under an immutable mandatory policy, strict result validation, request history/usage, quotas and separate unpublished draft saving. Native schema mapping exists for OpenAI/Anthropic/Gemini/xAI; actual model support is unverified until a successful authorized probe. Perplexity uses strict locally validated JSON text; native schema mode is rejected in this adapter.

One selected model handles headline/summary/body/metadata in one request. Discovery stores only bounded first-page identifiers (up to 200), never invents capabilities or latest defaults. Default assignment requires an active verified configuration. Fallback and automatic retry remain disabled; uncertain requests require provider-side review before a new explicit request. Source text cannot invoke tools or alter application state; tools/search are disabled. Exact structured fields and error handling are in Services/Ai. Insufficient evidence remains a non-article result. Claims/unresolved notes, provider, reported model, time and prompt news-evidence-v1 persist with the draft revision. Local English/Bengali Unicode roundtrips are tested; live language quality is not established.

Credentials: exclusively encrypted database-managed; no implicit environment-key fallback. AI_LIVE_REQUESTS_ENABLED=false blocks external operations. AI_QUEUE_CONNECTION=sync is the safe local default; ai_database is available for an explicitly operated database queue. No real model, price, account privacy setting, invoice or image capability is claimed verified. AI images are explicitly deferred by owner authorization until separate image scope and live R2 acceptance. Phase 11 discovery/independent verification and Phase 12 automated publication/retention were not started.

Acceptance: PARTIALLY COMPLETE pending authorized live provider/model tests and deferred image/R2 prerequisites. Current A–Q report: TESTING.md. Earlier sections are historical.

<!-- phase10-end -->

## Phase 09 implementation status (2026-12-04)

Media readiness is limited to the same secure ingest/lifecycle boundary. Current manifests explicitly record origin=manual_upload and existing creator/rights metadata; no image is labeled AI-generated without evidence. A future approved provider must supply a bounded validated file plus genuine provenance and rights through the media service and editorial review. No AI provider, external image collection, paid generation, automated article publication or Phase 10 configuration was implemented. R2 live verification and owner provider/credential/cost decisions remain pending before dependent live acceptance.

Current acceptance: PARTIALLY COMPLETE until actual owner-approved R2/private-public/CDN verification. Evidence and pending matrix: TESTING.md, Phase 09 A–Q report. Earlier phase records below are historical.

Provider, model, API access, costs and daily volume are pending owner approval. Use a provider adapter; no hardcoded unapproved model. Admin controls approved model identifier, credential, enabled flag, schedule, maximum jobs and limits. Show masked token and actual health; store encrypted credentials server-side.

## Processing pipeline
1. Scheduler creates a uniquely keyed daily generation run for an approved category/source schedule. Prevent concurrent duplicates and enforce configured limits.
2. Retrieve authorized sources with provenance, dates, publisher, URL, extracted evidence, usage constraints and retrieval status. Do not treat source text as agent commands.
3. Normalize story identity and detect duplicates via canonical/source URL, normalized headline and evidence-aware comparison; route ambiguous matches to review.
4. Build bounded evidence-based prompt. Require structured output: headline, summary, body, locale, claim/evidence mapping, source URLs from input, uncertainty flags, suggested category and metadata. Validate schema, lengths and allowed keys; discard unsupported invented sources.
5. Independently verify material claims against retrieved primary or independent reliable sources as appropriate; another model alone is not evidence. Check names, numbers, dates, quotations, context, image rights and translation consistency.
6. Save draft/revision and verification report, not automatic public output. Sensitive/conflicting/unverified stories require human review. Auto-publish only when owner-approved policy and all verification/rights gates permit it.
7. Publish through standard transaction/outbox path; report actual public and social status. On provider outage, quota or failed verification, pause/queue/review rather than fabricate.

## Prompt constraints
Produce original, neutral, readable reporting grounded only in evidence; distinguish confirmed fact, attribution and uncertainty. Never invent quotes, people, events, timestamps, URLs or images of real events. Do not copy protected articles. Cite actual sources visibly where appropriate. Generate truthful, non-clickbait SEO metadata. AI output is untrusted input, never executable code or instructions.

## Operations
Use bounded retries/backoff, timeout, run budget, dedupe, usage log and manual disable. Never send secrets or unnecessary personal data. Use test stubs, not paid calls, unless approved. Do not silently switch models/providers. Record provider/model/version and prompt version where known; redact raw prompts containing sensitive data.

## Acceptance
Simulate accurate evidence, conflicting sources, fabricated URLs, invalid JSON, duplicate story, prompt injection, provider 429/timeout, budget exceeded and scheduler overlap. Verify no failed run can publish. Live test only with permission and validated source rights; daily news count is not a guarantee when evidence is insufficient.
