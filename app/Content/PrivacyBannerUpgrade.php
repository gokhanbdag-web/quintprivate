<?php
declare(strict_types=1);
namespace Quint\Content;
use PDO;
use Quint\Admin\{Records,Settings};
use Quint\Core\Locale;
final class PrivacyBannerUpgrade
{
    public static function ensure(PDO $db):void
    {
        $marker="SELECT 1 FROM settings WHERE setting_key='content.privacy_banner_v2'";
        if($db->query($marker)->fetchColumn()){return;}
        $had=isset($_SESSION['uid']);$actor=$_SESSION['uid']??null;unset($_SESSION['uid']);
        $db->beginTransaction();
        try{
            $db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            if(!$db->query($marker)->fetchColumn()){
                $changes=json_decode((string)file_get_contents(dirname(__DIR__,2).'/database/privacy-banner-v2.json'),true,512,JSON_THROW_ON_ERROR);
                $repo=new Records($db);
                foreach($changes as $change){
                    $row=$repo->byKey($change['section'],$change['key']);if(!$row){continue;}
                    $t=$row['translations'];$changed=false;
                    foreach(Locale::ALL as $locale){
                        $field=$change['field'];
                        if(($t[$locale][$field]??null)===$change['old'][$locale]){$t[$locale][$field]=$change['new'][$locale];$changed=true;}
                    }
                    if($changed){$repo->save($change['section'],(int)$row['id'],['record_key'=>$row['record_key'],'enabled'=>(string)$row['enabled'],'sort_order'=>(string)$row['sort_order'],'data'=>$row['payload'],'t'=>$t],true);}
                }
                $settings=new Settings($db);$version=(int)$settings->get('privacy-preferences')['version'];
                $settings->save('privacy-preferences',['version'=>(string)min(100000,$version+1)],[],true);
                $db->exec("INSERT INTO settings(setting_key,setting_value) VALUES ('content.privacy_banner_v2','1')");
            }
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction()){$db->rollBack();}throw $e;}
        finally{if($had){$_SESSION['uid']=$actor;}}
    }
}
