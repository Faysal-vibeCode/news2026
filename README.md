# Global News Web Application

**Revision:** 1.22 | **Date:** 2026-12-06 | **Status:** Phase 22 release preparation and local deployment verification are documented. Restricted staging is blocked pending host evidence and deployment authorization. Public launch is no-go. [Phase 22 execution report](docs/TESTING.md#phase-22-deployment-preparation-and-rehearsal) · [Deployment runbook](docs/DEPLOYMENT.md#phase-22-release-package-and-staging-procedure)

This is a clean-slate project. The documentation applies only to the requirements and design references supplied for this new project. No previous project code, assumptions or features are inherited.

## Approved owner requirements
- Laravel 13 / PHP, Blade, Bootstrap 5, HTML5, CSS and minified jQuery; Cloudflare R2; cPanel deployment.
- Public frontend must match the supplied screenshot. Admin must retain the supplied dashboard's simple layout and use button-like sections, list-style navigation/content, and a red/white/black palette. No unnecessary elements.
- Every public page must have an admin-managed content and customization path, including necessary legal pages. No code editor or arbitrary redesign is implied.
- Daily authentic AI-assisted news; automatic sharing upon publication to Facebook and other eligible online platforms; banner and interstitial advertisements.
- Global access, responsive design, lazy loading, strong SEO/AEO/AIO/GEO/SXO, systematic validation, tests, debugging, fixes and real-browser verification.

## Decisions pending owner approval or environment verification
MySQL 8.4.9 and the English/Bengali schema are implemented locally. Live R2 account/buckets/public media domain, production cPanel capabilities, publisher/legal copy, role/retention policy, AI provider/model/quotas, social permissions and ad activation remain pending as recorded in CHANGELOG.md. Execute only the authorized phase; production deployment and account actions require their own scope.

## How to use this pack
Application source is in app/, resources/, routes/ and database/; the 24 supporting project documents are in docs/. Original design references remain in design/. Start with SYSTEM_ROLE.md and RULES.md and execute only the authorized phase in TASKS.md. Current execution reports in TESTING.md distinguish local, isolated browser and live-host evidence.

The current lock requires PHP `^8.4.1`. Use a verified patched Composer when running `composer setup` to install the locked dependencies, create `.env` if needed and build the Blade assets. Configure the intended MySQL connection and generate an application key for a new environment only when `APP_KEY` is empty. Run migrations separately after verifying the target and its backup prerequisites. `composer dev` starts the loopback HTTP server. Run `npm run sync:assets` after editing the public CSS or JavaScript source. [Deployment runbook](docs/DEPLOYMENT.md)

## Document index
| Document | Responsibility |
|---|---|
| [SYSTEM_ROLE](docs/SYSTEM_ROLE.md) | Global agent contract |
| [PRD](docs/PRD.md) | Product scope and acceptance |
| [TRD](docs/TRD.md) | Technical requirements and integration |
| [ARCHITECTURE](docs/ARCHITECTURE.md) | Components and boundaries |
| [TECH_STACK](docs/TECH_STACK.md) | Compatibility and dependencies |
| [ERD](docs/ERD.md) | Proposed entity relationships |
| [DATABASE](docs/DATABASE.md) | Proposed schema and integrity |
| [FRONTEND](docs/FRONTEND.md) | Public rendering and editable pages |
| [BACKEND](docs/BACKEND.md) | Admin behavior and workflows |
| [UI_UX](docs/UI_UX.md) | Locked references and visual rules |
| [API](docs/API.md) | Internal/external contracts |
| [AI_ENGINE](docs/AI_ENGINE.md) | AI provider and generation workflow |
| [EDITORIAL_POLICY](docs/EDITORIAL_POLICY.md) | Verification and editorial governance |
| [SEO](docs/SEO.md) | Technical, article and news SEO |
| [SEARCH_OPTIMIZATION](docs/SEARCH_OPTIMIZATION.md) | AEO/AIO/GEO/SXO |
| [SOCIAL_AUTOMATION](docs/SOCIAL_AUTOMATION.md) | Multi-platform distribution |
| [ADS_MANAGEMENT](docs/ADS_MANAGEMENT.md) | Banner and interstitial controls |
| [PERFORMANCE](docs/PERFORMANCE.md) | Budgets and measurement |
| [SECURITY](docs/SECURITY.md) | Security, privacy and safe customization |
| [TESTING](docs/TESTING.md) | Validation, browser test and regression |
| [DEPLOYMENT](docs/DEPLOYMENT.md) | cPanel production runbook |
| [RULES](docs/RULES.md) | Scope and engineering rules |
| [TASKS](docs/TASKS.md) | 24 phase roadmap and gates |
| [CHANGELOG](docs/CHANGELOG.md) | Decisions and evidence log |

## Baseline terminology
**Required** means owner-stated scope or a necessary safety/integrity constraint. **Proposed** means a design recommendation, not an approved technology or feature. **Pending** means verify or obtain approval before implementation. Current execution sections record implemented and verified behavior. Earlier planning requirements and historical reports retain their stated scope; pending integrations and targets are not completion claims.
