<?php
declare(strict_types=1);
namespace Quint\Automation;
use PDO;
final class Quota
{
    public static function reserve(PDO $db,int $chars,int $limit):void
    {
        $limit=min(2000000,$limit);
        if($chars<1||$chars>$limit){throw new \RuntimeException('quota_exhausted');}
        $month=gmdate('Y-m');$db->beginTransaction();
        try{
            $q=$db->prepare('INSERT IGNORE INTO translation_usage(month_key,reserved_chars) VALUES (?,0)');$q->execute([$month]);
            $q=$db->prepare('UPDATE translation_usage SET reserved_chars=reserved_chars+? WHERE month_key=? AND reserved_chars<=?');
            $q->execute([$chars,$month,$limit-$chars]);
            if($q->rowCount()!==1){throw new \RuntimeException('quota_exhausted');}
            $db->commit();
        }catch(\Throwable $e){$db->rollBack();throw $e;}
    }
}
