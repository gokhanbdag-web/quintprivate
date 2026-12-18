<?php
declare(strict_types=1);
// Local integration server: only explicit static assets may bypass the front controller.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (is_string($path) && preg_match('#^/assets/[a-zA-Z0-9_/-]+\.(?:css|js|png|webp|svg|woff2)$#D', $path) && is_file(dirname(__DIR__) . $path)) { return false; }
if (is_string($path) && preg_match('#^/(?:app|config|database|storage|tests|bin|vendor|docs|\.|bootstrap\.php)(?:/|$|[^a-zA-Z])#i', $path)) { http_response_code(403); return true; }
require dirname(__DIR__) . '/index.php';
