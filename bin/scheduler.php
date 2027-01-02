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
    \Quint\Automation\Setup::sync($db);
    exit((new Scheduler($db, ['maintenance.cleanup'=>static function () use ($db): void { Maintenance::cleanup($db); }, 'inquiries.notify'=>static function () use ($db): void { \Quint\Jobs\Notifications::run($db); }, 'rss.import'=>static function () use ($db):void { \Quint\Automation\NewsJob::run($db); }, 'markets.refresh'=>static function () use ($db):void { \Quint\Automation\MarketJob::run($db); }, 'sec.fundamentals'=>static function () use ($db):void { \Quint\Automation\SecEdgarFundamentalsJob::run($db); }, 'gleif.issuers'=>static function () use ($db):string { return \Quint\Automation\GleifIssuerDirectoryJob::run($db); }, 'equities.refresh'=>static function () use ($db):string { return \Quint\Automation\EquityDataJob::run($db); }]))->run() === 0 ? 0 : 1);
} catch (Throwable $e) { fwrite(STDERR, "Scheduler failed.\n"); exit(1); }
