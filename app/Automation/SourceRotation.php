<?php
declare(strict_types=1);
namespace Quint\Automation;
use PDO;

final class SourceRotation
{
    private const KEY='automation.rss_cursor';
    public static function order(array $rows,int $cursor):array
    {
        usort($rows,static fn(array $a,array $b):int=>[(int)$a['today'],(int)($a['priority']??1),(int)$a['id']<=$cursor?1:0,(int)$a['id']]<=>[(int)$b['today'],(int)($b['priority']??1),(int)$b['id']<=$cursor?1:0,(int)$b['id']]);
        return $rows;
    }
    public static function sources(PDO $db):array
    {
        $q=$db->prepare('SELECT setting_value FROM settings WHERE setting_key=?');$q->execute([self::KEY]);$cursor=(int)json_decode((string)$q->fetchColumn(),true);
        $q=$db->prepare("SELECT r.id,r.record_key,COUNT(i.fingerprint) AS today FROM admin_records r LEFT JOIN rss_imports i ON i.source_id=r.id AND i.imported_day=? WHERE r.section='rss' AND r.enabled=1 GROUP BY r.id,r.record_key");
        $q->execute([gmdate('Y-m-d')]);$rows=$q->fetchAll();
        // Prefer the dedicated Benelux catalog sources among equally represented feeds.
        foreach($rows as &$row){$row['priority']=in_array($row['record_key'],['afm-sector','dnb-financial-markets','ahold-delhaize','van-lanschot-kempen','la-libre-economie'],true)?0:1;}
        unset($row);return self::order($rows,$cursor);
    }
    public static function attempted(PDO $db,int $id):void
    {
        $q=$db->prepare('INSERT INTO settings(setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
        $q->execute([self::KEY,json_encode($id,JSON_THROW_ON_ERROR)]);
    }
}
