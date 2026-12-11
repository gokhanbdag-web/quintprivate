# Feature inventory

Status: session 1 closed (both commits 24/24); session 2 implementation passed 24/24; enhanced acceptance passed 24/24; final mobile usability verification pending.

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
| Responsive Bootstrap admin dashboard and paginated records | Implemented; enhanced acceptance CI passed; closing CI pending |
| Four-language page, SEO and localized records editor | Implemented; enhanced acceptance CI passed; closing CI pending |
| Homepage blocks, menus with hierarchy, header/footer, legal/company text, form labels and UI strings | Implemented; enhanced acceptance CI passed; closing CI pending |
| Brand identity, logo/favicon upload and palette/font settings | Implemented; enhanced acceptance CI passed; closing CI pending |
| News categories/articles, RSS sources and rights confirmation | Implemented; enhanced acceptance CI passed; closing CI pending |
| Azure F0 controls, encrypted secrets, quota bound and daily news limit | Implemented settings; live translation session 4 |
| Market instruments, provider configuration and license gate | Implemented settings; live market integration session 4 |
| Callback/contact inbox, status, deletion, configurable retention | Implemented admin; public forms session 3 |
| SMTP settings, TLS-only test sender and localized email templates | Implemented; live credentialed SMTP test requires operator configuration |
| Accounts, configurable role permissions, session revocation, audit | Implemented; enhanced acceptance CI passed; closing CI pending |
| Global and page SEO settings | Implemented; public output session 3 |
| Approved homepage, verified four-language content and migration | Planned session 3 |
| RSS 5/day, Azure Translator F0 and licensed financial data | Planned session 4 |

Technical setup/login messages are application UI, not editable corporate site content. Public content must come from the database. No client secrets or real company claims are seeded.


Core implementation verification: 24/24 successful CI jobs on `cb24651f718f202619225e2d5734e6f38e523790` (12 push + 12 pull request). [Push run](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48784985078) · [PR run](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48784985692). The documentation-only closing commit e7c19faa543a4d6c924402b045295f4f7ef23cae also passed 24/24 before session 2 began. Production web server/TLS validation remains a deployment prerequisite.


Session 2 implementation evidence: `78451346d8aeabfe5cd8330e4b0ac9dbe9aa04db` passed all 24 jobs (12 push and 12 PR). [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48825283036), [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48825294117). Subsequent browser and acceptance improvements require a fresh full CI verification. Live SMTP credentials, actual production HTTPS and third-party service integration remain deployment or later-session checks; no live test is claimed.

Browser acceptance added: Chromium at 1440×960 and 390×844, route coverage, overflow checks, functional language tabs, localized save/readback and screenshot artifacts. All 16 PR screenshots inspected; mobile navigation and table usability improved in closing candidate.


Enhanced session 2 commit `e456205ec6ad3cc8f67b89d17ffae7f1e716fe64`: verified 24/24 (12 push + 12 PR), including real Chromium desktop/mobile acceptance in both PHP 8.4/MySQL jobs. [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48830152286), [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48830164776). Both logs confirm successful admin service, HTTP/access-control, browser and Core tests. [PR screenshots](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48830164776/artifacts/16547188322): downloaded and inspected all 16 images (eight desktop and eight mobile). Findings: desktop layout legible; mobile navigation occupied excessive vertical space and narrow list tables could obscure actions. Closing candidate adds grouped navigation, mobile collapsed-by-default workspace menu and adaptive labeled table rows, with browser assertions for opening/navigation and visible unclipped actions. Fresh 24/24 CI and revised screenshot review are required before closing session 2. No production deployment or live SMTP credentials verified.
