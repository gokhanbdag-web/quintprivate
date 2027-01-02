<?php
declare(strict_types=1);
namespace Quint\Automation;

use PDO;
use Quint\Jobs\Scheduler;

final class GleifIssuerDirectoryRunner
{
    public static function afterPage(PDO $db, ?string $prioritySymbol = null): void
    {
        try {
            GleifIssuerDirectoryJob::ensureSchema($db);
            GleifIssuerDirectoryJob::ensureSchedule($db);
            if (!GleifIssuerDirectoryJob::isDue($db)) {
                return;
            }
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            } elseif (function_exists('litespeed_finish_request')) {
                litespeed_finish_request();
            } else {
                if (ob_get_level() > 0) {
                    $buffer = ob_get_status();
                    if (is_array($buffer) && (($buffer['flags'] ?? 0) & PHP_OUTPUT_HANDLER_FLUSHABLE)) {
                        ob_flush();
                    }
                }
                flush();
            }
            $http = new HttpClient(microtime(true) + 3.0);
            $scheduler = new Scheduler($db, [
                'gleif.issuers' => static fn(): string => GleifIssuerDirectoryJob::run($db, $http, 1, $prioritySymbol),
            ]);
            $scheduler->runOne('gleif.issuers');
        } catch (\Throwable $error) {
            error_log('Quint GLEIF issuer enrichment failed: ' . get_class($error));
        }
    }
}
