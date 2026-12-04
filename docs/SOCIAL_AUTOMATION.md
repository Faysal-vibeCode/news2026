# Multi-platform social distribution

Phase 13.1 extends the Phase 13 Facebook Pages, X and Telegram channels implementation with Instagram, LinkedIn, Threads and Pinterest. The application uses deterministic provider fixtures for local QA. Production transport, destination posting and the distribution master switch default off. See the [Phase 13.1 evidence](TESTING.md#phase-131-social-integration-2026-12-05) and the [consolidated dependency register](TESTING.md#u-consolidated-phase-0913-dependency-register).

## Owner configuration proposal (2026-12-05)

| Setting | Proposal |
|---|---|
| Requested activation | OFF |
| Proposed destinations | Facebook Pages and Telegram channels |
| Proposed posting delay | 0 minutes |
| Proposed daily limit | 10 per destination |

Proposed post template

```text
{headline}

{summary}

Read more: {article_url}
```

The template is pending runtime implementation. The existing per-destination limit counts delivery attempts, including retries, per UTC day.

Facebook Pages text/link publication requires a Page access token, content creation authority and the applicable post permission. Telegram channel text/link publication uses the Bot API and requires the bot's channel posting permission. Official capability and destination permissions must be verified for every selected platform, and each destination requires explicit authorization. Production live requests and external publication require separate authorization and remain disabled under this proposal. [Meta Page Feed](https://developers.facebook.com/docs/graph-api/reference/page/feed/) · [Telegram sendMessage](https://core.telegram.org/bots/api#sendmessage) · [Telegram channel administrator permissions](https://core.telegram.org/bots/api#chatmemberadministrator)

## Provider capabilities and authorization

| Destination | Implemented operation | Authorization and verification | Isolated | Live |
|---|---|---|---|---|
| Facebook Pages | Page feed text/link or one public photo and a confirmed Page post ID | Meta authorization code flow. Bounded Page selection and verified Page ownership/task, Page token, app, scopes and applicable target grants. Requires pages_show_list, pages_read_engagement and pages_manage_posts. [Page Feed](https://developers.facebook.com/docs/graph-api/reference/page/feed/) · [Page Photos](https://developers.facebook.com/docs/graph-api/reference/page/photos/) · [Page list](https://developers.facebook.com/docs/graph-api/reference/user/accounts/) | Fixture verified | **Blocked — external configuration and provider approval.** Page grant, reviewed application and live photo fetch pending. |
| X | Text/link or one prepared still image, rotation/revocation, text-post lookup by known ID | Confidential OAuth 2.0 client with PKCE S256. Required text scopes tweet.read, tweet.write, users.read and offline.access. The independently disabled media option also needs media.write and a newly authorized token. [OAuth scopes and PKCE](https://docs.x.com/fundamentals/authentication/oauth-2-0/authorization-code) · [Upload Image](https://docs.x.com/x-api/media/upload-media) · [Create Post](https://docs.x.com/x-api/posts/create-post) | Fixture verified | **Blocked — external configuration and owner authorization.** Account, write access and pay-per-use entitlement pending. |
| Telegram channels | Text/link or a single approved public photo, verified chat/message receipt | Owner supplies bot token and channel username or numeric ID. Verify getMe, channel getChat and getChatMember with can_post_messages. Paid broadcast flag is false. [Bot API](https://core.telegram.org/bots/api) | Verified | Pending approved bot/channel and provider reachability of public photo URL |
| Instagram | One approved public JPEG, caption and final media ID | Professional account and Business Login. Requires instagram_business_basic and instagram_business_content_publish. Validate account identity and permission-protected publishing usage endpoint. Supports long-lived token exchange and eligible refresh. [Business Login](https://developers.facebook.com/documentation/instagram-platform/instagram-api-with-instagram-login/business-login) · [Publishing](https://developers.facebook.com/documentation/instagram-platform/content-publishing) · [Publishing limit](https://developers.facebook.com/documentation/instagram-platform/instagram-graph-api/reference/ig-user/content_publishing_limit) | Fixture verified | **Blocked — provider approval and external configuration.** Review/Advanced Access when applicable, actual consent and CDN fetch still pending. |
| LinkedIn | Owned member article/link post and receipt URN from the response header | Confidential OAuth, openid, profile and w_member_social, matched token introspection and member identity. Requires product entitlement and a supported configured Posts version. Expired grants require reconnection in this implementation. [OAuth](https://learn.microsoft.com/en-us/linkedin/shared/authentication/authorization-code-flow) · [Token introspection](https://learn.microsoft.com/en-us/linkedin/shared/authentication/token-introspection) · [Posts API](https://learn.microsoft.com/en-us/linkedin/marketing/community-management/shares/posts-api?view=li-lms-2026-08) | Fixture verified | **Blocked — provider approval and external configuration.** Actual app products and member grant pending. Organization posting and image upload are implementation gaps. |
| Threads | Text/link or one approved public JPEG and final thread ID | Authorization Code with state, threads_basic and threads_content_publish, same-app debug and user identity. Supports long-lived token rotation where eligible. [Authorization](https://developers.facebook.com/documentation/threads/get-started/get-access-tokens-and-permissions) · [Token debug](https://developers.facebook.com/documentation/threads/troubleshooting/debug-access-token) · [Publishing](https://developers.facebook.com/documentation/threads/posts) | Fixture verified | **Blocked — provider approval and external configuration.** Approved tester or reviewed app, authorized destination and CDN fetch pending. |
| Pinterest | One approved public image Pin with article link and matched board receipt | OAuth and owned public board selection under a business account. Requires boards:read, pins:write and user_accounts:read. Supports refresh-token rotation and ownership reverification. [Authorization](https://developers.pinterest.com/docs/getting-started/set-up-authentication-and-authorization/) · [Official OpenAPI contract](https://github.com/pinterest/api-description) | Fixture verified | **Blocked — provider approval and external configuration.** App access, business account, consent and live image acceptance pending. |

The registry has seven adapters. The conditional candidates below have no adapter.

| Candidate | Classification and official scope |
|---|---|
| YouTube | **Blocked — provider approval and owner authorization.** Community text/photo writes are a partner pilot. Video upload is a separate video workflow with OAuth, audit and quota. [Community Posts](https://developers.google.com/youtube/data/reference/rest/v3/posts) · [Video Upload](https://developers.google.com/youtube/data/reference/rest/v3/videos/insert) |
| TikTok | **Unsupported — policy for the proposed internal unattended workflow.** Direct Post requires creator-facing consent and export controls. Public app audit and audience-use policy apply. [Direct Post](https://developers.tiktok.com/docs/en/content-posting-api-reference-direct-post) · [Content Sharing Guidelines](https://developers.tiktok.com/docs/en/content-sharing-guidelines) |
| Bluesky | **Blocked — owner authorization.** Record writes return AT URI and CID. A future implementation needs OAuth/DPoP and validated identity/PDS routing. [AT Protocol writes](https://atproto.com/guides/writing-data) · [OAuth](https://atproto.com/specs/oauth) |
| Mastodon | **Blocked — owner authorization.** OAuth status writes, per-instance limits, account consent and restricted instance validation. [Statuses](https://docs.joinmastodon.org/methods/statuses/) |
| Reddit | **Blocked — owner authorization and provider access.** OAuth submit scope, API access terms and community posting rules. [Submit](https://www.reddit.com/dev/api/#POST_api_submit) · [Data API Terms](https://redditinc.com/policies/data-api-terms) |
| Discord | **Blocked — owner authorization.** Authorized channel/webhook, confirmation mode and per-route rate policy. [Execute Webhook](https://docs.discord.com/developers/resources/webhook#execute-webhook) |
| WhatsApp | **Blocked — owner authorization.** Recipient business messaging, templates and consent require their own approved workflow. [Business templates](https://developers.facebook.com/docs/graph-api/reference/whats-app-business-account/message_templates/) |
| RSS | **Unsupported — social publishing operation.** RSS is a separate public syndication format. |

Application caps count attempts rather than provider spend. Actual provider quotas, app entitlements, pricing and final remote status require evidence before production. Current limits, approval requirements and cost risk use the linked platform references. [X pricing](https://docs.x.com/x-api/getting-started/pricing) · [Meta rate limits](https://developers.facebook.com/docs/graph-api/overview/rate-limiting) · [LinkedIn rate limits](https://learn.microsoft.com/en-us/linkedin/shared/api-guide/concepts/rate-limits)

The implemented scope uses fixed editorial formatting. Editable templates, external-post edits/deletions, audience analytics and out-of-scope media types remain independent gaps.

## Lifecycle

1. An authorized user starts OAuth from the administration for the six supported OAuth providers. Register the exact protected HTTPS callback at the configured origin for each selected provider, using /admin/social/callback/{provider}. Consent results in an explicit eligible destination selection. Each state is short-lived, actor-, session-, provider- and callback-bound, hashed at rest and consumed once. The verifier and staged credentials are encrypted. Telegram authorization uses the Bot API.
2. A linked destination starts with posting disabled. Reverification inspects the current grant. Definite permission loss closes the destination. X, Instagram, Threads and Pinterest refresh use the guarded lease and replace the stored encrypted token set. A failed or abandoned rotation requires reconnection. Local disconnect clears credentials. Remote revocation exists for X and can become unconfirmed. The other grants use provider-side revocation. Keep APP_KEY recovery protected.
3. An authorized user with social.manage and articles.publish explicitly sets platforms, categories, locales, windows, daily attempt limits and concurrency. The master and per-account start watermarks prevent retroactive sharing after activation or reconnection. The settings actor and destination actor must retain permissions.
4. The CMS writes its existing unique first-publication event inside the publication transaction. After commit it requests fan-out. The scheduler also scans pending events and due records. Each event/account pair has a database unique key. Fan-out evaluates the exact verified approved news revision and an eligible language, and freezes a payload fingerprint. The worker rechecks current visibility, revision, authorization, configuration, payload and capacity before sending.
5. The public destination is the published article route on the configured HTTPS origin with its approved locale. The approved headline and summary supply copy inside provider bounds. Photo mode requires a rights-cleared ready public manifest, supported bytes and dimensions, and a verified production R2 configuration. X reads only the configured public storage object under its checked key, SHA-256, length and decoded MIME. Provider payloads retain credit and use supported AI disclosures for marked media in Instagram and Threads. Pinterest holds marked generated images pending a supported disclosure decision.
6. Delivery work uses ID-only Laravel database jobs. A delivery stores its validated provider media ID separately, waits for readiness and checks the same exact approved revision and authorization before every stage. The bounds are six successful preparation steps and three other attempts. Confirmed rate limits use bounded retries. Ambiguous transport, receipt or interrupted sends move to unknown. The known X post lookup currently covers text/link and compares author, text, destination URL and attempt time. Unknown rows have no automatic replay.

The Website Settings navigation editor manages public footer profiles. Profile URLs pass a provider/path allowlist on save and render. Public CDN access, external preview crawls, quotas and permissions require live acceptance. The delivery screen shows escaped payload text, timestamps, preparation state and confirmed receipts. Raw provider responses and credentials stay outside delivery history.

## Production controls

The distinct production gates are documented in the [deployment runbook](DEPLOYMENT.md#phase-13-social-shared-host-planning-2026-12-05). The once-per-minute Laravel scheduler uses shared scheduler locking. Run the social database worker on the approved host with a 75-second job timeout and 120-second visibility timeout. Verify actual outbound DNS/TLS, the host scheduler and worker lifecycle, provider review/access, cost exposure, exact callback hosts, and authorized minimal delivery before enabling production. Worker interruption can leave an ambiguous remote outcome requiring investigation.

Corrections, withdrawals and expiry continue through the CMS. An edited revision neither creates another first-publication event nor authorizes pending sends for the prior revision. Existing remote posts remain subject to an owner-approved lifecycle. D09 remains a read-only proposal pending explicit approval and backup/restore verification.
