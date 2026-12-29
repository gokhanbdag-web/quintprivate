<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('QUINT_ALLOW_HTTP')!=='1'||!getenv('QUINT_STORAGE_DIR')||strpos((string)realpath(getenv('QUINT_STORAGE_DIR')),sys_get_temp_dir().DIRECTORY_SEPARATOR)!==0){exit(1);}
require dirname(__DIR__).'/bootstrap.php';
$db=\Quint\Core\Database::connect(\Quint\Core\Storage::config());
$mode=$argv[1]??'';
$tables=['rss_translation_drafts','rss_imports','translation_usage','automation_cache','automation_events'];
$path=\Quint\Core\Storage::path('upgrade-fixture.json');
$state=static function()use($db):array{
    // The release migration intentionally adds one verified SEC issuer mapping.
    // Exclude only that documented additive record and its seed marker; every
    // pre-existing row (including all other SEC mappings) remains byte-for-byte checked.
    $queries=[
        'administrators'=>'SELECT * FROM administrators',
        'pages'=>'SELECT * FROM pages',
        'page_translations'=>'SELECT * FROM page_translations',
        'localized_strings'=>'SELECT * FROM localized_strings',
        'settings'=>"SELECT * FROM settings WHERE setting_key <> 'sec.issuer_seed_v1'",
        'admin_records'=>"SELECT * FROM admin_records WHERE NOT (section='sec-issuers' AND record_key='sec-asml-euronext')",
        'admin_record_translations'=>"SELECT t.* FROM admin_record_translations t JOIN admin_records r ON r.id=t.record_id WHERE NOT (r.section='sec-issuers' AND r.record_key='sec-asml-euronext')",
        'inquiries'=>'SELECT * FROM inquiries',
    ];
    $out=[];
    foreach($queries as $table=>$sql){
        $rows=$db->query($sql)->fetchAll();$encoded=array_map(static fn(array $row):string=>json_encode($row,JSON_THROW_ON_ERROR),$rows);sort($encoded);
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
    $seed=$db->query("SELECT payload FROM admin_records WHERE section='sec-issuers' AND record_key='sec-asml-euronext' AND enabled=1")->fetchColumn();
    $mapping=is_string($seed)?json_decode($seed,true,512,JSON_THROW_ON_ERROR):null;
    if(!is_array($mapping)||($mapping['symbol']??null)!=='EURONEXT:ASML'||($mapping['cik']??null)!=='0000937966'||($mapping['issuer_name']??null)!=='ASML HOLDING NV'||($mapping['mapping_source_url']??null)!=='https://investor.asml.com/share-information'){
        throw new RuntimeException('Expected verified SEC issuer seed missing or changed');
    }
    if((string)$db->query("SELECT setting_value FROM settings WHERE setting_key='sec.issuer_seed_v1'")->fetchColumn()!=='1'){
        throw new RuntimeException('SEC issuer seed version marker missing');
    }
    if((int)$db->query("SELECT COUNT(*) FROM admin_record_translations t JOIN admin_records r ON r.id=t.record_id WHERE r.section='sec-issuers' AND r.record_key='sec-asml-euronext'")->fetchColumn()!==4){
        throw new RuntimeException('SEC issuer seed translations incomplete');
    }
    unlink($path);
    echo "Additive schema upgrade and existing data preservation passed\n";
}else{exit(1);}
