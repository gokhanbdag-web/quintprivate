<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('QUINT_ALLOW_HTTP')!=='1'||!getenv('QUINT_STORAGE_DIR')||strpos((string)realpath(getenv('QUINT_STORAGE_DIR')),sys_get_temp_dir().DIRECTORY_SEPARATOR)!==0){exit(1);}
require dirname(__DIR__).'/bootstrap.php';
$db=\Quint\Core\Database::connect(\Quint\Core\Storage::config());
$mode=$argv[1]??'';
$tables=['rss_translation_drafts','rss_imports','translation_usage','automation_cache','automation_events'];
$path=\Quint\Core\Storage::path('upgrade-fixture.json');
$state=static function()use($db):array{
    $out=[];
    foreach(['administrators','pages','page_translations','localized_strings','settings','admin_records','admin_record_translations','inquiries'] as $table){
        $rows=$db->query('SELECT * FROM '.$table)->fetchAll();$encoded=array_map(static fn(array $row):string=>json_encode($row,JSON_THROW_ON_ERROR),$rows);sort($encoded);
        $out[$table]=hash('sha256',implode("\n",$encoded));
    }
    return $out;
};
if($mode==='pre-drafts'){
    if((int)$db->query('SELECT COUNT(*) FROM rss_translation_drafts')->fetchColumn()!==0){throw new RuntimeException('Expected empty draft table');}
    $db->exec('DROP TABLE rss_translation_drafts');
    exit;
}
if($mode==='prepare'){
    foreach($tables as $table){if((int)$db->query('SELECT COUNT(*) FROM '.$table)->fetchColumn()!==0){throw new RuntimeException('Upgrade fixture tables not empty');}}
    file_put_contents($path,json_encode($state(),JSON_THROW_ON_ERROR),LOCK_EX);
    foreach($tables as $table){$db->exec('DROP TABLE '.$table);}
    echo "Session 3 schema upgrade fixture prepared\n";
}elseif($mode==='verify'){
    foreach($tables as $table){$db->query('SELECT 1 FROM '.$table.' LIMIT 1');}
    if($state()!==json_decode((string)file_get_contents($path),true,512,JSON_THROW_ON_ERROR)){throw new RuntimeException('Existing content changed during migration');}
    unlink($path);
    echo "Additive schema upgrade and existing data preservation passed\n";
}else{exit(1);}

