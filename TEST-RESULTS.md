# Test results

## Current verified baseline — 2026-12-30

- Main HEAD: `6f2df6843d81cda5d569c5f9744ea005a04cf8fb`.
- PR #52 merged successfully.
- Main CI run [52737255010](https://github.com/gokhanbdag-web/quintprivate/actions/runs/52737255010): **12/12 jobs successful**.
- Latest PR #48 correction commit `67bc5c389a4039707b8fe67ced22b09e333f3c34` passed Push CI [52738932084](https://github.com/gokhanbdag-web/quintprivate/actions/runs/52738932084), but PR #48 remains unmergeable and is being superseded; see [repository state](docs/REPOSITORY-STATE.md).
- CI covers the PHP/database matrix and browser acceptance, and the PHP 8.4/MySQL job also checks live ECB feed connectivity. It does not verify production hosting, SMTP delivery or licensed/paid provider access.

## Historical session evidence

Session 1 implementation commit: verified 24/24 successful. Closing commit e7c19faa543a4d6c924402b045295f4f7ef23cae verified 24/24 before session 2.

Configured matrix: PHP 8.0, 8.1, 8.2, 8.3, 8.4, 8.5 × MySQL 8 and MariaDB 10.11 = 12 jobs per event (push and pull_request).

Tests: PHP syntax; setup token and CSRF; single-use installation; authentication, bad password and logout; protected storage routes; locale routing and database-backed public content; HTML escaping; roles and revocation; persistent rate limiting; scheduler due execution, duplicate suppression, mutual exclusion and failure retry.

The built-in HTTP server tests the application routing; actual Apache/Nginx access rules and HTTPS configuration must be verified on deployment. No live deployment or external API test is claimed.

## Verified matrix — implementation commit

| PHP | MySQL push | MySQL PR | MariaDB push | MariaDB PR |
|---|---|---|---|---|
| 8.0 | Pass | Pass | Pass | Pass |
| 8.1 | Pass | Pass | Pass | Pass |
| 8.2 | Pass | Pass | Pass | Pass |
| 8.3 | Pass | Pass | Pass | Pass |
| 8.4 | Pass | Pass | Pass | Pass |
| 8.5 | Pass | Pass | Pass | Pass |

Core implementation verification: 24/24 successful CI jobs on `cb24651f718f202619225e2d5734e6f38e523790` (12 push + 12 pull request). [Push run](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48784985078) · [PR run](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48784985692). Closing commit verified: [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48799817735), [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48799826540). Production web server/TLS validation remains a deployment prerequisite.

## Session 2 acceptance

Initial session 2 and enhanced acceptance results verified below. Same 24 jobs. Added admin service and HTTP tests: localized CRUD and duplicate slug rollback, menu hierarchy/cycles and dependent records, feed rights and URL validation, news translations, string synchronization, secret encryption and masking, quota and license bounds, appearance, role grants and privilege escalation, account reset session revocation, inbox status/delete and isolation, email templates/header safety, audit, all admin routes, CSRF, public page readback, image upload and private paths, editor permission checks. Actual SMTP credentials and public form delivery are not tested in CI. Production TLS/web-server validation remains pending; browser screenshot review recorded below.

First session 2 CI failure observed on PHP 8.1/MariaDB push: the test called a nonexistent Inquiries::delete method. Corrected the acceptance test to exercise the same change(..., 'delete', ...) path used by the panel. Corrected commit verified 24/24.


Session 2 implementation evidence: `78451346d8aeabfe5cd8330e4b0ac9dbe9aa04db` passed all 24 jobs (12 push and 12 PR). [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48825283036), [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48825294117). Subsequent browser and acceptance improvements require a fresh full CI verification. Live SMTP credentials, actual production HTTPS and third-party service integration remain deployment or later-session checks; no live test is claimed.

Enhanced acceptance: added browser coverage within existing PHP 8.4/MySQL push and PR jobs (matrix stays 24), accessible tabs, screenshots, generic section CRUD, malformed grant rejection, local asset URL validation and partial settings persistence. Tests passed 24/24 on the enhanced commit.


Enhanced session 2 commit `e456205ec6ad3cc8f67b89d17ffae7f1e716fe64`: verified 24/24 (12 push + 12 PR), including real Chromium desktop/mobile acceptance in both PHP 8.4/MySQL jobs. [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48830152286), [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48830164776). Both logs confirm successful admin service, HTTP/access-control, browser and Core tests. [PR screenshots](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48830164776/artifacts/16547188322): downloaded and inspected all 16 images (eight desktop and eight mobile). Findings: desktop layout legible; mobile navigation occupied excessive vertical space and narrow list tables could obscure actions. Closing candidate adds grouped navigation, mobile collapsed-by-default workspace menu and adaptive labeled table rows, with browser assertions for opening/navigation and visible unclipped actions. Fresh 24/24 CI and revised screenshot review are required before closing session 2. No production deployment or live SMTP credentials verified.


Session 2 closing evidence: `6b981a130899933c1b007f7a758fe3baee4e7458` verified 24/24, [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48831554011), [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48831565289); desktop/mobile browser acceptance and revised screenshot artifacts confirmed. Session 3 implementation is submitted; new-head CI and visual acceptance remain pending. No main merge.

## Session 3 acceptance

New tests added: idempotent seed, four-language pages and navigation, six information tiles, three chart slots, no fabricated data, privacy gating, form validation, honeypot, rate limits, queue persistence, theme persistence, source/timestamp snapshot fixture, redirects, canonical/hreflang, sitemap/robots, localized news URLs, desktop/mobile public browser screenshots and flag navigation. All 24 jobs run HTTP and database tests; PHP 8.4/MySQL push and PR additionally run Playwright. Initial results observed and recorded below. Live corporate identity, regulated activity, SMTP and market-provider verification remain unresolved; no public deployment.


Session 3 implementation commit `9b9731c103b6bbe209c1d46b42d7eb55b710ea27` verified 24/24 (12 push, 12 PR). [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48840920936) · [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48840931371). Both PHP 8.4/MySQL jobs confirmed admin/site service, HTTP and browser acceptance. [PR artifact](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48840931371/artifacts/16552717763): downloaded and visually reviewed ten public images (four localized homepages and German contact, each desktop/mobile). Layout readable; inherited CI pixel logo hid brand and synthetic news polluted preview. Closing candidate isolates preview fixtures, restores palette, shows wordmark even when image is unavailable, expands contact screenshots to all languages, exercises browser submissions, requires a published privacy notice, records consent receipt and validates canonical origins. New head requires fresh 24/24 and screenshot review. Verified corporate identity, live SMTP and licensed data remain outstanding; no live deployment or unverified claims.


Session 3 closure: `759480ce4ffe6c83c6b81b2f9cf6f15cd1e72e95` verified 24/24 ([Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48865525600), [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48865533088)); 16 public screenshots visually reviewed, recorded in [PR closure comment](https://github.com/gokhanbdag-web/quintprivate/pull/1#issuecomment-7634412328). Session 4 implementation submitted; final CI, browser review and live provider/deployment gates remain open.

## Session 4 acceptance

Added isolated provider fixture tests: SSRF destination validation and XML entity rejection, RSS/Atom parsing and deduplication, five-item daily cap, source permission withdrawal, F0/S1 tier and key verification before translation, quota reservation, four-language persistence, market symbol/time/value validation, caching and failure retention, stale hiding, SMTP retry and delivery state, idempotent scheduling and migration. Existing 24-job PHP/database matrix and browser acceptance remain in place; automation status route added. Implementation results verified below. No production provider credentials or public display license have been supplied; no live data or email delivery claimed.


## Session 4 verified implementation evidence

`51efabe263c677740467ec1aac605ae9a59f06de` passed 24/24 (12 Push + 12 PR, PHP 8.0–8.5, MySQL 8/MariaDB 10.11). [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48874730947) · [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48874738488). Both PHP 8.4/MySQL logs explicitly confirm Core/admin/site service and HTTP assertions, isolated automation acceptance, repeat migration and Playwright browser acceptance. [PR screenshots](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48874738488/artifacts/16569985867): downloaded and visually reviewed 34 images (18 admin, 16 public; desktop/mobile). Four-language home/contact layouts and automation screen are readable. The maintenance failure on the captured admin screen is an intentional earlier scheduler failure fixture, not production evidence. Public market/news empty states contain no fabricated data. CI logs contain upstream Node/action and database container warnings; no failed job.

Closing follow-up adds a migration fixture that removes the four new empty automation tables, reapplies the schema and compares pre-existing application row digests; preflight is exercised with and without the development HTTP override. Scheduler reactivation/interval changes now make the next run due immediately; a regression test covers reactivation. Fresh full CI is required on this follow-up commit. This is local/CI evidence only, not a real legacy production backup restoration or load benchmark. Cache/request reduction is covered by fixtures, but production concurrency, latency and TLS remain unverified. No approved live feed, real Azure F0 credentials, Twelve Data public-display license/account or real SMTP receipt is available. Production identity/privacy/authorization verification is also open. Do not mark project fully accepted or merge before these gates.


## PR #2 — Browser-only setup

Prepared a no-SSH setup flow with private File Manager authorization, requirement checks, atomic starter content seeding, HTTPS origin confirmation, installation lock and interruption recovery, authenticated domain change and missing-content import, and hosting Cron Jobs instructions. Existing installations retain their DB and storage. CI covers missing/invalid setup authorization, complete four-language install without a CLI token/seed command, private-path protection, installation lockout, and domain move preserving edited content. New commit CI and actual shared-hosting verification pending. See docs/SHARED-HOSTING.md.


## PR #3 — Direct browser setup

At the operator's request, removed the mandatory setup key, CLI token and manual file creation. The installer opens directly and uses normal CSRF protection, existing installation locking, empty database validation and interrupted-install recovery. Four-language content and domain transfer remain unchanged. This intentionally removes proof of hosting ownership before first installation: use prompt setup or optional temporary hosting access restrictions. Existing installed sites remain locked. Full CI verification pending.


## PR #4 — Free official ECB rates

Added direct keyless ECB daily reference-rate provider, per-refresh XML reuse and cache, date-only source attribution, authenticated opt-in migration of untouched starter market cards to EUR/USD, EUR/GBP and EUR/CHF, and manual refresh without SSH. Existing custom records are preserved; unsupported symbols remain without quotes. Optional Twelve Data still requires its credentials and display rights. No real-time stock-index data is claimed for the free mode. CI fixture acceptance added; actual provider connectivity and final CI pending.


## PR #5 — Separate European equity display from ECB currency data

Added official free TradingView display widgets for Cboe Eurozone 50, Germany 40 (gross return), France 40 and UK 100, with correct provider labels (not DAX/CAC/FTSE equivalents). The hero and immediate market strip are equity-only; the separate localized Market Overview page uses equity widgets only; lower homepage retains ECB currency cards. An independent settings.manage-only European equity markets screen lets the operator select validated index symbols and enable the display after reviewing third-party privacy requirements. The widget wrapper is opaque-origin sandboxed with a dedicated CSP; the main site/admin CSP remains unchanged. No raw exchange data scraping, API key, paid fallback or server cron is used for equity display. Existing DB/ECB settings preserved; no schema migration required. CI and actual widget display verification pending.


PR #5 correction: Initial 22/24 tests passed; both browser jobs failed because the official loader downloaded but did not create the nested frame within 35 seconds. Replaced the local loader with direct cross-origin TradingView display frames, narrowly scoped CSP and actual four-language desktop/mobile screenshot coverage. No provider scripts run on the application origin. Final CI and visual verification pending.


PR #5 visual review of 97db552: all 24 CI checks passed, both real-provider browser jobs loaded, and four-language screenshots confirm genuine Cboe quotes in the hero and market overview at both viewport sizes. However, the mobile ticker was visibly empty in all four screenshots. Kept the ticker in regular desktop-width rendering inside a keyboard-focusable horizontally scrollable strip, with explicit in-viewport screenshots. Added actual ECB refresh before the final combined visual run (CI-only database). Final CI and mobile ticker visual verification remain pending; no deployment/merge yet.


## PR #6 — Live deployment widget sizing

User screenshot shows both provider frames appearing at approximately browser default 300x150 CSS-pixel dimensions in a desktop-style layout. Stale/missing stylesheet is a plausible cause, not independently established on the actual host. Added content-hash cache busting for local site/admin assets, explicit frame width and height fallback attributes, and additional 980px desktop-mode browser acceptance with strict sizing checks. ECB configuration and DB unchanged. CI and deployed visual verification pending.
