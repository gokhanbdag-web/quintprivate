# Quint Private Equity

Standalone PHP corporate website. Current development: session 1/4, core only.

## Setup
Requirements: PHP 8.0–8.5 (PDO MySQL, session, JSON), MySQL 8 or MariaDB 10.11, Apache 2.4 with rewrite or equivalent routing, HTTPS, dedicated empty database. Prefer a private storage directory outside the document root; set QUINT_STORAGE_DIR for both web and CLI and give the application user access (0700). Never share database credentials or tokens.

1. Deploy the files and configure the web server as described in docs/DEPLOYMENT.md. The document root is the repository root; private directories must not be exposed.
2. As the web application user run php bin/install-token.php. Save the one-time token securely; do not log it.
3. Visit /install over HTTPS and supply the token, database settings and initial administrator credentials.
4. Sign in at /admin/login. Session 1 deliberately provides only an authenticated core landing screen; site content is unpublished until session 3.
5. Run php bin/scheduler.php each minute using cron as the application user.

CI executes syntax and HTTP/database integration tests for six PHP versions and two databases. Test results must be verified on the actual commit. No production deployment has been performed.
