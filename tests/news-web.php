<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
use Quint\Core\Database;
use Quint\Core\Storage;
use Quint\Admin\Settings;
use Quint\Automation\Setup;

$db=Database::connect(Storage::config());$settings=new Settings($db);
$state=getenv('QUINT_STORAGE_DIR').'/news-web-fixture.json';
function ensure(bool $ok,string $message):void{if(!$ok){throw new RuntimeException($message);}}
$mode=$argv[1]??'';
if($mode==='prepare'){
    $sources=$db->query("SELECT id FROM admin_records WHERE section='rss' AND enabled=1")->fetchAll(PDO::FETCH_COLUMN);
    $count=(int)$db->query("SELECT COUNT(*) FROM job_runs WHERE job_key='rss.import'")->fetchColumn();
    $others=(int)$db->query("SELECT COUNT(*) FROM job_runs WHERE job_key<>'rss.import'")->fetchColumn();
    file_put_contents($state,json_encode(['sources'=>$sources,'count'=>$count,'others'=>$others],JSON_THROW_ON_ERROR));
    $db->exec("UPDATE admin_records SET enabled=0 WHERE section='rss'");
    $settings->save('translation',['enabled'=>'1','provider'=>'mymemory']);
    $settings->save('news-settings',['enabled'=>'1','visitor_scheduler'=>'1','daily_limit'=>'5']);
    Setup::sync($db);
    $db->exec("UPDATE scheduled_jobs SET next_run=UTC_TIMESTAMP() WHERE job_key='rss.import'");
    exit;
}
$fixture=json_decode((string)file_get_contents($state),true,512,JSON_THROW_ON_ERROR);
if($mode==='untouched'||$mode==='verify'){
    $count=(int)$db->query("SELECT COUNT(*) FROM job_runs WHERE job_key='rss.import'")->fetchColumn();
    ensure($count===$fixture['count']+($mode==='verify'?1:0),'Unexpected web news run count');
    ensure((int)$db->query("SELECT COUNT(*) FROM job_runs WHERE job_key<>'rss.import'")->fetchColumn()===$fixture['others'],'Public visit executed unrelated task');
    if($mode==='verify'){
        ensure($db->query("SELECT last_status FROM scheduled_jobs WHERE job_key='rss.import'")->fetchColumn()==='failed','No-source run must be recorded as failure');
        ensure($db->query("SELECT event_code FROM automation_events WHERE component='rss' ORDER BY id DESC LIMIT 1")->fetchColumn()==='no_sources','Expected no-source diagnostic');
    }
    exit;
}
if($mode==='cleanup'){
    $q=$db->prepare("UPDATE admin_records SET enabled=1 WHERE section='rss' AND id=?");
    foreach($fixture['sources'] as $id){$q->execute([$id]);}
    $settings->save('news-settings',['enabled'=>'0','visitor_scheduler'=>'0']);
    $settings->save('translation',['enabled'=>'0','provider'=>'azure']);
    Setup::sync($db);unlink($state);exit;
}
throw new RuntimeException('Unknown news web fixture mode');
