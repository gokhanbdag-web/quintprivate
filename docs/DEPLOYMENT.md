# Deployment requirements

HTTPS is required; QUINT_ALLOW_HTTP=1 is exclusively for isolated development/CI. Do not trust arbitrary proxy headers. Configure TLS at the web server and pass HTTPS=on to PHP for trusted TLS requests.

Apache: enable mod_rewrite, AllowOverride FileInfo Options AuthConfig and ensure the included .htaccess is honored. Disable directory listing. Prefer QUINT_STORAGE_DIR outside the web root, owned by the application user with mode 0700. Never deploy if direct access to storage, app, database, bin, tests, .git or configuration files is possible. Test these paths using HTTP after deployment.

Nginx: explicitly deny private paths, serve only known assets, and route all other paths to index.php; do not enable arbitrary PHP file execution. Example locations (adapt PHP-FPM socket):
    location ~* ^/(app|config|database|storage|tests|bin|vendor|docs|\.git|\.github)(/|$) { deny all; }
    location ~ /\. { deny all; }
    location ~* ^/assets/.*\.(css|js|png|svg|woff2)$ { try_files $uri =404; }
    location / { rewrite ^ /index.php last; }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_param HTTPS $https;
        fastcgi_pass unix:/run/php/php-fpm.sock;
    }
Block direct access to bootstrap.php and Markdown files (the catchall must route them to the front controller, never serve the source).

Use a dedicated empty database. The browser installer requires no setup key. Anyone reaching an uninstalled site can attempt setup; install promptly and optionally restrict access at the hosting panel. See SHARED-HOSTING.md. If database initialization succeeds but private config creation fails, do not reinstall over the existing database; inspect permissions and recover the original configuration securely or restore a clean database backup. Keep private storage backups encrypted and access controlled.

Cron example (adapt paths and PHP binary):
    * * * * * /usr/bin/php /path/to/quintprivate/bin/scheduler.php
The command can be configured in the hosting control panel without SSH. Use the same storage configuration as the web application. The scheduler locks tasks in the database, tracks results and retries failures after five minutes. RSS uses durable deduplication; market refresh uses per-symbol cache and monotonic snapshots. SMTP has bounded retries and at-least-once semantics.

Bootstrap CSS is version-pinned with SRI via jsDelivr. Production needs CDN access for the pinned stylesheet (local custom CSS remains available).

## Final installation checklist

1. PHP 8.0–8.5 with pdo_mysql, openssl, fileinfo, curl, simplexml and mbstring; MySQL 8 or MariaDB 10.11. Configure trusted HTTPS and private storage outside document root.
2. Fresh installation: use the direct browser flow in SHARED-HOSTING.md; all four language versions are installed automatically. Upgrade: back up DB and storage (including settings.key), stop cron, run php bin/migrate-admin.php then php bin/seed-site.php to insert missing content without overwriting edited records. Restore the prior DB and application release together if rollback is necessary.
3. Run php bin/preflight.php; independently test HTTPS, private paths, static assets, login, four language routes, forms only after operator approval, and backups. Protect the application and cron environment secrets. Keep PHP/database security updates current.
4. Configure approved RSS feeds, MyMemory (free, optional contact email) or a dedicated Azure F0 resource and scoped verification principal, licensed Twelve Data account and actual symbols, SMTP. See AUTOMATION.md. For news without cron, enable visitor-triggered imports or run manually from Automation status. Start optional CLI cron only with correct storage/env. Observe Automation status, verify real provider output/rights and test mail receipt. No credentials are committed.
5. Keep forms and search indexing off until verified identity, privacy notices, authorization and production review. Verify deployment on the actual server; CI does not validate production configuration or external service rights.
