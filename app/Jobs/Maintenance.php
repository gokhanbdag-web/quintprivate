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
        $retention=(int)(new \Quint\Admin\Settings($db))->get('forms')['retention_days'];
        $q=$db->prepare('DELETE FROM inquiries WHERE created_at < ?');
        $q->execute([gmdate('Y-m-d H:i:s',time()-max(1,min(3650,$retention))*86400)]);
        \Quint\PublicSite\CookieConsent::ensureSchema($db);
        $db->exec('DELETE FROM cookie_consent_receipts WHERE expires_at<=UTC_TIMESTAMP()');
        $db->exec('DELETE FROM automation_cache WHERE expires_at<=UTC_TIMESTAMP()');
        $db->exec('DELETE FROM automation_events WHERE created_at < UTC_TIMESTAMP() - INTERVAL 90 DAY');
        $db->exec("DELETE FROM job_runs WHERE status<>'running' AND finished_at < UTC_TIMESTAMP() - INTERVAL 90 DAY");
    }
}
