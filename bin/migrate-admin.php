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
    // Clamp legacy settings without changing edited content; unsupported provider remains disabled.
    $settings=new \Quint\Admin\Settings($db);
    $news=$settings->get('news-settings');
    if((int)$news['daily_limit']>5){$settings->save('news-settings',['daily_limit'=>'5']);}
    $market=$settings->get('market-settings');
    if($market['enabled']&&($market['provider']!=='twelve-data'||$market['api_key']!=='configured'||!$market['license_confirmed'])){$settings->save('market-settings',['enabled'=>'0']);}
    \Quint\Automation\Setup::sync($db);
    echo "Schema and scheduled tasks ready.\n";
}catch(Throwable $e){fwrite(STDERR,"Migration failed.\n");exit(1);}
