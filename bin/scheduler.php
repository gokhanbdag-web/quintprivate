<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/bootstrap.php';
use Quint\Core\Database;
use Quint\Core\Storage;
use Quint\Jobs\Scheduler;
use Quint\Jobs\Maintenance;
try {
    $db = Database::connect(Storage::config());
    exit((new Scheduler($db, ['maintenance.cleanup'=>static function () use ($db): void { Maintenance::cleanup($db); }, 'inquiries.notify'=>static function () use ($db): void { \Quint\Jobs\Notifications::run($db); }]))->run() === 0 ? 0 : 1);
} catch (Throwable $e) { fwrite(STDERR, "Scheduler failed.\n"); exit(1); }
