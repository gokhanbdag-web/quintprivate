# Administration — session 2

Open /admin after installation. The administrator has full permissions; editors default to content only. Create additional roles with content, settings, inbox and audit permissions as needed. Only built-in administrators may manage users and roles. The active administrator cannot delete or demote their own account. Account password, email or role changes invalidate prior sessions.

Existing development databases from session 1 must run php bin/migrate-admin.php once before use (back up the DB first). Fresh installation creates all tables. Use HTTPS and private storage as in DEPLOYMENT.md. PHP needs PDO MySQL, OpenSSL and fileinfo. Back up settings.key together with database and config; without it encrypted API/SMTP secrets cannot be recovered. Secrets are write-only in the UI; blank retains, clear removes. Do not copy real keys to GitHub.

Records are typed by section; record keys are stable and cannot be renamed. Localized fields are linked by record ID. Published content requires all four localized titles; pages and news also use localized slugs. Body fields are plain text (escaped on public output). Menus support parent keys and arbitrary depth without cycles; remove dependencies before deleting. Enabled RSS feeds require confirmed reuse rights. No feed URLs, financial claims or market prices are fabricated. Public content is prepared in session 3 and live RSS/market providers run in session 4. Settings do not themselves invoke these providers. Azure quota is bounded at 2 million monthly characters; default five news items per day.

Logo/favicon can be uploaded as PNG, JPEG, WebP (2 MB, 3000 px); stored privately and served only through fixed media routes. Public pages may use the saved branding paths. Form settings and inboxes are ready; form submission and notification wiring are session 3. Inbox entries are removed by the scheduled maintenance job after configured retention.

SMTP test sends a real message only when requested, using saved settings, TLS certificate validation and a rate limit. External connection and credentials need operator verification. Mail templates use plain text with named placeholders such as {{name}}. Never put sensitive customer information in notification templates unless necessary and authorized. The audit records identifiers and actions, not credentials or submitted personal text.

CI uses a real database, HTTP server and curl, not a visual browser. The responsive CSS is implemented; desktop/mobile visual acceptance and live deployment checks remain open. No main merge.
