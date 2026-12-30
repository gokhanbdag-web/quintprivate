# Feature inventory

**Current verified baseline (2026-12-30):** main `6f2df6843d81cda5d569c5f9744ea005a04cf8fb`; PR #52 merged; Main CI run [52737255010](https://github.com/gokhanbdag-web/quintprivate/actions/runs/52737255010) passed 12/12 jobs. The current branch/PR disposition and remaining approval gates are tracked in [docs/REPOSITORY-STATE.md](docs/REPOSITORY-STATE.md). The historical session notes below are retained as history, not as current open-work claims.

| Feature | Implementation status |
|---|---|
| Modular standalone PHP autoload and HTTP routing | Implemented |
| PHP 8.0–8.5, MySQL 8 / MariaDB 10.11 | 24/24 CI passed on implementation commit |
| HTTPS-only application, security headers, escaping | Implemented |
| Token-protected installer, private configuration, database schema | Implemented |
| Administrator authentication, CSRF, session timeout, password hashing and throttling | Implemented |
| Database roles and permission checks | Implemented; configurable roles, users and revocation |
| English, French, German and Flemish (nl-BE) routes | Implemented |
| Page translations, linked alternates, localized string repository | Implemented |
| Published content only; no fabricated production seed content | Implemented |
| Shared Bootstrap shell and design palette | Implemented; reference frontend session 3 |
| CLI automatic task scheduler, lock, logging, retry and maintenance | Implemented |
| Responsive Bootstrap admin dashboard and paginated records | Implemented; session 2 closing CI passed |
| Four-language page, SEO and localized records editor | Implemented; session 2 closing CI passed |
| Homepage blocks, menus with hierarchy, header/footer, legal/company text, form labels and UI strings | Implemented; session 2 closing CI passed |
| Brand identity, logo/favicon upload and palette/font settings | Implemented; session 2 closing CI passed |
| News categories/articles, RSS sources and rights confirmation | Implemented; session 2 closing CI passed |
| Azure F0 controls, encrypted secrets, quota bound and daily news limit | Implemented settings; live translation session 4 |
| Market instruments and source controls | ECB daily FX reference rates; European equity indices use isolated TradingView display widgets; no free real-time individual-equity quote feed is claimed |
| Callback/contact inbox, status, deletion, configurable retention | Implemented admin; public forms session 3 |
| SMTP settings, TLS-only test sender and localized email templates | Implemented; live credentialed SMTP test requires operator configuration |
| Accounts, configurable role permissions, session revocation, audit | Implemented; session 2 closing CI passed |
| Global and page SEO settings | Implemented; public output session 3 |
| Responsive navy/gold/white public layout and DB-driven theme | Implemented; session 3 closing CI passed |
| Localized navigation, flag selector, six information topics, chart slots, news and footer | Implemented; session 3 closing CI passed |
| Six four-language pages and 59 seed records; neutral informational content only | Implemented; identity/regulated claims require independent verification |
| Source/timestamp market snapshot and chart rendering | Implemented; actual provider data session 4 |
| Contact/callback forms, privacy gate, CSRF, spam/rate limits, notification queue | Implemented; disabled by default, live SMTP pending |
| Canonical, hreflang, x-default, sitemap, robots, Open Graph and old page slug redirects | Implemented; session 3 closing CI passed |
| RSS/Atom, persistent deduplication, max five/day, source rights gate and opt-in publication | Implemented; fixture CI passed, live approved feeds pending |
| Azure F0 verification, key matching, atomic conservative quota and four-language translation | Implemented; fixture CI passed, real F0 account pending |
| ECB daily FX snapshots, cache, source timestamps and expiry | Implemented; date-only reference rates, not real-time equity prices |
| Scheduler integration, bounded retries, automation events and status dashboard | Implemented; internal scheduler and manual admin news import are available; fixture CI passed |
| SEC EDGAR issuer fundamentals (US-GAAP and IFRS), exchange-aware ticker identity and provenance | Implemented and merged; fundamentals only, not quotes or order-book data |
| European equity security master with ISIN checksum and exchange MIC validation | Implemented and merged; licensing/coverage boundaries documented |
| Investor research terminal, screener, issuer events, evidence discovery and virtual portfolio | Implemented and merged; sourced evidence and browser acceptance in CI |
| MyMemory multilingual RSS translation | Implemented; live external quota/connectivity remains provider-dependent |
| SMTP queue, TLS/public destination guard and retry events | Implemented; actual SMTP receipt pending |
| Additive upgrade, preflight and deployment checklist | Implemented; production server pending |

