# Multi-Platform Social Distribution

Owner requirement: begin automatic sharing when a news post is published, Facebook first and all eligible online platforms. Universal simultaneous success is impossible: API access, formats, quotas, review and permissions vary. No browser automation, unofficial credential scraping or prohibited spam. This matrix is a candidate channel list, not a claim of working integration.

| Channel | Proposed integration | Activation gate |
|---|---|---|
| Facebook Pages | Official Graph API Page feed | Owned Page, app review/permissions incl. pages_manage_posts as applicable |
| Instagram | Official professional publishing API | Eligible account and supported image/video format |
| X | Official X API | Write access, quota and cost approval |
| LinkedIn | Official Posts API | Authorized member/organization and required scopes |
| Threads | Official Threads API | Supported account and publishing permission |
| Telegram | Bot API | Authorized channel and bot privileges |
| Pinterest | Official Pins API | Approved account, valid visual asset |
| Reddit | Official authorized API | Subreddit rules, account permissions, anti-spam compliance |
| Bluesky | AT Protocol | Authorized account and supported post format |
| Mastodon | Instance API | Account authorization, instance policy |
| Discord | Authorized bot/webhook | Channel owner approval |
| WhatsApp | Authorized business messaging only | Opt-in, policy and permitted messaging format; not generic public feed |
| YouTube | Official video upload APIs | Approved video content and access; no text-link upload assumption |
| TikTok | Official content posting APIs | Approved client and compatible media/consent; verify automation eligibility |
| RSS | Public XML feed | Valid feed, canonical URLs; not a social account |

Recheck official platform docs, API costs and account permissions individually before implementing. Facebook Page endpoint reference (checked 2026-12-03): https://developers.facebook.com/docs/graph-api/reference/page/feed/

## Trigger and reliability
Publication transaction writes unique event; after commit, dispatcher starts each eligible job independently. Ensure public URL is accessible, choose accurate platform-specific text, canonical link and rights-cleared media. Do not block article publication on social failure. Unique event/account key, payload hash, attempt history and remote post ID prevent repeated posting. States: pending, queued, sending, delivered, retry_wait, failed, unknown, skipped. A timeout after request may mean success; reconcile via provider lookup when supported; otherwise mark unknown and require manual review before retry. Handle token expiry, rate limits (Retry-After), transient errors, permanent permission/format failures and max attempts. Do not retry permanent failures blindly. Scheduler recovers undispatched events. No auto repost on edit/correction without approved policy.

## Admin management
Use compact list with platform/account, connection status, toggle, permissions, last result, post ID/link and safe retry. Credentials masked/encrypted. Enable only verified eligible integrations; clearly show unsupported or pending, no fake connected status. Manual test should not publish live content without consent.

## Acceptance
Test rollback (no share), single publish fan-out, repeat event dedupe, disabled account, provider rejection/429, timeout after remote acceptance, queue restart, invalid media, partial success, safe manual retry and status reconciliation. Sandbox proof separate from live authorization. All enabled channels must pass; unsupported channels documented as skipped. Measure publication-to-dispatch and delivery latency, not guarantee zero delay.
