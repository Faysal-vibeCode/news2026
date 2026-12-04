# Advertising Management

Owner requires banner and interstitial ads. Network and credentials pending approval. Integrate only authorized formats and placements, using latest owner design and without additional UI clutter.

## Placement and configuration
Proposed eligible banner locations: header, in-content, sidebar where reference/responsive layout permits, footer. Interstitial/vignette only when network policy permits; do not force an intrusive gate over article reading. Admin list controls type, placement key, enabled, provider identifier, allowed device rules and frequency where provider permits. Validate slot IDs and allowlisted configuration, not arbitrary executable scripts from editable pages. Reserve dimensions and responsive slots, avoid covering navigation, keyboard traps and accidental clicks. Disable must prevent ad request/render where controllable.

## Policy and privacy
Confirm selected provider terms, ads.txt requirements where applicable, consent rules, personalized vs contextual behavior, disclosure and relevant jurisdiction. Do not claim approval or revenue. No test clicking live ads, incentivized impressions, misleading placement or unauthorized ad code. If consent required, withhold applicable tracking/ads until valid choice; record minimal consent state. Prefer unobtrusive provider-controlled formats, frequency caps and accessible dismissal. Google guidance: https://developers.google.com/search/docs/appearance/avoid-intrusive-interstitials

## Failure and performance
Ads must not block public rendering. Load asynchronously when allowed, reserve slot space, handle no fill, blocked scripts, network failure and disabled placement. Avoid CLS and excessive scripts; measure with ads enabled/disabled. Do not cache private consent-specific HTML across users. Ensure interstitial overlays have proper z-index, focus handling, escape/close behavior where controllable, and no repeated overlays per configured limits.

## Acceptance
Admin saves valid config, rejects invalid IDs/scripts, reflects correct placement, disables requests, enforces eligible frequency, handles blocked ad provider and responsive breakpoints. Verify actual ad policy compatibility before production; use test slots only. Record network status and limitations; production approval is not guaranteed.
