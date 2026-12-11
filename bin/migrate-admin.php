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
    echo "Admin schema ready.\n";
}catch(Throwable $e){fwrite(STDERR,"Migration failed.\n");exit(1);}
