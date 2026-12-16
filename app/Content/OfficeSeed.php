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
    public static function phonesImported(PDO $db):bool
    {
        return (bool)$db->query("SELECT 1 FROM settings WHERE setting_key='content.office_phones_v1'")->fetchColumn();
    }
    public static function ensure(PDO $db):void
    {
        // Fast path: normal requests never take the migration lock after completion.
        if(self::imported($db)&&self::phonesImported($db)){return;}
        // Attribute automatic release data to the system, not an incidental visitor session.
        $hadActor=isset($_SESSION['uid']);$actor=$_SESSION['uid']??null;
        unset($_SESSION['uid']);
        try{self::run($db);}
        finally{if($hadActor){$_SESSION['uid']=$actor;}}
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
            if(!self::phonesImported($db)){
                $data=json_decode((string)file_get_contents(dirname(__DIR__,2).'/database/contact-phones.json'),true,512,JSON_THROW_ON_ERROR);
                $records=new Records($db);
                foreach($data as $r){
                    if($records->byKey($r['section'],$r['key'])){continue;}
                    $office=$records->byKey('offices',$r['key']);
                    $primary=OfficePhone::dial((string)($office['payload']['phone']??''));
                    $phones=OfficePhone::lines($r['data']['phones']);
                    unset($phones[$primary]);
                    if(!$phones){continue;}
                    $r['data']['phones']=implode("\n",$phones);
                    $records->save($r['section'],0,['record_key'=>$r['key'],'enabled'=>'1','sort_order'=>(string)$r['order'],'data'=>$r['data'],'t'=>$r['t']],true);
                }
                $db->exec("INSERT INTO settings(setting_key,setting_value) VALUES ('content.office_phones_v1','1')");
            }
            if(!$withinTransaction){$db->commit();}
        }catch(\Throwable $e){if(!$withinTransaction&&$db->inTransaction()){$db->rollBack();}throw $e;}
    }
}
