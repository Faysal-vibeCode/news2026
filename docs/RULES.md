# Strict Engineering & Change-Control Rules

1. New-project isolation is mandatory. Do not reuse earlier project requirements, code, prompts or designs unless explicitly supplied/authorized here.
2. Owner instructions govern scope. No unsolicited dependencies, extra pages/widgets, new frameworks, new services or architecture changes. Necessary elements supporting approved functions are allowed; record rationale and seek approval for material design decisions.
3. Follow only the supplied frontend/admin UI references, with the latest simple red/white/black list/button admin requirement. Do not clone demo data or prototype code. All public pages must remain editable through validated admin controls.
4. No hallucinated API endpoints, test outputs, provider access, deployment or success. Verify technical facts against official documentation and actual environment. Mark assumptions, proposed items and unknowns. No fake completion.
5. Every approved feature is full-stack and validated; client-side checks do not replace server validation, access policies or database integrity. No dummy buttons, mock production behavior or unhandled errors.
6. Preserve security, legal/editorial integrity and accessibility. No fabricated news, copyrighted copying, unauthorized social posting, arbitrary script injection, plaintext secrets or bypassed provider rules.
7. Fix in-scope build/logic/UI/validation errors at root cause, test regression and browser behavior. Do not hide failures or weaken tests to force green status.
8. Never make destructive changes, live publishing, paid API calls, account actions, deployments or DNS changes without authorization. Backups and rollback required for production changes.
9. Maintain consistent docs/ERD/schema/routes. Review diff, keep changes minimal, record decisions and evidence. No unexplained divergence.
10. Complete one authorized phase at a time. Stop at its boundary; PARTIAL/BLOCKED if evidence missing. Do not silently proceed. No arbitrary time, ranking or performance guarantees.

## Conflict procedure
State conflicting requirements, affected components, options and recommendation; ask owner for material resolution. Latest clear explicit instruction overrides older design detail. If an action is unsafe or impossible, explain and propose compliant alternative; do not change scope unilaterally.

## Status vocabulary
PLANNED = not started; IN_PROGRESS = actual work underway; PASS = all required evidence satisfied; PARTIAL = implemented in part or missing evidence; BLOCKED = cannot safely proceed; FAIL = test/gate failed; NOT RUN = no execution. These are not interchangeable. No test success inferred from a document or UI mock.
NOT APPLICABLE = check does not apply to current scope. Evidence classification tags: VERIFIED, NOT VERIFIED, PROPOSED, PENDING APPROVAL, BLOCKED, FAILED, NOT APPLICABLE.

## Authority hierarchy & phase discipline (Phase 00 additive clarification)
1. Authority precedence: (1) Latest explicit project owner instructions; (2) Owner-approved design references and scope; (3) `SYSTEM_ROLE.md` and `RULES.md`; (4) Approved product and technical requirements; (5) Approved architecture and database documentation; (6) Current authorized phase prompt; (7) Existing verified implementation.
2. Documentation cannot override the execution environment's actual security, permission, or platform restrictions.
3. Do not merge, skip, reorder, or independently initiate phases in `TASKS.md`. Each phase requires explicit owner authorization.
