<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
use Quint\Core\Database;
use Quint\Core\Storage;
use Quint\Content\Seeder;
use Quint\Content\SiteData;
use Quint\Admin\Settings;
use Quint\Admin\PageEditor;
use Quint\Admin\Records;
use Quint\PublicSite\InquiryService;

function testSite(bool $condition,string $message):void{if(!$condition){throw new RuntimeException($message);}}
function deny(callable $f):void{try{$f();}catch(InvalidArgumentException|OverflowException $e){return;}throw new RuntimeException('Invalid request accepted');}
$db=Database::connect(Storage::config());
// Reset only the CI fixture created in tests/core.php; never run this test on a production database.
$db->exec("UPDATE pages SET published=0 WHERE page_key='home'");
$db->exec("UPDATE page_translations t JOIN pages p ON p.id=t.page_id SET t.title='',t.body='',t.seo_title='',t.seo_description='' WHERE p.page_key='home'");
// Reset the admin test's brand and pixel upload only in the disposable CI database.
$settings=new Settings($db);
$settings->save('identity',['brand'=>'','logo'=>'','favicon'=>'']);
Seeder::run($db);Seeder::run($db);
testSite($settings->get('identity')['brand']==='Quint Private Equity','Seed brand');
testSite($settings->get('identity')['logo']==='','No test logo in site preview');
foreach(['en','fr','de','nl'] as $locale){
    $site=new SiteData($db,$locale);
    testSite($site->page('home')!==null,'Home language '.$locale);
    testSite(count($site->group('blocks','region','services'))===6,'Six topics');
    testSite(count($site->markets('overview'))===3,'Three market cards');
    testSite($site->markets('hero')[0]['quote']===null,'No invented data');
    testSite($site->pageUrl('contact')!=='','Localized contact link');
}
$settings=new Settings($db);
deny(fn()=>$settings->save('forms',['contact_enabled'=>'1','privacy_confirmed'=>'0']));
$service=new InquiryService($db);
deny(fn()=>$service->submit('contact','en',['name'=>'Test'],'test-disabled'));
$settings->save('forms',['privacy_confirmed'=>'1','contact_enabled'=>'1','callback_enabled'=>'1','notify_email'=>'notify@example.test']);
$settings->save('smtp',['enabled'=>'1','host'=>'smtp.example.test','from_email'=>'sender@example.test','port'=>'587']);
deny(fn()=>$service->submit('contact','en',['name'=>'Test','email'=>'test@example.test','message'=>'Test'],'test-consent'));
deny(fn()=>$service->submit('contact','en',['name'=>'Test','email'=>'test@example.test','message'=>'Test','consent'=>'1','website'=>'spam'],'test-bot'));
$id=$service->submit('contact','nl',['name'=>'Test user','email'=>'test@example.test','message'=>'CI only','consent'=>'1'],'test-valid');
$q=$db->prepare('SELECT COUNT(*) FROM inquiry_notifications WHERE inquiry_id=?');$q->execute([$id]);testSite((int)$q->fetchColumn()===1,'Notification queue');
$q=$db->prepare('SELECT consent_required,consent_given,notice_sha256 FROM inquiry_privacy_receipts WHERE inquiry_id=?');$q->execute([$id]);$receipt=$q->fetch();
testSite((int)$receipt['consent_required']===1&&(int)$receipt['consent_given']===1&&strlen($receipt['notice_sha256'])===64,'Privacy receipt');
$db->exec("UPDATE pages SET published=0 WHERE page_key='privacy'");
deny(fn()=>$service->submit('contact','en',['name'=>'Test','email'=>'test@example.test','message'=>'Test','consent'=>'1'],'test-hidden-privacy'));
$db->exec("UPDATE pages SET published=1 WHERE page_key='privacy'");
$settings->save('smtp',['enabled'=>'0']);
for($i=0;$i<5;$i++){$service->submit('callback','de',['name'=>'Test user','phone'=>'+123456789','consent'=>'1'],'rate-test');}
deny(fn()=>$service->submit('callback','de',['name'=>'Test','phone'=>'+123456789','consent'=>'1'],'rate-test'));
deny(fn()=>$settings->save('seo',['canonical'=>'https://example.test/path','indexable'=>'1']));
$settings->save('seo',['canonical'=>'https://quintprivateequity.com','indexable'=>'1']);
$settings->save('appearance',['navy'=>'#102030']);
$site=new SiteData($db,'en');$markets=$site->markets('hero');$market=$markets[0]['id'];
// Explicit synthetic CI-only chart fixture; never distributed with the site seed.
$settings->save('market-settings',['enabled'=>'1','license_confirmed'=>'1','provider'=>'twelve-data','api_key'=>'ci-only-market-key']);
$q=$db->prepare('INSERT INTO market_snapshots(record_id,observed_at,source_name,source_url,currency,price,change_percent,series_json) VALUES (?,UTC_TIMESTAMP(),?,?,?,?,?,?)');
$q->execute([$market,'Twelve Data','https://example.test/fixture','USD','101','1',json_encode([['time'=>time()-120,'value'=>100],['time'=>time()-60,'value'=>101]])]);
testSite((new SiteData($db,'en'))->markets('hero')[0]['quote']!==null,'Timestamped series readback');
$settings->save('market-settings',['enabled'=>'0']);
$pages=new PageEditor($db);$page=$site->page('about');$record=$pages->get((int)$page['id']);$translations=$record['translations'];$translations['en']['slug']='about-site';
$pages->save((int)$page['id'],['record_key'=>'about','enabled'=>'1','t'=>$translations]);
echo "Site service acceptance passed\n";