Technical setup/login messages are application UI, not editable corporate site content. Public content must come from the database. No client secrets or real company claims are seeded.


Core implementation verification: 24/24 successful CI jobs on `cb24651f718f202619225e2d5734e6f38e523790` (12 push + 12 pull request). [Push run](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48784985078) · [PR run](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48784985692). The documentation-only closing commit e7c19faa543a4d6c924402b045295f4f7ef23cae also passed 24/24 before session 2 began. Production web server/TLS validation remains a deployment prerequisite.


Session 2 implementation evidence: `78451346d8aeabfe5cd8330e4b0ac9dbe9aa04db` passed all 24 jobs (12 push and 12 PR). [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48825283036), [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48825294117). Subsequent browser and acceptance improvements require a fresh full CI verification. Live SMTP credentials, actual production HTTPS and third-party service integration remain deployment or later-session checks; no live test is claimed.

Browser acceptance added: Chromium at 1440×960 and 390×844, route coverage, overflow checks, functional language tabs, localized save/readback and screenshot artifacts. All 16 PR screenshots inspected; mobile navigation and table usability improved in closing candidate.


Enhanced session 2 commit `e456205ec6ad3cc8f67b89d17ffae7f1e716fe64`: verified 24/24 (12 push + 12 PR), including real Chromium desktop/mobile acceptance in both PHP 8.4/MySQL jobs. [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48830152286), [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48830164776). Both logs confirm successful admin service, HTTP/access-control, browser and Core tests. [PR screenshots](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48830164776/artifacts/16547188322): downloaded and inspected all 16 images (eight desktop and eight mobile). Findings: desktop layout legible; mobile navigation occupied excessive vertical space and narrow list tables could obscure actions. Closing candidate adds grouped navigation, mobile collapsed-by-default workspace menu and adaptive labeled table rows, with browser assertions for opening/navigation and visible unclipped actions. Fresh 24/24 CI and revised screenshot review are required before closing session 2. No production deployment or live SMTP credentials verified.


Session 2 closing evidence: `6b981a130899933c1b007f7a758fe3baee4e7458` verified 24/24, [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48831554011), [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48831565289); desktop/mobile browser acceptance and revised screenshot artifacts confirmed. Session 3 implementation is submitted; new-head CI and visual acceptance remain pending. No main merge.

See docs/SITE.md for source review, seed installation and remaining operator requirements.


Session 3 implementation commit `9b9731c103b6bbe209c1d46b42d7eb55b710ea27` verified 24/24 (12 push, 12 PR). [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48840920936) · [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48840931371). Both PHP 8.4/MySQL jobs confirmed admin/site service, HTTP and browser acceptance. [PR artifact](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48840931371/artifacts/16552717763): downloaded and visually reviewed ten public images (four localized homepages and German contact, each desktop/mobile). Layout readable; inherited CI pixel logo hid brand and synthetic news polluted preview. Closing candidate isolates preview fixtures, restores palette, shows wordmark even when image is unavailable, expands contact screenshots to all languages, exercises browser submissions, requires a published privacy notice, records consent receipt and validates canonical origins. New head requires fresh 24/24 and screenshot review. Verified corporate identity, live SMTP and licensed data remain outstanding; no live deployment or unverified claims.


Session 3 closure: `759480ce4ffe6c83c6b81b2f9cf6f15cd1e72e95` verified 24/24 ([Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48865525600), [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48865533088)); 16 public screenshots visually reviewed, recorded in [PR closure comment](https://github.com/gokhanbdag-web/quintprivate/pull/1#issuecomment-7634412328). Session 4 implementation submitted; final CI, browser review and live provider/deployment gates remain open.

See docs/AUTOMATION.md for operator configuration, source documentation and remaining external verification. No credentials, data license or external live service success claimed.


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
