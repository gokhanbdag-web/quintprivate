<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/bootstrap.php';
$errors=[];
if(PHP_VERSION_ID<80000){$errors[]='PHP 8.0+ required';}
foreach(['pdo_mysql','openssl','fileinfo','curl','simplexml','mbstring'] as $extension){if(!extension_loaded($extension)){$errors[]='Missing extension: '.$extension;}}
if(getenv('QUINT_ALLOW_HTTP')==='1'){$errors[]='Development HTTP override enabled';}
try{
    $dir=\Quint\Core\Storage::directory();
    if(!is_writable($dir)){$errors[]='Private storage not writable';}
    if(\Quint\Core\Storage::installed()){
        $db=\Quint\Core\Database::connect(\Quint\Core\Storage::config());
        foreach(['pages','admin_records','rss_imports','translation_usage','automation_events','automation_cache','market_snapshots','inquiry_notifications','inquiry_privacy_receipts'] as $table){$db->query('SELECT 1 FROM '.$table.' LIMIT 1');}
        $s=new \Quint\Admin\Settings($db);
        if($s->get('identity')['brand']===''){$errors[]='Seed site content or configure brand';}
        if($s->get('translation')['enabled']&&(!getenv('QUINT_AZURE_TENANT_ID')||!getenv('QUINT_AZURE_CLIENT_ID')||!getenv('QUINT_AZURE_CLIENT_SECRET'))){$errors[]='Azure management verification credentials missing';}
    }else{$errors[]='Installation not completed';}
}catch(Throwable $e){$errors[]='Storage, schema or database check failed';}
foreach($errors as $error){fwrite(STDERR,$error."\n");}
echo $errors?"Preflight failed.\n":"Local preflight passed; independently verify TLS, private paths, rights, and live provider connections.\n";
exit($errors?1:0);
