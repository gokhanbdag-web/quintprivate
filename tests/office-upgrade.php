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
    $db->exec("DELETE FROM admin_records WHERE section IN ('offices','office-phones') OR (section='form-labels' AND record_key='offices')");
    $db->exec("DELETE FROM settings WHERE setting_key IN ('content.offices_seeded','content.office_phones_v1')");
}
$mode=$argv[1]??'';
if($mode==='prepare'){
    clearOfficeFixture($db);
    // Simulate an older site with a custom office already saved before the release.
    $repo->save('offices',0,['record_key'=>'united-kingdom','enabled'=>'0','sort_order'=>'77','data'=>['address'=>'Existing edited address','phone'=>'+44 20 1234 5678'],'t'=>['en'=>['title'=>'Edited EN'],'fr'=>['title'=>'Edited FR'],'de'=>['title'=>'Edited DE'],'nl'=>['title'=>'Edited NL']]]);
    officeCheck(!OfficeSeed::imported($db),'Legacy marker unexpectedly present');
}elseif($mode==='verify'){
    officeCheck(OfficeSeed::imported($db),'HTTP request did not import offices');
    officeCheck(OfficeSeed::phonesImported($db),'HTTP request did not import telephone groups');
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
    officeCheck(!in_array('netherlands',array_column((new SiteData($db,'en'))->contactOffices(),'key'),true),'Deleted office revived by extra telephone group');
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
    officeCheck(OfficeSeed::phonesImported($db),'Telephone import marker absent');
    $expected=['united-kingdom'=>['+44203540611','+442035407772'],'netherlands'=>['+31202266331','+31308904741'],'luxembourg'=>['+3228860459'],'germany'=>['+4969200940092','+4969200940066','+4969200940091','+4969200940093'],'belgium'=>['+3233320432','+3233320433','+3233320435','+3233320437','+3233320439']];
    foreach(['en','fr','de','nl'] as $locale){
        $rows=(new SiteData($db,$locale))->contactOffices();
        officeCheck(array_column($rows,'key')===array_keys($expected),'Country group order '.$locale);
        foreach($rows as $row){officeCheck(array_map([\Quint\Content\OfficePhone::class,'dial'],$row['data']['phones'])===$expected[$row['key']],'Telephone list '.$locale.' '.$row['key']);}
        officeCheck($rows[4]['data']['address']==='','Invented Belgian address');
    }
    echo "Automatic office upgrade acceptance passed: anonymous GET, four languages, all supplied addresses and phones, existing edits preserved, deleted records not restored.\n";
}elseif($mode==='prepare-phones'){
    // Previously installed office seed stays marked, with an existing edited number.
    $db->exec("DELETE FROM admin_records WHERE section='office-phones'");
    $db->exec("DELETE FROM settings WHERE setting_key='content.office_phones_v1'");
    $row=$repo->byKey('offices','netherlands');
    $data=$row['payload'];$data['phone']='+31 (0) 30 890 4741';
    $repo->save('offices',(int)$row['id'],['record_key'=>'netherlands','enabled'=>'1','sort_order'=>'20','data'=>$data,'t'=>$row['translations']]);
    officeCheck(OfficeSeed::imported($db)&&!OfficeSeed::phonesImported($db),'Expected previously installed office seed');
}elseif($mode==='verify-phones'){
    officeCheck(OfficeSeed::phonesImported($db),'Previously installed site not upgraded');
    $row=$repo->byKey('offices','netherlands');
    officeCheck($row['payload']['phone']==='+31 (0) 30 890 4741','Existing primary telephone changed');
    officeCheck($repo->byKey('office-phones','netherlands')===null,'Primary telephone duplicated in stored group');
    $rows=array_column((new SiteData($db,'en'))->contactOffices(),null,'key');
    officeCheck($rows['netherlands']['data']['phones']===['+31 (0) 30 890 4741'],'Primary telephone duplicated');
    $group=$repo->byKey('office-phones','germany');$repo->delete('office-phones',(int)$group['id']);
    OfficeSeed::ensure($db);
    officeCheck($repo->byKey('office-phones','germany')===null,'Deleted telephone group restored');
    echo "Additional telephone upgrade acceptance passed: existing marker, normalized deduplication, preserved primary number, one-time import.\n";
}else{exit(1);}
