<?php
declare(strict_types=1);
namespace Quint\Jobs;
use PDO;
final class Maintenance
{
    public static function cleanup(PDO $db): void
    {
        $q = $db->prepare('DELETE FROM login_attempts WHERE window_id < ?');
        $q->execute([intdiv(time(),900)-96]);
        $db->exec("DELETE FROM job_runs WHERE status<>'running' AND finished_at < UTC_TIMESTAMP() - INTERVAL 90 DAY");
    }
}
