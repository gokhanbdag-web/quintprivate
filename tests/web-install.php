<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('QUINT_ALLOW_HTTP')!=='1'||!getenv('QUINT_STORAGE_DIR')||strpos((string)realpath(getenv('QUINT_STORAGE_DIR')),sys_get_temp_dir().DIRECTORY_SEPARATOR)!==0){exit(1);}
require dirname(__DIR__).'/bootstrap.php';
use Quint\Core\Database;
use Quint\Core\Storage;
use Quint\Content\SiteData;
use Quint\Admin\Settings;
use Quint\Admin\SiteMaintenance;
$db=Database::connect(Storage::config());$s=new Settings($db);
function verifyInstall(bool $ok,string $why):void{if(!$ok){throw new RuntimeException($why);}}
verifyInstall((int)$db->query('SELECT COUNT(*) FROM page_translations')->fetchColumn()===48,'Four languages and localized investor pages auto seeded');
foreach(['research','screener','portfolio','events','reports','stock-analysis'] as $feature){$q=$db->prepare('SELECT id FROM pages WHERE page_key=? AND published=1');$q->execute([$feature]);$id=$q->fetchColumn();verifyInstall($id!==false,'Investor page '.$feature);$q=$db->prepare('SELECT COUNT(*) FROM page_translations WHERE page_id=? AND title<>\'\'');$q->execute([(int)$id]);verifyInstall((int)$q->fetchColumn()===4,'Four localized translations for '.$feature);}
foreach(['en','fr','de','nl'] as $l){$site=new SiteData($db,$l);verifyInstall($site->page('home')!==null&&count($site->group('blocks','region','services'))===6,'Localized starter content '.$l);}
verifyInstall($s->get('seo')['canonical']==='https://quint.kodvadisi.com.tr'&&$s->get('identity')['website']==='https://quint.kodvadisi.com.tr','Temporary domain saved');
foreach(['translation','market-settings','news-settings','smtp'] as $section){verifyInstall(!$s->get($section)['enabled'],'External provider enabled');}
foreach(['en','fr','de','nl'] as $l){verifyInstall(count((new SiteData($db,$l))->records('offices'))===4,'Initial offices '.$l);}
verifyInstall(\Quint\Content\OfficeSeed::imported($db),'Office import marker');
verifyInstall(\Quint\Content\OfficeSeed::phonesImported($db),'Telephone import marker');
foreach(['en','fr','de','nl'] as $l){verifyInstall(count((new SiteData($db,$l))->contactOffices())===5,'Initial contact country groups '.$l);}
verifyInstall(!$s->get('forms')['contact_enabled']&&!$s->get('seo')['indexable'],'Public defaults unsafe');
$before=$db->query('SELECT COUNT(*) FROM admin_records')->fetchColumn();
$db->exec("UPDATE page_translations SET body='Preserve edited content' WHERE locale='en' AND page_id=(SELECT id FROM pages WHERE page_key='home')");
SiteMaintenance::changeOrigin($db,'https://quintprivateequity.com');
SiteMaintenance::seed($db);SiteMaintenance::seed($db);
verifyInstall($s->get('seo')['canonical']==='https://quintprivateequity.com'&&$s->get('identity')['website']==='https://quintprivateequity.com','Move domain');
verifyInstall((new SiteData($db,'en'))->page('home')['body']==='Preserve edited content'&&$before===$db->query('SELECT COUNT(*) FROM admin_records')->fetchColumn(),'Existing edits preserved');
verifyInstall(!is_file(Storage::path('install-key.php'))&&!is_file(Storage::path('install.pending')),'No setup key required and no pending file');
// Simulate a committed DB with a failed config publication, then verify recovery is restricted.
$config=Storage::config();$proof=(string)$db->query("SELECT setting_value FROM settings WHERE setting_key='installation.proof'")->fetchColumn();
rename(Storage::path('config.json'),Storage::path('config.backup'));
try{
    $installer=new \Quint\Install\Installer();
    $denied=false;
    try{$installer->install($config,'other@example.test','different-password-123','https://quint.kodvadisi.com.tr');}catch(RuntimeException $e){$denied=true;}
    verifyInstall($denied&&!Storage::installed()&&!is_file(Storage::path('install.pending')),'Existing database adopted without pending proof');
    Storage::writeExclusive('install.pending',json_encode(['db'=>$config,'origin'=>'https://quint.kodvadisi.com.tr','nonce'=>$proof],JSON_THROW_ON_ERROR));
    $denied=false;
    try{$installer->install($config,'admin@example.test','incorrect-password','https://quint.kodvadisi.com.tr');}catch(RuntimeException $e){$denied=true;}
    verifyInstall($denied&&!Storage::installed(),'Recovery without administrator password accepted');
    $installer->install($config,'admin@example.test','test-password-12345','https://quint.kodvadisi.com.tr');
    verifyInstall(Storage::installed()&&(int)$db->query('SELECT COUNT(*) FROM administrators')->fetchColumn()===1,'Recovery duplicated administrator');
    verifyInstall((new SiteData($db,'en'))->page('home')['body']==='Preserve edited content','Recovery overwrote content');
}finally{if(!Storage::installed()){rename(Storage::path('config.backup'),Storage::path('config.json'));}else{unlink(Storage::path('config.backup'));}}
echo "Interrupted installation recovery passed\n";
echo "Keyless browser installation, four languages and domain migration acceptance passed\n";
// Exercise a previous installation with a localized override, a disabled block and a deletion.
$repo = new \Quint\Admin\Records($db);
$original = json_decode(file_get_contents(dirname(__DIR__).'/database/site-content.json'),true,512,JSON_THROW_ON_ERROR);
foreach ($original['records'] as $source) {
    if ($source['section'] === 'blocks' && $source['key'] === 'hero') { $starter = $source['t']; }
}
$hero = $repo->byKey('blocks','hero');
$starter['nl']['title'] = 'Eigen titel';
$repo->save('blocks',(int)$hero['id'],['record_key'=>'hero','enabled'=>'0','data'=>$hero['payload'],'sort_order'=>'23','t'=>$starter]);
$repo->delete('blocks',(int)$repo->byKey('blocks','topic-2')['id']);
$db->exec("DELETE FROM settings WHERE setting_key='content.homepage_v2'");
\Quint\Content\HomepageUpgrade::ensure($db);
$updated = $repo->byKey('blocks','hero');
verifyInstall($updated['translations']['nl']['title']==='Eigen titel' && $updated['translations']['en']['title']==='A clearer view of global markets.', 'Localized upgrade');
verifyInstall((int)$updated['enabled']===0 && (int)$updated['sort_order']===23, 'Homepage status or order changed');
verifyInstall($repo->byKey('blocks','topic-2')===null, 'Deleted starter topic returned');
$repo->delete('blocks',(int)$repo->byKey('blocks','calendar-fed')['id']);
\Quint\Content\HomepageUpgrade::ensure($db);
verifyInstall($repo->byKey('blocks','calendar-fed')===null,'Deleted calendar source returned');
echo "Editorial homepage upgrade passed: localized edits, disabled blocks, order and deletions preserved.\n";
// Restore the old isolated Core/admin fixtures after proving the complete browser installation.
// Never run this script on a production database.
$db->exec("DELETE FROM admin_records");
$db->exec("DELETE FROM localized_strings");
$db->exec("DELETE FROM pages WHERE page_key<>'home'");
$db->exec("UPDATE pages SET published=0 WHERE page_key='home'");
$db->exec("UPDATE page_translations SET title='',body='',seo_title='',seo_description=''");
$db->exec("DELETE FROM settings WHERE setting_key LIKE 'identity.%' OR setting_key LIKE 'seo.%' OR setting_key IN ('content.offices_seeded','content.office_phones_v1','content.privacy_markets_v1','content.privacy_banner_v2','content.homepage_v2','content.investor_pages_v1','privacy-preferences.version')");
$db->exec("DELETE FROM scheduled_jobs WHERE job_key<>'maintenance.cleanup'");
