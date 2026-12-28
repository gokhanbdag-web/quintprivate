<?php
declare(strict_types=1);
namespace Quint\Content;
use PDO;
use Quint\Admin\Records;
final class PrivacyMarketSeed
{
    public static function ensure(PDO $db):void
    {
        $marker="SELECT 1 FROM settings WHERE setting_key='content.privacy_markets_v1'";
        if($db->query($marker)->fetchColumn()){return;}
        $had=isset($_SESSION['uid']);$actor=$_SESSION['uid']??null;
        unset($_SESSION['uid']);
        $db->beginTransaction();
        try{
            $db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            if(!$db->query($marker)->fetchColumn()){
                $rows=json_decode((string)file_get_contents(dirname(__DIR__,2).'/database/privacy-markets.json'),true,512,JSON_THROW_ON_ERROR);
                $repo=new Records($db);
                foreach($rows as $r){
                    if($repo->byKey($r['section'],$r['key'])){continue;}
                    $repo->save($r['section'],0,['record_key'=>$r['key'],'enabled'=>(string)($r['enabled']??1),'sort_order'=>(string)$r['order'],'data'=>$r['data'],'t'=>$r['t']],true);
                }
                $db->exec("INSERT INTO settings(setting_key,setting_value) VALUES ('content.privacy_markets_v1','1')");
            }
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction()){$db->rollBack();}throw $e;}
        finally{if($had){$_SESSION['uid']=$actor;}}
    }
}
