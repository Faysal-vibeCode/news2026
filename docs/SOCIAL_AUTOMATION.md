# Multi-platform social distribution

Phase 13 implements Facebook Pages, X and Telegram channels. The application uses deterministic provider fixtures for local QA. Production transport, destination posting and the distribution master switch all default off. See the [execution report and dependency register](TESTING.md#phase-13-social-distribution-2026-12-05).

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
| Facebook Pages | Page feed text/link and returned Page post ID | Meta authorization code flow. Filter Page choices for content creation. Validate Page token app, type, scopes, target grants, expiry when returned, and Page identity. Requires pages_show_list, pages_read_engagement and pages_manage_posts. [Page Feed](https://developers.facebook.com/docs/graph-api/reference/page/feed/) · [Page list](https://developers.facebook.com/docs/graph-api/reference/user/accounts/) · [Login](https://developers.facebook.com/documentation/facebook-login/guides/advanced/manual-flow) · [Token debug](https://developers.facebook.com/docs/facebook-login/guides/%20access-tokens/debugging/) | Verified | Pending app/access approval, authorized Page and consent |
| X | Text/link, token refresh/revocation and lookup of a known post ID | Confidential OAuth 2.0 client with PKCE S256. Verify token scopes and authenticated user identity. Requires tweet.read, tweet.write, users.read and offline.access. [OAuth scopes and PKCE](https://docs.x.com/fundamentals/authentication/oauth-2-0/authorization-code) · [Token lifecycle](https://docs.x.com/fundamentals/authentication/oauth-2-0/user-access-token) · [Create Post](https://docs.x.com/x-api/posts/create-post) · [Lookup](https://docs.x.com/x-api/posts/get-post-by-id) | Verified | Pending app permissions, billing authorization and approved account |
| Telegram channels | Text/link or a single approved public photo, verified chat/message receipt | Owner supplies bot token and channel username or numeric ID. Verify getMe, channel getChat and getChatMember with can_post_messages. Paid broadcast flag is false. [Bot API](https://core.telegram.org/bots/api) | Verified | Pending approved bot/channel and provider reachability of public photo URL |

The registry has three adapters. Each lower row is a candidate with no publishing implementation.

| Candidate | Capability and condition to evaluate before implementation |
|---|---|
| LinkedIn | Organic member/organization posts with app product, correct author and permission. [Posts API](https://learn.microsoft.com/en-us/linkedin/marketing/community-management/shares/posts-api?view=li-lms-2026-08) |
| Threads | Text or eligible media, threads_basic and threads_content_publish, app access review. [Threads Posts](https://developers.facebook.com/documentation/threads/posts) |
| Instagram | Professional account, eligible media, separate create/publish lifecycle and public media access. [Content Publishing](https://developers.facebook.com/documentation/instagram-platform/content-publishing) |
| Pinterest | Approved board, Pin support and visual asset. [Pins API](https://developers.pinterest.com/docs/api/v5/pins-create/) |
| YouTube | Approved video workflow and upload access. [videos.insert](https://developers.google.com/youtube/data/reference/rest/v3/videos/insert) |
| TikTok | Eligible video or photo, audited client, posting UX and user consent. [Direct Post](https://developers.tiktok.com/docs/en/content-posting-api-get-started) |
| Bluesky | Approved account and AT Protocol post lifecycle. [Posts](https://docs.bsky.app/docs/advanced-guides/posts) |
| Mastodon | Approved instance, public DNS and instance-specific OAuth and posting policy. [Status API](https://docs.joinmastodon.org/methods/statuses/) |
| Reddit | Approved app and community posting policy. [Submit API](https://www.reddit.com/dev/api/#POST_api_submit) |
| Discord | Approved bot or channel webhook credentials. [Webhook API](https://docs.discord.com/developers/resources/webhook#execute-webhook) |
| WhatsApp | Separate business messaging consent and policy review. [Cloud API messaging](https://developers.facebook.com/docs/whatsapp/cloud-api/guides/send-messages) |
| RSS | Non-social syndication. The Phase 13 registry does not consume RSS destinations. |

The implemented scope uses fixed editorial formatting. It does not include Facebook or X image attachments, media-container workflows, editable templates, external-post edits/deletions, webhooks, audience analytics or a public sharing widget.

## Lifecycle

1. An authorized user starts Meta or X OAuth from the administration. Register the exact protected HTTPS callbacks at the configured public origin, ending in /admin/social/callback/facebook and /admin/social/callback/x. Approved consent results in an explicit eligible destination selection. Each state is short-lived, actor-, session-, provider- and callback-bound, hashed at rest and consumed once. The verifier and staged credentials are encrypted. Telegram authorization uses the Bot API rather than an OAuth callback.
2. A linked destination starts with posting disabled. Reverification inspects the current grant. Definite permission loss closes the destination. X refresh uses a guarded lease and rotates the stored encrypted token set. A failed/abandoned refresh requires reconnection. Local disconnect clears credentials. Remote revocation exists for X and can become unconfirmed. Meta/Telegram grants require provider-side revocation outside the application. Keep APP_KEY recovery protected.
3. An authorized user with social.manage and articles.publish explicitly sets platforms, categories, locales, windows, daily attempt limits and concurrency. The master and per-account start watermarks prevent retroactive sharing after activation or reconnection. The settings actor and destination actor must retain permissions.
4. The CMS writes its existing unique first-publication event inside the publication transaction. After commit it requests fan-out. The scheduler also scans pending events and due records. Each event/account pair has a database unique key. Fan-out evaluates the exact verified approved news revision and an eligible language, and freezes a payload fingerprint. The worker rechecks current visibility, revision, authorization, configuration, payload and capacity before sending.
5. The public destination is the published article route on the configured HTTPS origin, with its approved locale in the URL. The approved headline and summary supply copy inside provider bounds. A field exceeding the conservative bound is omitted whole. The fallback link or card identifies the published article. No caption is generated by AI. Telegram photo mode requires the rights-cleared ready public manifest, configured media origin and supported bytes/dimensions. If photo is required and validation fails, the row is skipped.
6. Delivery work uses ID-only Laravel database jobs. Attempts are capped at three. Confirmed rate limits use bounded retries and honor the provider delay. Authentication failure closes that authorization version. Ambiguous transport/receipt, timeout and abandoned sending move to unknown. Operators may record an investigation; an X known-post lookup can confirm exact author, text, destination URL and attempt time. Unknown rows do not send a second request automatically.

The Website Settings navigation editor separately manages public footer profiles, including label, enablement, locale and order. Profile links pass a provider/path allowlist on save and render. Telegram photo host proof, external link preview crawl, quotas and permissions require live acceptance. Provider IDs or links appear only where the response evidence supports them. Delivery history exposes local status, elapsed timestamps and attempts. Inputs and output never include raw provider error bodies or credentials.

## Production controls

The distinct production gates are documented in the [deployment runbook](DEPLOYMENT.md#phase-13-social-shared-host-planning-2026-12-05). The once-per-minute Laravel scheduler uses shared scheduler locking. Run the social database worker on the approved host with a 75-second job timeout and 120-second visibility timeout. Verify actual outbound DNS/TLS, the host scheduler and worker lifecycle, provider review/access, cost exposure, exact callback hosts, and authorized minimal delivery before enabling production. Worker interruption can leave an ambiguous remote outcome requiring investigation.

Corrections, withdrawals and expiry continue through the CMS. An edited revision neither creates another first-publication event nor authorizes pending sends for the prior revision. Existing remote posts remain subject to an owner-approved lifecycle. D09 remains a read-only proposal pending explicit approval and backup/restore verification.
