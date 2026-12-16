<?php
declare(strict_types=1);
namespace Quint\Content;
use PDO;
use Quint\Admin\Records;
final class OfficeSeed
{
    public static function imported(PDO $db):bool
    {
        return (bool)$db->query("SELECT 1 FROM settings WHERE setting_key='content.offices_seeded'")->fetchColumn();
    }
    public static function run(PDO $db,bool $withinTransaction=false):void
    {
        if($withinTransaction&&!$db->inTransaction()){throw new \LogicException('Missing outer transaction');}
        if(!$withinTransaction){$db->beginTransaction();}
        try{
            $db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            if(!self::imported($db)){
                $data=json_decode((string)file_get_contents(dirname(__DIR__,2).'/database/contact-offices.json'),true,512,JSON_THROW_ON_ERROR);
                $records=new Records($db);
                foreach($data as $r){
                    if($records->byKey($r['section'],$r['key'])){continue;}
                    $records->save($r['section'],0,['record_key'=>$r['key'],'enabled'=>'1','sort_order'=>(string)$r['order'],'data'=>$r['data'],'t'=>$r['t']],true);
                }
                $db->exec("INSERT INTO settings(setting_key,setting_value) VALUES ('content.offices_seeded','1')");
            }
            if(!$withinTransaction){$db->commit();}
        }catch(\Throwable $e){if(!$withinTransaction&&$db->inTransaction()){$db->rollBack();}throw $e;}
    }
}
