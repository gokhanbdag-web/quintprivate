# Deployment requirements (session 1)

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

Use a dedicated empty database. The setup token is generated locally by the CLI and stored hashed. If it is lost before setup, remove only install.token as the authorized server operator and generate another. If database initialization succeeds but private config creation fails, do not reinstall over the existing database; inspect permissions and recover the original configuration securely or restore a clean database backup. Keep private storage backups encrypted and access controlled.

Cron example (adapt paths and PHP binary):
    * * * * * /usr/bin/php /path/to/quintprivate/bin/scheduler.php
Use the same storage configuration as the web application. The scheduler locks tasks in the database, tracks results and retries failures after five minutes. Handlers must be idempotent; external side effects will require deduplication in session 4.

Bootstrap CSS is version-pinned with SRI via jsDelivr. A self-hosted copy may be selected in session 3. No market data or RSS providers are wired in session 1.
