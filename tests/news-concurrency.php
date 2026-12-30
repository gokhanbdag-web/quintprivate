<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('QUINT_ALLOW_HTTP')!=='1'||!getenv('QUINT_STORAGE_DIR')||strpos((string)realpath(getenv('QUINT_STORAGE_DIR')),sys_get_temp_dir().DIRECTORY_SEPARATOR)!==0){exit(1);}
require dirname(__DIR__).'/bootstrap.php';
use Quint\Core\Database;
use Quint\Core\Storage;

// Hold the import at Setup::sync on a second worker. The same login must still
// be able to load both the public homepage and authenticated admin page.
$db=Database::connect(Storage::config());
$probe=Database::connect(Storage::config());
$counter="SELECT COUNT(*) FROM audit_log WHERE action='run' AND resource='automation' AND resource_id='rss.import'";
$baseline=(int)$probe->query($counter)->fetchColumn();
$cookies=Storage::path('cookies');
$db->beginTransaction();
$multi=null;$import=null;
try{
    if(!$db->query("SELECT job_key FROM scheduled_jobs WHERE job_key='rss.import' FOR UPDATE")->fetchColumn()){throw new RuntimeException('Missing RSS schedule');}
    $import=curl_init('http://127.0.0.1:8107/admin/automation');
    curl_setopt_array($import,[CURLOPT_COOKIEFILE=>$cookies,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15,
        CURLOPT_POSTFIELDS=>http_build_query(['csrf'=>stream_get_contents(STDIN),'action'=>'run-news','mode'=>'background'])]);
    $multi=curl_multi_init();curl_multi_add_handle($multi,$import);
    $deadline=microtime(true)+6;
    do{
        curl_multi_exec($multi,$running);
        if(!$running||microtime(true)>$deadline){throw new RuntimeException('Authenticated import did not reach the scheduling barrier');}
        curl_multi_select($multi,0.05);
    }while((int)$probe->query($counter)->fetchColumn()===$baseline);
    foreach(['/','/admin/automation'] as $path){
        $page=curl_init('http://127.0.0.1:8099'.$path);
        curl_setopt_array($page,[CURLOPT_COOKIEFILE=>$cookies,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>4]);
        $html=curl_exec($page);
        if(!$html||curl_getinfo($page,CURLINFO_HTTP_CODE)!==200||($path!=='/'&&!str_contains($html,'data-run-news'))){throw new RuntimeException('Page unavailable during import: '.$path);}
        curl_multi_exec($multi,$running);
        if(!$running){throw new RuntimeException('Import left the scheduling barrier early');}
        curl_close($page);
    }
}finally{
    $db->rollBack();
}
if($multi===null||$import===null){throw new RuntimeException('Import worker was not initialized');}
do{curl_multi_exec($multi,$running);if($running){curl_multi_select($multi,0.1);}}while($running);
$result=json_decode((string)curl_multi_getcontent($import),true,512,JSON_THROW_ON_ERROR);
if(curl_getinfo($import,CURLINFO_HTTP_CODE)!==200||($result['status']??null)!=='disabled'||($result['count']??null)!==0){throw new RuntimeException('Unexpected background response');}
curl_multi_remove_handle($multi,$import);curl_multi_close($multi);curl_close($import);
echo "Same-session homepage and admin access passed while manual RSS request was blocked\n";
