<?php
declare(strict_types=1);
namespace Quint\Automation;
use PDO;

// Historical daily counts only. Publication is limited by translation capacity, not article count.
final class NewsDailyQuota
{
    public static function stats(PDO $db,bool $available=true):array
    {
        $q=$db->prepare($available?'SELECT i.record_id,d.record_id AS pending FROM rss_imports i LEFT JOIN rss_translation_drafts d ON d.record_id=i.record_id WHERE i.imported_day=?'
            :'SELECT record_id,NULL AS pending FROM rss_imports WHERE imported_day=?');
        $q->execute([gmdate('Y-m-d')]);$used=0;$deleted=0;$drafts=0;
        foreach($q->fetchAll() as $row){
            if($row['record_id']===null){$deleted++;}elseif($row['pending']!==null){$drafts++;}else{$used++;}
        }
        return ['used'=>$used,'deleted'=>$deleted,'total'=>$used+$deleted+$drafts,'pending'=>!$available?null:(int)$db->query('SELECT COUNT(*) FROM rss_translation_drafts')->fetchColumn()];
    }
}
