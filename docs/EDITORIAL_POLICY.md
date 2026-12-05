# Editorial Governance & Authenticity

Phase 17.1 verified that a News XML headline changes only after the existing correction approval flow republishes it. The original date stays fixed and withdrawal removes the URL from discovery. Approve production publisher, author, contact and policy information through the existing editorial process. [Discovery lifecycle evidence](TESTING.md#phase-171-news-discover-and-international-seo-audit)

Phase 17 uses the published byline, original publication date, documented significant corrections and confirmed publisher identity. Publish approved author and organization information and usable contact, editorial and corrections pages for readers. Review Discover headlines and images for accuracy and relevance. The existing exact-revision, verification, disclosure and publication gates govern both languages. [Google News policies](https://support.google.com/news/publisher-center/answer/6204050) · [Discover editorial guidance](https://developers.google.com/search/docs/appearance/google-discover)

Phase 16 adds read-only quality feedback in exact-revision validation. Review names, attribution, quotations, dates, uncertainty and material claims against the actual supporting evidence before approval. Public citation links use verified source rows and expose the approved publisher label and safe HTTPS reference. Originality and genuine contextual value require editorial judgment. [Phase 16 checks](SEARCH_OPTIMIZATION.md#phase-16-advanced-search-and-editorial-quality)

## Advertising eligibility

Public article ads are held by default. An authorized ads manager reviews published copy and its translations for sponsor suitability and applies an eligibility decision to the exact fingerprint. Copy changes and a hold remove eligibility on subsequent loads. An advertising decision grants no editorial publication authority, and sponsorship cannot alter text or source evidence. Legal pages and private or insufficient editorial pages are excluded. [Publisher rules and review workflow](ADS_MANAGEMENT.md#inventory-and-controls)

## Phase 13 social distribution (2026-12-05)

Only the exact verified and human-approved public news revision is eligible for social delivery. The publisher uses approved copy and a link to that article. No AI caption rewrite occurs. A correction or withdrawal closes eligibility for a queued prior revision. Remote edit/deletion policy and D09 remain owner decisions tracked in the [dependency register](TESTING.md#u-consolidated-phase-0913-dependency-register).

## Phase 12.2 targeted hardening (2026-12-05)

The factual checker may label a tightly matched paraphrase as supported advisory. It retains the original proposition, attribution, qualifiers and literal number/date/quotation checks. The completed-study rule is limited to the same intervention and an affirmative source statement. Reviewers still compare the actual evidence, resolve conflicts and approve the exact revision. A duplicate, translation or follow-up match is an editorial candidate. Distinct places, materially different actions and distinct event dates are weighed before advisory similarity. D09 approval remains pending.

## Phase 12.1 corrective scope (2026-12-05)

Editors must assess each material segment in headlines, body, summaries, metadata and translations. Review names, dates, places, quantities, attribution and quotations against original evidence. Detected developing and sensitive content requires a distinct authorized endorsement. Exact duplicates block publication. Ambiguous candidates require a documented event comparison.

### D09 owner retention policy proposal

| Proposed term | Owner proposal |
|---|---|
| Anchor and duration | Actual publication timestamp + 168 elapsed hours |
| Deletion | Permanent article-content deletion |
| Expired public URL | HTTP 410 |
| Eligible scope | Explicitly human-classified fully AI-generated news at the exact current revision |
| Protected scope | Manual content, legal pages, shared media, required evidence, audit and publication-event integrity |
| Activation prerequisites | Explicit owner approval and verified backup, recovery and relationship integrity |

**Approval pending. Production destructive retention remains disabled.** Before implementing irreversible removal, confirm the content and retained-record boundary, tombstone identity, transactional relationship handling and recovery objectives. The dry run changes no article or URL.

## Phase 12 current implementation (2026-12-05)

Automation can collect evidence and prepare drafts; it cannot create human claim findings, verification notes, reviewer/approver identities or approval. waiting_review is a real pause. Explicit resumption requires existing independent-source/claim/event-date readiness and records the exact research fingerprint. Any later changed/stale evidence blocks generation/save/publication. Requested advisory opinions remain unverified analysis. The broader Phase11 checklist gaps—formal credibility rubric, automated claim extraction, dedicated breaking/high-risk workflows, formal AI-adjudication process and real fact-checking quality evaluation—remain pending; this phase does not certify them complete.

Scheduled publication accepts only an already manually verified, approved, scheduled exact revision; it rechecks current reviewer/approver authority and the existing source/media/publication checklist. Production automation stays blocked. Seven-day automatic removal remains the owner's requirement, with D09 anchor/deletion semantics pending. An explicit human full-AI origin classification is revision-specific; assisted/manual/substantially human-authored content must not be treated as fully generated automatically. Dry-run anchor selection is only a scenario. All legal pages, manual news, shared media, evidence, editorial records, publication events and audits remain protected; no destructive executor exists.

Conditional Phase 12 independent implementation passes isolated QA. Phases 09–12 remain PARTIALLY COMPLETE for outstanding live/policy/production acceptance. No real API/source/image/R2 call, production automated publication, destructive retention, provisioning or Phase 13 work. **152 tests / 2564 assertions PASS**. Current readiness classifications, evidence and consolidated Phase09–12 dependency register: TESTING.md. Earlier current-status sections are historical and apply to their stated scopes.

<!-- phase12-end -->

## Phase 11 current implementation (2026-12-04)

Retrieval is not verification. Registry source_type and ownership are explicit human assessments with permission/identity notes and approval identity/time. RSS publication and Atom updated time are distinct from the human-reviewed event time; updated is never substituted for missing published. Missing/invalid/future publication, older-than-30-day content, declared syndication and matching existing articles cannot contribute ready evidence. Same ownership, same host and identical excerpts cannot supply two independent confirmations. Each active factual claim needs a separately checked event date, recorded findings and exact quotations from the same research request, with two eligible independent sources including primary/official evidence. Any active contradictory relationship takes precedence and blocks readiness.

Corrections retire an assessment with an audit reason, retaining its original claim/evidence. AI primary/secondary reviews are advisory only; stale, failed, pending, contradictory or insufficient requested reviews block drafting. A successful simulated review cannot establish factual accuracy. Research readiness only permits unverified draft preparation; human editorial verification remains mandatory. No automated source credibility score, universal semantic fact-checker or exact duplicate guarantee is claimed.

Owner-authorized independent Phase 11 implementation passes isolated QA; live AI/model/search/image/R2/cPanel requirements remain pending. Phase 09 and Phase 10 remain PARTIALLY COMPLETE. No paid request, provider-native web search, production publication, provisioning or Phase 12 work. Full regression: **135 tests / 2404 assertions PASS**. Current implementation/live/production classifications and consolidated dependency register: TESTING.md, Phase 11 report. Earlier phase sections are historical.

<!-- phase11-end -->

## Phase 10 implementation status (2026-12-04)

AI outputs remain unverified material. Mandatory news-evidence-v1 instructions cannot be replaced by editable preferences. The model receives only bounded supplied evidence under an explicit untrusted-data boundary, has no tools/search/shell/SQL/configuration/publication capability and can cite only server-assigned supplied reference IDs. Unexpected lifecycle fields, fabricated source references/URLs, malformed/empty/truncated/refused/unsafe output fail validation. Structural validity is not proof of factual accuracy.

Source-free requests return insufficient evidence/research questions and cannot be saved as articles. Saved AI drafts are draft/pending, disclosed as AI-assisted, sources recorded as secondary/unverified with no manufactured verification notes, and claims/unresolved notes retained in the first revision. Human editors must inspect primary/official evidence and independently review before existing submit/verify/approve/publish gates. No automatic approval, publication, seven-day deletion or social distribution was implemented. Image generation remains pending; no generated illustration was represented as a real photograph.

Acceptance: PARTIALLY COMPLETE pending authorized live provider/model tests and deferred image/R2 prerequisites. Current A–Q report: TESTING.md. Earlier sections are historical.

<!-- phase10-end -->

## Phase 08 implemented manual workflow (2026-12-04)
The approved enum identifiers are used without adding states: draft/needs_review → verification_pending → verified → approved → published, or approved → scheduled → due manual publish. A rejected pending/verified/approved revision returns to needs_review. Scheduled revisions can return to approved by explicit cancellation; they cannot publish early. Automatic scheduling is not implemented. `articles.manage` records manual verification; `articles.publish` records approval/publication and withdrawal. Owner role retains the existing grants; no new role split is assumed.

Submission checks all saved translations, active author/category, substantive body, eligible existing featured media/alt text and at least one primary/official source. Every source needs an evidence excerpt and verification/corroboration notes before verification. The verifier's identity, timestamp and actual notes are recorded; approval is a separate action on that verified revision. URL syntax does not establish authenticity, and the application makes no external authenticity determination. Editors remain responsible for truthful independent evidence and handling conflicting/high-risk claims. Any save clears working verification/approval. Never-published drafts may be deleted; published records retain history and use withdrawal (public 404). Published URLs/content type are locked, so no new redirect policy is assumed.

Published changes are staged while the live translation remains unchanged. A substantive correction requires its actual reason and updates the public correction timestamp/reason only after renewed review/approval/publication. Formatting/metadata-only changes may be classified non-substantive; they preserve prior meaningful correction notices and original publication time. No correction repeats initial social distribution. Revision snapshots and audit identities preserve accountability. Legal/editorial publication requires an explicit review confirmation, which does not substitute for obtaining actual approved production copy (`D04`). AI origin flags/timestamps remain intact; no seven-day deletion rule was activated or applied to manual content. Retention policy remains `D09`/the authorized automation phase.

This is an operational policy specification, not final public legal copy. Publisher identity, jurisdiction, owner review and actual practices are pending. Daily news is a goal; accuracy takes precedence over volume.

## Verification gate
Record original source URL, publisher, retrieval time, event time vs publication time, factual claims and supporting evidence per revision. Prefer primary documents, official statements and credible independent reporting. Multiple syndications of one source do not count as independent confirmation. Evaluate contradictory information and retain uncertainty. Verify quotes exactly and attribute. Avoid unsupported allegations and sensational framing. For developing, high-risk or disputed reports, route to human review before publication. No fabricated author identities or first-hand reporting claims.

## Originality and media
Paraphrase responsibly, respect copyright and license restrictions, avoid scraping prohibited material, quote only appropriate portions with attribution. Keep image rights, attribution, alt text and provenance; do not portray AI-generated illustrative imagery as documentary evidence. Use real licensed or approved media when required; do not publish if rights cannot be confirmed.

## Publishing checklist
- Headline/summary match evidence; names, figures, chronology and context checked.
- Sources are accessible or recorded with legitimate evidence; no invented links or quotes.
- Duplication check passed, category and language correct, author/byline truthful.
- Media rights cleared; policy-sensitive issues reviewed; SEO metadata accurate.
- Revision approved according to authorized workflow; scheduled/publish date accurate.

## Corrections and transparency
Provide editable public About, Editorial Policy, Corrections and Contact pages. Display publication and genuine modification dates; distinguish significant corrections, retain reason and prior revision internally. Do not rewrite dates merely to imply freshness. Handle correction requests through approved contact workflow. Remove unlawful or unsafe content when authorized; preserve appropriate audit history subject to lawful retention. Label AI assistance or sponsored material as appropriate to actual practice and applicable requirements; do not misrepresent provenance.

## Testing
Feed known contradictory, old/recycled, fake-source, duplicate and misattributed stories. Confirm review blocks unsafe publication. Confirm corrections update public copy and metadata without duplicating original social distribution. Review legal pages with owner before launch.
