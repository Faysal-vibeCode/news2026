# Technical Requirements Document

## System constraints
Laravel 13 on a compatible PHP runtime; Blade server rendering; Bootstrap 5, HTML5, CSS, minified jQuery. Cloudflare R2 and cPanel. Proposed relational engine: MySQL, subject to owner approval. No SPA or unapproved framework. Version pinning and runtime checks in TECH_STACK.

| ID | Technical contract | Verification |
|---|---|---|
| T01 | Public GET routes SSR, stable canonical URLs, semantic HTML | HTTP tests and rendered HTML inspection |
| T02 | Structured admin content editing, server-side validation, policies | CRUD, unauthorized and invalid-input tests |
| T03 | Page/editor registry covers all public routes | Route coverage matrix and browser publish/edit checks |
| T04 | News publication transaction and durable delivery | rollback, crash/retry, duplicate tests |
| T05 | AI adapter and independent source verification | malformed output, conflicting claims, timeout tests |
| T06 | R2 storage with validated media and cacheable delivery | upload, replacement, unavailable-storage tests |
| T07 | Official social API adapters with status reconciliation | sandbox and rate-limit tests |
| T08 | Advertising config with approved placements only | disabled, blocked-script, mobile tests |
| T09 | Cache invalidation on content/config changes | stale/preview/auth isolation tests |
| T10 | SEO generation and locale consistency | sitemap, canonical, schema validation |
| T11 | Secure admin sessions, CSRF, access policies, logs | security regression |
| T12 | Scheduler, queue, runtime, backup/restore | staging deployment and recovery rehearsal |

## Implementation conventions
Use thin controllers, Form Requests for validation, policies/gates for authorization, services for complex workflows, Eloquent models, transactions for multi-record writes, named routes, Blade components and config-backed integrations. Use server-rendered forms with progressive enhancement; AJAX only where justified. Validate client and server; server is authoritative. Never use raw request payload mass assignment. Keep UTC in storage and render selected locale/timezone. Use stable identifiers and explicit publication state transitions.

## Error handling and observability
Return appropriate HTTP status and user-readable errors; retain safe input on form failure; do not expose stack traces. Assign correlation IDs to publish/generation/share jobs; log redacted context, duration, status and failures. Set bounded timeouts, retries and concurrency; avoid retry storms. Distinguish validation, authorization, transient network and permanent provider failure.

## Environment decision gates
Verify Composer dependencies, PHP web/CLI parity, database version and privileges, public root, cron cadence, worker lifetime, resource limits, TLS, R2 credentials and API capabilities. If incompatible, report blocked; do not replace stack or deploy a workaround without approval.
