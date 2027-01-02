<?php
declare(strict_types=1);
namespace Quint\Automation;
use PDO;
use Quint\Admin\Settings;
final class Setup
{
    public static function sync(PDO $db):void
    {
        GleifIssuerDirectoryJob::ensureSchema($db);
        $s=new Settings($db);$news=$s->get('news-settings');$market=$s->get('market-settings');
        $q=$db->prepare('INSERT INTO scheduled_jobs(job_key,interval_seconds,enabled,next_run) VALUES (?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE next_run=CASE WHEN VALUES(enabled)=1 AND (enabled=0 OR interval_seconds<>VALUES(interval_seconds)) THEN UTC_TIMESTAMP() ELSE next_run END,interval_seconds=VALUES(interval_seconds),enabled=VALUES(enabled)');
        $q->execute(['rss.import',(int)$news['interval']*60,(int)$news['enabled']]);
        $q->execute(['markets.refresh',(int)$market['refresh_minutes']*60,(int)$market['enabled']]);
        $q->execute(['inquiries.notify',60,1]);
        $mappings=(int)$db->query("SELECT COUNT(*) FROM admin_records WHERE section='sec-issuers' AND enabled=1")->fetchColumn();
        $q->execute(['sec.fundamentals',86400,$mappings>0?1:0]);
        GleifIssuerDirectoryJob::ensureSchedule($db);
    }
}
