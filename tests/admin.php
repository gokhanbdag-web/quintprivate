<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
use Quint\Core\Database;
use Quint\Core\Storage;
use Quint\Core\Locale;
use Quint\Content\Pages;
use Quint\Content\Strings;
use Quint\Admin\PageEditor;
use Quint\Admin\Records;
use Quint\Admin\ResearchEvidence;
use Quint\Admin\Settings;
use Quint\Admin\Accounts;
use Quint\Admin\Roles;
use Quint\Admin\Inquiries;
use Quint\Admin\Mail;
use Quint\Admin\SecretBox;
use Quint\Security\Auth;

function verify(bool $ok,string $message):void {if(!$ok){throw new RuntimeException($message);}}
function rejected(callable $fn,string $message):void {try{$fn();}catch(InvalidArgumentException|PDOException $e){return;}throw new RuntimeException($message);}
function localized(array $values):array {$out=[];foreach(Locale::ALL as $locale){$out[$locale]=$values+['title'=>'Title '.$locale];}return $out;}
$db=Database::connect(Storage::config());
$admin=$db->query("SELECT * FROM administrators WHERE email='admin@example.test'")->fetch();
$_SESSION=['uid'=>(int)$admin['id'],'fingerprint'=>Auth::fingerprint($admin)];
$pages=new PageEditor($db);
$t=[];foreach(Locale::ALL as $locale){$t[$locale]=['title'=>'Policy '.$locale,'slug'=>'policy-'.$locale,'body'=>'<script>literal</script>','seo_title'=>'SEO '.$locale,'seo_description'=>'Description '.$locale];}
$page=$pages->save(0,['record_key'=>'policy','enabled'=>'1','t'=>$t]);
verify((new Pages($db))->published('fr','policy-fr')['title']==='Policy fr','Localized public page');
$bad=$t;$bad['fr']['title']='';rejected(fn()=>$pages->save($page,['record_key'=>'policy','enabled'=>'1','t'=>$bad]),'Incomplete translations published');
rejected(fn()=>$pages->save(0,['record_key'=>'collision','enabled'=>'1','t'=>$t]),'Duplicate page slug accepted');
verify((new Pages($db))->published('fr','policy-fr')['title']==='Policy fr','Duplicate slug changed original');
$home=(int)$db->query("SELECT id FROM pages WHERE page_key='home'")->fetchColumn();
rejected(fn()=>$pages->delete($home),'Home deleted');
$records=new Records($db);
$asml=ResearchEvidence::suggestion('EURONEXT:ASML');
verify($asml!==null&&$asml['issuer']==='ASML Holding NV'&&$asml['publisher']==='ASML Holding NV','Issuer evidence publisher suggestion');
verify($asml['portal']==='https://www.investor.asml.com/'&&$asml['curated']===true,'Curated official issuer portal');
verify(ResearchEvidence::isOfficialPortal('EURONEXT:ASML',$asml['portal']),'Exact official portal match');
verify(!ResearchEvidence::isOfficialPortal('XETR:SAP',$asml['portal']),'Issuer portal cannot be reused across companies');
$generic=ResearchEvidence::suggestion('XETR:ALV');
verify($generic!==null&&$generic['portal']===null&&$generic['curated']===false&&strpos($generic['search_url'],'google.com/search?')!==false,'Uncurated issuer gets discovery search, not a fabricated portal');
rejected(fn()=>ResearchEvidence::suggestion('UNKNOWN:FAKE'),'Unknown issuer accepted by evidence helper');
if(class_exists(DOMDocument::class)){
    $evidenceTransport=new class implements \Quint\Automation\Transport {
        public string $requested='';
        public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{
            $this->requested=$url;
            return '<html><body><a href="/investors/reports/annual-report-2025.pdf">Annual Report 2025</a><a href="quarterly-results-2026-03-20.html">Quarterly Results 2026</a><a href="https://evil.example/annual-report.pdf">Annual Report external</a><a href="javascript:alert(1)">Annual Report unsafe</a></body></html>';
        }
    };
    $documents=ResearchEvidence::findDocuments('EURONEXT:ASML',$evidenceTransport);
    verify($evidenceTransport->requested==='https://www.investor.asml.com/','Evidence finder uses only curated official portal');
    verify(count($documents)===2&&strpos($documents[0]['url'],'https://www.investor.asml.com/')===0&&strpos($documents[1]['url'],'https://www.investor.asml.com/')===0,'Evidence finder keeps only same-origin HTTPS report links');
    verify($documents[1]['date']==='2026-03-20','Evidence finder extracts only explicit ISO publication dates');
    verify(!in_array('https://evil.example/annual-report.pdf',array_column($documents,'url'),true),'Evidence finder rejects external document hosts');
}
$root=$records->save('menus',0,['record_key'=>'main','enabled'=>'1','sort_order'=>'10','data'=>['location'=>'header','parent'=>''],'t'=>localized(['url'=>'/'])]);
$child=$records->save('menus',0,['record_key'=>'sub','enabled'=>'1','sort_order'=>'20','data'=>['location'=>'header','parent'=>'main'],'t'=>localized(['url'=>'/policy-en'])]);
rejected(fn()=>$records->save('menus',$root,['record_key'=>'main','enabled'=>'1','data'=>['location'=>'header','parent'=>'sub'],'t'=>localized(['url'=>'/'])]),'Menu cycle accepted');
rejected(fn()=>$records->delete('menus',$root),'Parent with child deleted');
$records->delete('menus',$child);$records->delete('menus',$root);
$category=$records->save('categories',0,['record_key'=>'markets','enabled'=>'1','t'=>localized(['body'=>'Market news'])]);
$rss=['record_key'=>'feed-one','enabled'=>'1','data'=>['url'=>'https://example.test/feed','language'=>'en','category'=>'markets','rights'=>'1'],'t'=>localized([])];
$feed=$records->save('rss',0,$rss);
$bad=$rss;$bad['record_key']='bad-feed';$bad['data']['rights']='0';rejected(fn()=>$records->save('rss',0,$bad),'Unlicensed feed enabled');
$bad=$rss;$bad['record_key']='no-article-scope';$bad['data']['article_rights']='1';rejected(fn()=>$records->save('rss',0,$bad),'Article fetch without scope enabled');
$bad=$rss;$bad['record_key']='bad-article-scope';$bad['data']['article_rights']='1';$bad['data']['article_scope']='https://publisher.example/news/?token=x';rejected(fn()=>$records->save('rss',0,$bad),'Article scope with query enabled');
$bad=$rss;$bad['record_key']='bad-url';$bad['data']['url']='file:///etc/passwd';rejected(fn()=>$records->save('rss',0,$bad),'Unsafe feed URL');
rejected(fn()=>$records->delete('categories',$category),'Referenced category removed');
$newsT=localized(['title'=>'Fixture central bank releases its updated economic projections and discusses household lending conditions in the coming quarter and beyond','body'=>'Permitted summary','slug'=>'market-update','seo_title'=>'Market update','seo_description'=>'Summary']);
$news=$records->save('news',0,['record_key'=>'article-one','enabled'=>'1','data'=>['category'=>'markets','source'=>'Test publisher','source_url'=>'https://example.test/article','published_at'=>'2026-01-02 12:00:00'],'t'=>$newsT]);
verify(count($records->get('news',$news)['translations'])===4,'News translation persistence');
$strings=$records->save('strings',0,['record_key'=>'nav.contact','enabled'=>'1','t'=>localized(['body'=>'Contact label'])]);
verify((new Strings($db))->get('nl','nav.contact')==='Contact label','Core localized string synchronization');
$records->delete('strings',$strings);
verify((new Strings($db))->get('nl','nav.contact')===null,'Deleted string synchronization');
$settings=new Settings($db);
verify(!array_key_exists('daily_limit',$settings->get('news-settings')),'No daily article limit');
rejected(fn()=>$settings->save('translation',['enabled'=>'1','region'=>'westeurope','api_key'=>'test-key','monthly_limit'=>'2000001']),'Paid translation quota allowed');
$settings->save('translation',['enabled'=>'1','region'=>'westeurope','api_key'=>'test-secret-abc','monthly_limit'=>'2000000']);
verify($settings->get('translation')['api_key']==='configured','Secret masked');
verify($settings->get('translation',true)['api_key']==='test-secret-abc','Encrypted secret round trip');
$raw=$db->query("SELECT setting_value FROM settings WHERE setting_key='translation.api_key'")->fetchColumn();
verify($raw!=='test-secret-abc'&&strpos($raw,'test-secret-abc')===false,'Secret stored plaintext');
$settings->save('translation',['enabled'=>'1','region'=>'westeurope','api_key'=>'','monthly_limit'=>'1000000']);
verify($settings->get('translation',true)['api_key']==='test-secret-abc','Blank input erased secret');
$settings->save('translation',['enabled'=>'0','region'=>'westeurope','api_key'=>'','monthly_limit'=>'1000000'],['api_key'=>'1']);
verify($settings->get('translation',true)['api_key']==='','Secret not cleared');
rejected(fn()=>$settings->save('market-settings',['enabled'=>'1','provider'=>'test','license_confirmed'=>'0','refresh_minutes'=>'15']),'Unlicensed market data enabled');
$settings->save('appearance',['navy'=>'#102030']);
verify($settings->get('appearance')['navy']==='#102030','Appearance persistence');
$roles=new Roles($db);$accounts=new Accounts($db);
$role=$roles->save(0,['name'=>'support','grants'=>['inquiries.manage']]);
rejected(fn()=>$roles->save(0,['name'=>'elevated','grants'=>['users.manage']]),'Privilege escalation allowed');
$uid=$accounts->save(0,['email'=>'support@example.test','role_id'=>(string)$role,'active'=>'1','password'=>'support-test-password']);
$user=$db->query('SELECT * FROM administrators WHERE id='.$uid)->fetch();
$_SESSION=['uid'=>$uid,'fingerprint'=>Auth::fingerprint($user)];
$auth=new Auth($db);
verify($auth->can('inquiries.manage')&&!$auth->can('users.manage')&&!$auth->can('settings.manage'),'Custom role isolation');
$session=$_SESSION;$_SESSION=['uid'=>(int)$admin['id'],'fingerprint'=>Auth::fingerprint($admin)];
rejected(fn()=>$accounts->save((int)$admin['id'],['email'=>$admin['email'],'role_id'=>(string)$role,'active'=>'1','password'=>'']),'Self-demotion permitted');
$accounts->save($uid,['email'=>'support@example.test','role_id'=>(string)$role,'active'=>'1','password'=>'new-support-password']);
$_SESSION=$session;verify(!$auth->can('inquiries.manage'),'Password reset did not revoke session');
$_SESSION=['uid'=>(int)$admin['id'],'fingerprint'=>Auth::fingerprint($admin)];
rejected(fn()=>$roles->delete($role),'Assigned role deleted');
$accounts->delete($uid);$roles->delete($role);
$q=$db->prepare('INSERT INTO inquiries(kind,locale,name,email,phone,country,message) VALUES (?,?,?,?,?,?,?)');
$q->execute(['callback','nl','Test callback','test@example.test','12345','BE','Test message']);$inquiry=(int)$db->lastInsertId();
$inquiries=new Inquiries($db);
rejected(fn()=>$inquiries->change('contact',$inquiry,'save','resolved'),'Cross-kind inquiry changed');
$inquiries->change('callback',$inquiry,'save','resolved');
verify($inquiries->get('callback',$inquiry)['status']==='resolved','Inquiry status failed');
$inquiries->change('callback',$inquiry,'delete','');verify($inquiries->get('callback',$inquiry)===null,'Inquiry deletion failed');
$q->execute(['contact','fr','Test contact','contact@example.test','','FR','<script>literal</script>']);
$q->execute(['callback','nl','Test callback','','12345','BE','Test message']);
$template=$records->save('templates',0,['record_key'=>'contact-notification','enabled'=>'1','t'=>localized(['title'=>'Message {{name}}','body'=>'Hello {{name}}'])]);
verify(Mail::template($db,'contact-notification','fr',['name'=>'Alex'])===['Message Alex','Hello Alex'],'Email template substitution');
verify(strpos(Mail::message('sender@example.test','Test','recipient@example.test','Subject','Text'),'Content-Transfer-Encoding: base64')!==false,'Mail formatting');
rejected(fn()=>Mail::message('sender@example.test','Test','recipient@example.test',"Subject\r\nBcc: attacker@example.test",'Text'),'Mail header injection accepted');
verify((int)$db->query('SELECT COUNT(*) FROM audit_log')->fetchColumn()>10,'Audit entries missing');
verify(!(int)$db->query("SELECT COUNT(*) FROM audit_log WHERE resource_id LIKE '%test-secret%'")->fetchColumn(),'Audit leaked secret');
foreach(['blocks','header','footer','legal','form-labels','markets'] as $section){
    $common=$section==='markets'?['symbol'=>'TEST','kind'=>'index','region'=>'hero']:($section==='blocks'?['region'=>'hero']:[]);
    $item=$records->save($section,0,['record_key'=>'coverage-'.$section,'enabled'=>'1','data'=>$common,'t'=>localized([])]);
    $saved=$records->get($section,$item);
    verify(count($saved['translations'])===4 && (int)$saved['enabled']===1,'Record create '.$section);
    $records->save($section,$item,['record_key'=>'coverage-'.$section,'enabled'=>'0','data'=>$common,'t'=>localized(['title'=>'Updated'])]);
    verify((int)$records->get($section,$item)['enabled']===0,'Record update '.$section);
    $records->delete($section,$item);
    verify($records->get($section,$item)===null,'Record delete '.$section);
}
verify(\Quint\Admin\Validation::url('/assets/logo.png',true)==='/assets/logo.png','Local image URL');
rejected(fn()=>\Quint\Admin\Validation::url('/assets/../storage/key',true),'Traversal URL accepted');
rejected(fn()=>$roles->save(0,['name'=>'nested','grants'=>[['content.manage']]]),'Nested grant accepted');
$settings->save('identity',['logo'=>'/assets/logo.png','brand'=>'Test brand']);
$settings->save('identity',['phone'=>'12345']);
verify($settings->get('identity')['brand']==='Test brand','Partial save reset settings');
echo "Admin service assertions passed\n";
