# Quint Private Equity

Standalone PHP corporate website, four languages. Browser-only installation for shared hosting.

## Fresh installation
1. Upload the repository files including hidden .htaccess files. Enable HTTPS and configure private storage protection as in docs/DEPLOYMENT.md.
2. Create a dedicated empty MySQL 8 / MariaDB 10.11 database and database user in the hosting control panel.
3. Visit your domain. The installation screen checks requirements and explains the one-time setup authorization. Using File Manager, create storage/install-key.php (or the configured private storage directory) with a PHP exit guard on its first line and a unique random 32–128-character letters/numbers/underscore/hyphen setup key on the next line. See docs/SHARED-HOSTING.md. Never share this key.
4. Reload /install, enter the key, confirmed HTTPS site address, database credentials and administrator details. The installer creates the schema and all four language versions; no SSH or seed command is required.
5. Sign in at /admin/login. Use Site setup & migration to change the domain or import missing starter content on older installations.
6. Configure optional cron in the hosting control panel. External services, public forms and indexing remain off by default.

PHP 8.0–8.5 with PDO MySQL, session, OpenSSL, fileinfo, cURL, SimpleXML and mbstring. See docs/SHARED-HOSTING.md, docs/DEPLOYMENT.md and docs/AUTOMATION.md. CI and production acceptance are separate.
