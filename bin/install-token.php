<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/bootstrap.php';
use Quint\Core\Storage;
try {
    if (Storage::installed()) { throw new RuntimeException('Already installed'); }
    $token = bin2hex(random_bytes(32));
    Storage::writeExclusive('install.token', hash('sha256', $token));
    echo $token . PHP_EOL;
} catch (Throwable $e) { fwrite(STDERR, "Could not create installation token.\n"); exit(1); }
