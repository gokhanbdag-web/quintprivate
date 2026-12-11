# Feature inventory

Status: session 1 closed (both commits 24/24); session 2 implementation passed 24/24; enhanced acceptance commit verification pending.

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
| Responsive Bootstrap admin dashboard and paginated records | Implemented; original CI passed, enhanced acceptance pending |
| Four-language page, SEO and localized records editor | Implemented; original CI passed, enhanced acceptance pending |
| Homepage blocks, menus with hierarchy, header/footer, legal/company text, form labels and UI strings | Implemented; original CI passed, enhanced acceptance pending |
| Brand identity, logo/favicon upload and palette/font settings | Implemented; original CI passed, enhanced acceptance pending |
| News categories/articles, RSS sources and rights confirmation | Implemented; original CI passed, enhanced acceptance pending |
| Azure F0 controls, encrypted secrets, quota bound and daily news limit | Implemented settings; live translation session 4 |
| Market instruments, provider configuration and license gate | Implemented settings; live market integration session 4 |
| Callback/contact inbox, status, deletion, configurable retention | Implemented admin; public forms session 3 |
| SMTP settings, TLS-only test sender and localized email templates | Implemented; live credentialed SMTP test requires operator configuration |
| Accounts, configurable role permissions, session revocation, audit | Implemented; original CI passed, enhanced acceptance pending |
| Global and page SEO settings | Implemented; public output session 3 |
| Approved homepage, verified four-language content and migration | Planned session 3 |
| RSS 5/day, Azure Translator F0 and licensed financial data | Planned session 4 |

Technical setup/login messages are application UI, not editable corporate site content. Public content must come from the database. No client secrets or real company claims are seeded.


Core implementation verification: 24/24 successful CI jobs on `cb24651f718f202619225e2d5734e6f38e523790` (12 push + 12 pull request). [Push run](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48784985078) · [PR run](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48784985692). The documentation-only closing commit e7c19faa543a4d6c924402b045295f4f7ef23cae also passed 24/24 before session 2 began. Production web server/TLS validation remains a deployment prerequisite.


Session 2 implementation evidence: `78451346d8aeabfe5cd8330e4b0ac9dbe9aa04db` passed all 24 jobs (12 push and 12 PR). [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48825283036), [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48825294117). Subsequent browser and acceptance improvements require a fresh full CI verification. Live SMTP credentials, actual production HTTPS and third-party service integration remain deployment or later-session checks; no live test is claimed.

Browser acceptance added: Chromium at 1440×960 and 390×844, route coverage, overflow checks, functional language tabs, localized save/readback and screenshot artifacts. Visual human review remains pending until screenshots can be accessed.
