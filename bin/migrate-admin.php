<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/bootstrap.php';
use Quint\Core\Database;
use Quint\Core\Storage;
try{
    $db=Database::connect(Storage::config());
    foreach(explode(';',(string)file_get_contents(dirname(__DIR__).'/database/schema.sql')) as $sql){if(trim($sql)!==''){$db->exec($sql);}}
    $id=(int)$db->query("SELECT id FROM roles WHERE name='administrator'")->fetchColumn();
    if(!$id){throw new RuntimeException('Core install required.');}
    $q=$db->prepare('INSERT IGNORE INTO role_permissions(role_id,permission) VALUES (?,?)');
    foreach(['inquiries.manage','audit.view'] as $permission){$q->execute([$id,$permission]);}
    // Article count is no longer a quota; preserve import history and translation counters.
    $db->exec("DELETE FROM settings WHERE setting_key IN ('news-settings.daily_limit','automation.rss_quota_reset')");
    $settings=new \Quint\Admin\Settings($db);
    $market=$settings->get('market-settings');
    // Remove legacy Twelve Data secrets and licence flags. Preserve an already-enabled ECB setup.
    $db->exec("DELETE FROM settings WHERE setting_key IN ('market-settings.api_key','market-settings.license_confirmed')");
    if($market['provider']==='twelve-data'){
        $settings->save('market-settings',['enabled'=>'0','provider'=>'ecb']);
    }elseif($market['provider']!=='ecb'){
        $settings->save('market-settings',['enabled'=>'0','provider'=>'ecb']);
    }
    \Quint\Automation\SecIssuerMappingSeed::run($db);
    \Quint\Automation\Setup::sync($db);
    echo "Schema and scheduled tasks ready.\n";
}catch(Throwable $e){fwrite(STDERR,"Migration failed.\n");exit(1);}
