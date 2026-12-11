<?php
declare(strict_types=1);
ini_set('display_errors','0');
require __DIR__ . '/bootstrap.php';
try {
    (new \Quint\Http\Application())->run();
} catch (Throwable $e) {
    error_log('Quint application error: ' . get_class($e));
    \Quint\Core\Http::fail(500);
}
