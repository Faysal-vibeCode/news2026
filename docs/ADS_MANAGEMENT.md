# Advertising Management

## Phase 14.2 development handover

Approved development migrations are applied. All stored placements are inactive, and campaign and reporting tables are empty. The proposal uses Google AdSense, Google Privacy & Messaging, vignettes OFF and read-only reporting. Live ads, actual reporting authorization, tracking and production activation require separate approval. The live consent contract denies by default pending approved CMP deployment and regional validation. [Handover and runtime verification](TESTING.md#phase-142-development-synchronization-and-handover)

## Phase 14.1 serving and reporting

The public renderer uses the existing campaign registry and editorial eligibility checks. The Google template accepts only validated publisher and unit IDs and the canonical HTTPS loader. One script promise is shared per document. An eligible unit mounts at most once, and viewport checks occur before the unit initializes. The isolated browser substitutes a loopback script that records initialization without contacting Google. Loader errors remove the unusable unit. [Responsive display behavior](https://support.google.com/adsense/answer/9183362)

Live eligibility requires the master, provider and campaign switches, the exact authorized HTTPS origin and publisher, approved placements, a verified CMP decision and reviewed CSP configuration. Live Google consent continues to deny serving. Public pages with eligible Google slots get a per-response script nonce, strict-dynamic and explicit reviewed frame, image and connection origins. The site keeps eligible consent-dependent HTML private and no-store. Administrative CSP stays same-origin. Verify actual resource hosts and policy on the authorized host before enabling the live gate. [AdSense CSP guide](https://support.google.com/adsense/answer/16283098) · [Google consent requirements](https://support.google.com/adsense/answer/13554116)

AdSense accounts and reports uses a dedicated read-only Google OAuth client. The flow binds a single-use state to the initiating administrator and session. PKCE S256 is enabled by default and the approved live client still needs verification. Account selection is limited to returned accounts. Tokens are encrypted and kept outside the reporting UI and audit payloads. A reporting grant may be disconnected locally or revoked through the separately enabled provider connection. Use a dedicated Google Cloud project for live reporting because Google revocation can invalidate other grants for that project. [Google web OAuth and revocation](https://developers.google.com/identity/protocols/oauth2/web-server) · [Account discovery](https://developers.google.com/adsense/management/reference/rest/v2/accounts/list)

Manual synchronization covers at most 31 calendar days and 1,000 rows. Reports group by date and ad unit in the selected account's reporting timezone. Impressions, clicks and estimated earnings retain explicit zero and missing values. Currency comes from the provider header. Valid rows are upserted under an administrator-specific lock and failed runs preserve history. Rate limits defer the next attempt. Scheduled reporting and finalized earnings remain outside the implemented contract. [Report generation](https://developers.google.com/adsense/management/reference/rest/v2/accounts.reports/generate) · [Dimensions](https://developers.google.com/adsense/management/reference/rest/v2/Dimension) · [Metrics](https://developers.google.com/adsense/management/reference/rest/v2/Metric) · [Limits](https://developers.google.com/adsense/management/appendix/limits)

Google-managed vignettes are disabled in this proposal. Regional rules, consent retention, disclosures, sponsor policy and sensitive-content eligibility still require owner decisions. [Google vignette guidance](https://support.google.com/adsense/answer/16531962)

## Owner configuration proposal

Recorded 2026-12-05. The advertising master stays **OFF**. The owner authorizes isolated implementation with the following configuration proposal. Advertising Controls shows the proposed network, CMP and vignette setting as read-only status.

| Setting | Owner proposal |
|---|---|
| Primary advertising network | Google AdSense |
| Consent management platform | Google Privacy & Messaging, proposed |
| Vignette format | Disabled |
| Reporting | Read-only integration with isolated fixtures |
| Additional ad networks | No additional networks approved |
| Live ads, actual account connection, tracking and production activation | Disabled pending separate authorization |

| Requested placement | Eligible device scope |
|---|---|
| Top Banner | Desktop, tablet and mobile with sufficient container space |
| Left Sidebar | Wide desktop only, with sufficient space beside the content |
| Right Sidebar | Wide desktop only, with sufficient space beside the content |
| Bottom Banner | Desktop, tablet and mobile with sufficient container space |
| Inline Advertisement | Desktop, tablet and mobile on eligible articles |

Omit side banners before initialization where space is insufficient. The existing isolated layout uses a minimum viewport width of 1,440 CSS pixels for sidebars. The proposed inline location still requires verification of the corresponding AdSense format and its placement rules. [Responsive display specifications](https://support.google.com/adsense/answer/9183362) · [Placement policies](https://support.google.com/adsense/answer/1346295)

Live activation requires separate owner authorization and verification of the network integration, format and available space for each placement, regional consent and applicable CMP, publisher account, and site ownership and approval. Use inert fixtures for QA. Artificial impressions and clicks are prohibited. [Consent requirements](https://support.google.com/adsense/answer/13554116) · [Publisher and site approval](https://support.google.com/adsense/answer/7584263) · [Invalid traffic policy](https://support.google.com/adsense/answer/16737)

## Approved providers and formats

| Provider or format | Phase 14 implementation | External acceptance |
|---|---|---|
| Direct sponsorship | First-party image banners using approved Media Library records, labeled sponsor links and no application impression or click collection | Owner-approved sponsors, creative, destinations, policy and delivery origin. Live activation is separately gated. |
| Google AdSense responsive display | Structured publisher and unit, strict import of one canonical responsive snippet, escaped code preview, static isolated public fixture, and separate site verification and seller controls | Verified ownership, Google account and site approval, certified CMP, approved regional behavior, production CSP and separately authorized live verification |
| Google Auto ads and vignettes | Vignettes are disabled. The application has no overlay or navigation interception. | Any later use requires separate approval and verification of the provider-side settings. |
| Other ad networks | Reserved for a reviewed provider adapter after explicit approval | Identify provider, permitted formats and obligations. |

Google documents the responsive snippet, allowed changes, site review, placement and overlay behavior. Standard display inventory is ineligible for a custom popup. Keep editorial material and sponsored creative visually separate. [Responsive code](https://support.google.com/adsense/answer/9183362) · [Code policies](https://support.google.com/adsense/answer/1354736) · [Connect a site](https://support.google.com/adsense/answer/7584263) · [Placement policies](https://support.google.com/adsense/answer/1346295) · [Auto ads](https://support.google.com/adsense/answer/9261805) · [Vignettes](https://support.google.com/adsense/answer/16531962)

## Inventory and controls

Use **Advertising** in the existing administration navigation with `ads.manage`. Inventory supports provider, placement and status filters, pagination, creation, editing, preview and confirmed archival. Archive disables the campaign and retains its creative reference and audit history. The reports page shows configuration activity and links to the provider reporting status.

| Placement | Surface |
|---|---|
| Top banner | Below site navigation |
| Left and right sidebar | Beside content on viewports at least 1,440 CSS pixels wide |
| Inside articles | After the first eligible top-level paragraph when at least two substantive standalone paragraphs are present |
| Bottom banner | After main content and above the footer |
| Legacy generic sidebar and interstitial | Reserved |

The runtime checks host authorization, master, provider, placement and campaign switches, consent, editorial state, scope, schedule and creative. Input schedules use `Asia/Dhaka` and stored timestamps use UTC. Starts are inclusive and ends exclusive. Route scope targets homepage, category, published news or published blog. Language and category use the site's active records. Device groups are mobile below 768 px, tablet 768–1023 px and desktop from 1024 px. A single combined lookup ranks up to 12 candidates per eligible device and placement by priority and ascending record ID. Each slot inserts at most one creative during a page visit. Delayed mounts recheck the end time and viewport.

Control changes and preference withdrawal apply to the next response. A currently open document can retain its mounted sponsorship until navigation, refresh or the campaign end time. Any later provider-side Auto ads setting has its own controls in the approved account.

Listings require the catalog switch and at least three distinct visible homepage articles or three items on the current category page. An article needs an active category, indexed public verified content, sufficient body text and an exact-copy advertising review recorded by an authorized editor. A hold or change to the fingerprint suppresses ads on the next response. Admin, login, private preview, unpublished, withdrawn, error, legal, search and preference pages are outside ad eligibility. [Google Publisher Policies](https://support.google.com/adsense/answer/10502938)

## Media and code safety

Direct images must be ready, public, rights-cleared JPEG, PNG or WebP with alt text, between 120–2400 px in width and 40–1400 px in height, and at most 2,000,000 bytes. Rendering rechecks these properties. The existing Media Library checks filename and decoded MIME at upload and generates versioned derivative filenames. R2 derivatives can use its media presenter under the media and advertising host gates. A restrictive FK and Media Library usage check protect retained creatives. Sponsor destinations require HTTPS with a DNS hostname and no userinfo, custom ports or local suffixes. The server and preview never fetch the destination. AdSense imports are checked against the trusted template, stored as identifiers and previewed as escaped text. Ad admin and preference routes use a same-origin script CSP. [R2 public buckets](https://developers.cloudflare.com/r2/buckets/public-buckets/)

## Consent and cache

English and Bengali preference controls use a CSRF-protected POST. An encrypted, HttpOnly, SameSite=Lax first-party cookie holds an allow or decline value with expiry for up to 180 days. The ad preference starts unset. Consent-dependent pages use `private, no-store`, and ad-bearing pages refresh if restored from browser back-forward cache. CSS reserves space for eligible slots. Deferred local JavaScript mounts eligible templates and removes the unusable link on image failure. Regional behavior, privacy disclosure, consent retention and Cloudflare cache bypass remain approval items.

The local preference controls direct banners and is a prerequisite for displaying an isolated AdSense unit. The isolated CMP fixture independently requires a synthetic IAB TCF decision through the Google Privacy & Messaging callback queue. The test path uses a loopback ad loader and keeps Google tags, consent collection and analytics disabled. Live consent remains denied by the application's server-side gate. [Google CMP requirements](https://support.google.com/adsense/answer/13554116) · [Google callback queue](https://developers.google.com/funding-choices/fc-api-docs) · [IAB CMP API](https://github.com/InteractiveAdvertisingBureau/GDPR-Transparency-and-Consent-Framework/blob/master/TCFv2/IAB%20Tech%20Lab%20-%20CMP%20API%20v2.md)

Google documents that its AdSense European regulations message depends on the site having an up-to-date AdSense tag for the configured publisher. Its separate Privacy & Messaging tag guidance applies to publishers using ad blocking recovery messages. Live setup requires verification of the supported message and ad initialization sequence on the approved publisher account and host, including decline and withdrawal. [Google message deployment troubleshooting](https://support.google.com/adsense/answer/14660912) · [Google message behavior and revocation](https://support.google.com/adsense/answer/10961068)

## Seller record and site verification

Save the actual `ca-pub-` publisher under Controls before adding AdSense units. Public `/ads.txt` returns one canonical plain-text Google `DIRECT` record when the matching owner confirmation and separate host seller gate are present. Seller publication operates independently of the serving master switch. The separate verification gate allows the fixed `google-adsense-account` homepage meta tag. A new authorized publisher requires renewed confirmation. Verify root access and actual site approval on the authorized host. [AdSense ads.txt guide](https://support.google.com/adsense/answer/12171612) · [Site verification methods](https://support.google.com/adsense/answer/7584263)

## Reporting and production acceptance

Configuration history uses the existing audit log. Phase 14.1 exercises the read-only reporting workflow with an isolated authorization link on the fixture origin. Actual account connection, live synchronization and production activation stay disabled pending separate approval. [Phase 14.1 execution report](TESTING.md#phase-141-adsense-and-reporting-execution-report)

Keep `ADSENSE_SERVING_ENABLED`, `ADSENSE_CSP_REVIEWED`, `ADSENSE_REPORTING_ENABLED`, `ADS_DIRECT_SERVING_ENABLED`, `ADS_SELLER_PUBLICATION_ENABLED`, `ADS_SITE_VERIFICATION_ENABLED` and `ADS_ISOLATED_FIXTURES` false in ordinary environments. Isolated fixture mode also requires the `news_app_test` MySQL database and a local or testing environment. Cloudflare and cPanel acceptance, live serving, provider reporting and production Core Web Vitals are tracked in [the Phase 14 report](TESTING.md#phase-14-advertising-execution-report).
