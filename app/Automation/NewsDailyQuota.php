<?php
declare(strict_types=1);
namespace Quint\Automation;
use PDO;
use Quint\Admin\Audit;
use Quint\Admin\Settings;

final class NewsDailyQuota
{
    private const KEY='automation.rss_quota_reset';
    private static function resetState(PDO $db):array
    {
        $q=$db->prepare('SELECT setting_value FROM settings WHERE setting_key=?');$q->execute([self::KEY]);
        $state=json_decode((string)$q->fetchColumn(),true);
        return is_array($state)&&($state['day']??'')===gmdate('Y-m-d')?$state:[];
    }
    public static function stats(PDO $db):array
    {
        $state=self::resetState($db);$waived=array_fill_keys($state['fingerprints']??[],true);
        $q=$db->prepare('SELECT fingerprint,record_id FROM rss_imports WHERE imported_day=?');$q->execute([gmdate('Y-m-d')]);
        $used=0;$deleted=0;$reset=0;$total=0;
        foreach($q->fetchAll() as $row){
            $total++;
            if($row['record_id']===null){$deleted++;continue;}
            if(isset($waived[$row['fingerprint']])){$reset++;continue;}
            $used++;
        }
        $limit=min(5,(int)(new Settings($db))->get('news-settings')['daily_limit']);
        return ['used'=>$used,'deleted'=>$deleted,'reset'=>$reset,'total'=>$total,'limit'=>$limit,'remaining'=>max(0,$limit-$used),'reset_done'=>!empty($state)];
    }
    // One explicit administrative reset per UTC day; old rows and translation usage remain untouched.
    public static function reset(PDO $db):void
    {
        $db->beginTransaction();
        try{
            $db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            if(self::resetState($db)){throw new \InvalidArgumentException('News quota has already been reset today (UTC).');}
            $q=$db->prepare('SELECT fingerprint FROM rss_imports WHERE imported_day=? AND record_id IS NOT NULL');$q->execute([gmdate('Y-m-d')]);$keys=$q->fetchAll(PDO::FETCH_COLUMN);
            if(!$keys){throw new \InvalidArgumentException('No used news quota to reset.');}
            $q=$db->prepare('INSERT INTO settings(setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
            $q->execute([self::KEY,json_encode(['day'=>gmdate('Y-m-d'),'fingerprints'=>$keys],JSON_THROW_ON_ERROR)]);
            Audit::log($db,'reset','automation','rss.quota');$db->commit();
        }catch(\Throwable $e){if($db->inTransaction()){$db->rollBack();}throw $e;}
    }
}
