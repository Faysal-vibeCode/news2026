# Project Agent Instructions

## Working agreement

- Work as a senior full-stack engineer. Implement the authorized task directly, preserve the existing Laravel architecture and approved UI, and follow the owner's latest instructions.
- Read the relevant project documentation before changing behavior. Keep code and documentation in English; communicate concisely with the owner in Bangla/Banglish when appropriate.
- Preserve human editorial approval, authentication/RBAC, encrypted credentials, source verification, and all live-service/publication/retention gates.
- Run checks appropriate to the actual change. Report verified results and outstanding dependencies accurately; never invent successful tests, live integrations, or publication readiness.
- Do not start another implementation phase without authorization.
- D09 is an owner proposal pending explicit approval. Keep production destructive retention disabled until approval and verification of backup, recovery, and protected record relationships. See `docs/EDITORIAL_POLICY.md`.

## Mandatory Git completion workflow

The owner authorizes committing and pushing completed task changes to:

`https://github.com/Faysal-vibeCode/news2026.git`

After every completed task:

1. Review the working tree and the staged diff. Stage the changes belonging to the task and any necessary documentation updates; preserve unrelated work.
2. Exclude real environment files, credentials, private keys, database dumps, private QA artifacts, runtime caches/logs/sessions, generated dependencies, and temporary login/state files. Keep `.env.example` free of real secrets.
3. Run the relevant verification, then create a clear commit describing the completed work.
4. Push the commit to `origin` on the current authorized branch. Use `main` for the initial repository setup. Routine commits and pushes are already authorized; do not ask for the same permission again.
5. Verify that the remote branch contains the local commit. Report the commit and push result in the final response.

If no files changed, do not create an empty commit; verify the current branch is synchronized and report that result.

Never force-push, rewrite remote history, discard unrelated changes, or commit secrets. If authentication, branch protection, or a remote conflict prevents a safe push, preserve the completed work and report the concrete blocker. Never claim a successful push without remote verification.
