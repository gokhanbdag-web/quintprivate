<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('QUINT_ALLOW_HTTP')!=='1'||!getenv('QUINT_STORAGE_DIR')||strpos((string)realpath(getenv('QUINT_STORAGE_DIR')),sys_get_temp_dir().DIRECTORY_SEPARATOR)!==0){exit(1);}
require dirname(__DIR__).'/bootstrap.php';
use Quint\Core\Database;
use Quint\Core\Storage;
use Quint\Content\SiteData;
use Quint\Content\OfficeSeed;
use Quint\Admin\Records;
$db=Database::connect(Storage::config());$repo=new Records($db);
function officeCheck(bool $ok,string $message):void{if(!$ok){throw new RuntimeException($message);}}
function clearOfficeFixture(PDO $db):void{
    $db->exec("DELETE FROM admin_records WHERE section='offices' OR (section='form-labels' AND record_key='offices')");
    $db->exec("DELETE FROM settings WHERE setting_key='content.offices_seeded'");
}
$mode=$argv[1]??'';
if($mode==='prepare'){
    clearOfficeFixture($db);
    // Simulate an older site with a custom office already saved before the release.
    $repo->save('offices',0,['record_key'=>'united-kingdom','enabled'=>'0','sort_order'=>'77','data'=>['address'=>'Existing edited address','phone'=>'+44 20 1234 5678'],'t'=>['en'=>['title'=>'Edited EN'],'fr'=>['title'=>'Edited FR'],'de'=>['title'=>'Edited DE'],'nl'=>['title'=>'Edited NL']]]);
    officeCheck(!OfficeSeed::imported($db),'Legacy marker unexpectedly present');
}elseif($mode==='verify'){
    officeCheck(OfficeSeed::imported($db),'HTTP request did not import offices');
    $row=$repo->byKey('offices','united-kingdom');
    officeCheck($row!==null&&(int)$row['enabled']===0&&(int)$row['sort_order']===77&&$row['payload']['address']==='Existing edited address'&&$row['payload']['phone']==='+44 20 1234 5678','Existing office changed');
    $titles=['en'=>['Edited EN','Netherlands','Luxembourg','Germany','Our offices'],'fr'=>['Edited FR','Pays-Bas','Luxembourg','Allemagne','Nos bureaux'],'de'=>['Edited DE','Niederlande','Luxemburg','Deutschland','Unsere Standorte'],'nl'=>['Edited NL','Nederland','Luxemburg','Duitsland','Onze kantoren']];
    foreach($titles as $locale=>$expected){
        $site=new SiteData($db,$locale);
        officeCheck($row['translations'][$locale]['title']===$expected[0],'Existing translation changed');
        officeCheck(array_map(static fn(array $r):string=>$r['text']['title'],$site->records('offices'))===array_slice($expected,1,3),'Localized automatic import '.$locale);
        officeCheck($site->label('form.offices')===$expected[4],'Localized office heading '.$locale);
    }
}elseif($mode==='delete'){
    $row=$repo->byKey('offices','netherlands');$repo->delete('offices',(int)$row['id']);
}elseif($mode==='verify-deletion'){
    officeCheck(OfficeSeed::imported($db)&&$repo->byKey('offices','netherlands')===null,'Deleted office restored on HTTP request');
}elseif($mode==='reset'){
    clearOfficeFixture($db);
}elseif($mode==='verify-fresh'){
    officeCheck(OfficeSeed::imported($db),'Automatic import marker absent');
    $seed=json_decode((string)file_get_contents(dirname(__DIR__).'/database/contact-offices.json'),true,512,JSON_THROW_ON_ERROR);
    foreach($seed as $entry){
        $row=$repo->byKey($entry['section'],$entry['key']);
        officeCheck($row!==null&&(int)$row['enabled']===1&&(int)$row['sort_order']===$entry['order'],'Missing initial record '.$entry['key']);
        foreach($entry['data'] as $key=>$value){officeCheck($row['payload'][$key]===$value,'Initial shared value mismatch');}
        foreach($entry['t'] as $locale=>$values){officeCheck($row['translations'][$locale]['title']===$values['title'],'Initial localized value mismatch '.$locale);}
    }
    echo "Automatic office upgrade acceptance passed: anonymous GET, four languages, all supplied addresses and phones, existing edits preserved, deleted records not restored.\n";
}else{exit(1);}
