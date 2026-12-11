# Feature inventory

Status: implementation in session 1; acceptance remains open until CI is verified.

| Feature | Implementation status |
|---|---|
| Modular standalone PHP autoload and HTTP routing | Implemented |
| PHP 8.0–8.5, MySQL 8 / MariaDB 10.11 | CI matrix configured; verification pending |
| HTTPS-only application, security headers, escaping | Implemented |
| Token-protected installer, private configuration, database schema | Implemented |
| Administrator authentication, CSRF, session timeout, password hashing and throttling | Implemented |
| Database roles and permission checks | Implemented; management UI session 2 |
| English, French, German and Flemish (nl-BE) routes | Implemented |
| Page translations, linked alternates, localized string repository | Implemented |
| Published content only; no fabricated production seed content | Implemented |
| Shared Bootstrap shell and design palette | Implemented; reference frontend session 3 |
| CLI automatic task scheduler, lock, logging, retry and maintenance | Implemented |
| Admin CRUD, menus, appearance, forms, SMTP, SEO | Planned session 2 |
| Approved homepage, verified four-language content and migration | Planned session 3 |
| RSS 5/day, Azure Translator F0 and licensed financial data | Planned session 4 |

Technical setup/login messages are application UI, not editable corporate site content. Public content must come from the database. No client secrets or real company claims are seeded.
