# Four-session delivery plan

One development PR; no merge into main until final acceptance and explicit authorization.

1. Core: modular PHP 8.0–8.5, MySQL/MariaDB, secure installer, administrator authentication and role permissions, four-language routing and database content contracts, shared Bootstrap palette, CLI jobs, documentation and CI. Acceptance: green CI and security/integration verification.
2. Administration: functional dashboard and CRUD for pages, localized blocks, menus/header/footer, identity/appearance, forms and requests, mail, news categories/RSS, translator and markets, SEO, users, audit logs. No editable content hardcoded.
3. Frontend and content: approved navy/gold/white reference with chart hero, market strip, services, market overview, news, footer; responsive design, flag selector, English root and /fr/, /de/, /nl/ (Flemish); localized content, forms, SEO, sitemap, redirects. Import verified corporate content; do not publish unverified company, regulatory or performance claims.
4. Automation and final QA: permitted RSS titles/summaries and source links, five unique stories/day, Azure Translator F0 three additional languages, quotas and retries, licensed actual market data with timestamps/cache, security and acceptance matrix, deployment docs. No paid fallback, investor accounts or payment systems.

Current status: sessions 1–3 technical acceptance closed (24/24). Session 4 automation implementation submitted; final 24/24 CI, browser visual review, actual external service configuration and production acceptance pending. No merge.


Core implementation verification: 24/24 successful CI jobs on `cb24651f718f202619225e2d5734e6f38e523790` (12 push + 12 pull request). [Push run](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48784985078) · [PR run](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48784985692). The closing commit e7c19faa543a4d6c924402b045295f4f7ef23cae passed 24/24 before session 2. Production web server/TLS validation remains a deployment prerequisite.


Session 2 implementation evidence: `78451346d8aeabfe5cd8330e4b0ac9dbe9aa04db` passed all 24 jobs (12 push and 12 PR). [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48825283036), [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48825294117). Subsequent browser and acceptance improvements require a fresh full CI verification. Live SMTP credentials, actual production HTTPS and third-party service integration remain deployment or later-session checks; no live test is claimed.


Enhanced session 2 commit `e456205ec6ad3cc8f67b89d17ffae7f1e716fe64`: verified 24/24 (12 push + 12 PR), including real Chromium desktop/mobile acceptance in both PHP 8.4/MySQL jobs. [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48830152286), [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48830164776). Both logs confirm successful admin service, HTTP/access-control, browser and Core tests. [PR screenshots](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48830164776/artifacts/16547188322): downloaded and inspected all 16 images (eight desktop and eight mobile). Findings: desktop layout legible; mobile navigation occupied excessive vertical space and narrow list tables could obscure actions. Closing candidate adds grouped navigation, mobile collapsed-by-default workspace menu and adaptive labeled table rows, with browser assertions for opening/navigation and visible unclipped actions. Fresh 24/24 CI and revised screenshot review are required before closing session 2. No production deployment or live SMTP credentials verified.


Session 2 closing evidence: `6b981a130899933c1b007f7a758fe3baee4e7458` verified 24/24, [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48831554011), [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48831565289); desktop/mobile browser acceptance and revised screenshot artifacts confirmed. Session 3 implementation is submitted; new-head CI and visual acceptance remain pending. No main merge.

Session 3 source review: old site self-description is not independent verification of corporate identity/authorization. Neutral educational content, no fabricated market values, forms and indexing disabled until operator approval. See docs/SITE.md.


Session 3 implementation commit `9b9731c103b6bbe209c1d46b42d7eb55b710ea27` verified 24/24 (12 push, 12 PR). [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48840920936) · [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48840931371). Both PHP 8.4/MySQL jobs confirmed admin/site service, HTTP and browser acceptance. [PR artifact](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48840931371/artifacts/16552717763): downloaded and visually reviewed ten public images (four localized homepages and German contact, each desktop/mobile). Layout readable; inherited CI pixel logo hid brand and synthetic news polluted preview. Closing candidate isolates preview fixtures, restores palette, shows wordmark even when image is unavailable, expands contact screenshots to all languages, exercises browser submissions, requires a published privacy notice, records consent receipt and validates canonical origins. New head requires fresh 24/24 and screenshot review. Verified corporate identity, live SMTP and licensed data remain outstanding; no live deployment or unverified claims.


Session 3 closure: `759480ce4ffe6c83c6b81b2f9cf6f15cd1e72e95` verified 24/24 ([Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48865525600), [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48865533088)); 16 public screenshots visually reviewed, recorded in [PR closure comment](https://github.com/gokhanbdag-web/quintprivate/pull/1#issuecomment-7634412328). Session 4 implementation submitted; final CI, browser review and live provider/deployment gates remain open.

Session 4: see docs/AUTOMATION.md and docs/DEPLOYMENT.md. Licensed data access, approved feeds, live Azure F0, real SMTP and production identity/privacy/TLS verification are explicit release prerequisites; no fabricated data, claims or final completion before those gates.
