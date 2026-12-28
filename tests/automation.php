<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
use Quint\Core\Database;
use Quint\Core\Storage;
use Quint\Admin\Settings;
use Quint\Admin\Records;
use Quint\Automation\{HttpClient,Transport,FeedParser,Quota,AzureTranslator,MyMemoryTranslator,NewsJob,NewsImporter,NewsRunner,MarketProvider,MarketJob,Setup,NewsQuality,ArticleExcerpt,ParallelTransport,FinanceFilter,SourceRotation,SourceCatalog,SourceHealth,SourceLicense};
use Quint\Content\SiteData;
use Quint\Jobs\Notifications;
function ok(bool $value,string $message):void{if(!$value){throw new RuntimeException($message);}}
function fails(callable $fn,string $message):void{try{$fn();}catch(RuntimeException|InvalidArgumentException $e){return;}throw new RuntimeException($message);}
$db=Database::connect(Storage::config());$settings=new Settings($db);
foreach(['127.0.0.1','10.0.0.1','169.254.169.254','100.64.0.1','192.168.0.1','224.0.0.1','::1'] as $ip){ok(!HttpClient::publicIp($ip),'Blocked IP '.$ip);}
ok(HttpClient::publicIp('8.8.8.8'),'Public IP');
foreach(['http://example.test','https://127.0.0.1/','https://example.test:8443/','https://user@example.test/','https://localhost/'] as $url){fails(fn()=>HttpClient::host($url),'Unsafe URL accepted');}
fails(fn()=>FeedParser::parse('<html><body>Access denied</body></html>'),'HTML accepted as RSS');
fails(fn()=>FeedParser::parse('<rss/>'),'Malformed RSS without channel accepted');
foreach([[403,0,'http_status'],[429,0,'http_status'],[302,0,'redirect_blocked'],[0,28,'timeout'],[0,60,'tls_failed']] as [$status,$curl,$kind]){
    $d=SourceHealth::diagnostic(new \Quint\Automation\HttpFailure($status,$curl));ok($d===['code'=>$kind,'http'=>$status,'curl'=>$curl],'Safe diagnostic '.$kind);
}
ok(SourceHealth::diagnostic(new RuntimeException('private secret'))['code']==='feed_failed','No raw diagnostic leakage');
fails(fn()=>FeedParser::parse('<!DOCTYPE rss [<!ENTITY ext SYSTEM "file:///etc/passwd">]><rss>&ext;</rss>'),'XXE accepted');
fails(fn()=>FeedParser::parse("\0<rss/>"),'Binary XML accepted');
$date=gmdate('D, d M Y H:i:s',time()-3600).' GMT';
$xml='<rss version="2.0"><channel>';
for($i=1;$i<=7;$i++){$xml.='<item><title>Fixture article '.$i.'</title><link>https://example.test/story-'.$i.'?utm_source=test</link><description><![CDATA[<b>Permitted fixture summary '.$i.' explains how the central bank reviewed lending conditions and published updated economic projections for the coming quarter.</b>]]></description><pubDate>'.$date.'</pubDate></item>';}
$xml.='</channel></rss>';
ok(count(FeedParser::parse($xml))===7,'RSS parsed');
$thin='<rss><channel><item><title>Repeated headline</title><link>https://example.test/thin</link><description>Repeated headline</description><pubDate>'.$date.'</pubDate></item></channel></rss>';
ok(FeedParser::parse($thin)[0]['summary']==='','Repeated headline flagged for enrichment or skip');
$rich=str_replace('<description>Repeated headline</description>','<description>Repeated headline</description><content:encoded xmlns:content="urn:content"><![CDATA[The central bank announced a new economic projection following its review of credit conditions, employment and consumer prices.]]></content:encoded>',$thin);
ok(NewsQuality::meaningful('Repeated headline',FeedParser::parse($rich)[0]['summary']),'Rich feed content preferred');
ok(!NewsQuality::meaningful('Same headline','Same headline!'),'Duplicate punctuation rejected');
fails(fn()=>(new HttpClient())->requestBatch(array_fill(0,4,'https://example.test')),'Unbounded batch accepted');
fails(fn()=>(new HttpClient())->requestBatch(['https://127.0.0.1/']),'Parallel transport allowed private IP');
fails(fn()=>(new HttpClient(microtime(true)-1))->requestBatch(['https://example.test/']),'Parallel budget not enforced');
ok(!NewsQuality::meaningful('Headline','A tiny body.'),'Thin body rejected');
ok(mb_strlen(NewsQuality::headline(str_repeat('meaningful headline ',15)),'UTF-8')<=110,'Headline display bound');
ok(ArticleExcerpt::allowed('https://www.federalreserve.gov/newsevents/pressreleases/','https://www.federalreserve.gov/newsevents/pressreleases/monetary20260101a.htm'),'Official article path');
ok(!ArticleExcerpt::allowed('https://example.test/feed','https://www.federalreserve.gov/newsevents/pressreleases/monetary20260101a.htm'),'Cross-source fetch rejected');
ok(!ArticleExcerpt::allowed('https://www.federalreserve.gov/newsevents/pressreleases/','https://www.federalreserve.gov/newsevents/pressreleases/files/test.pdf'),'Non-HTML fetch rejected');
ok(ArticleExcerpt::allowed('https://publisher.example/news/','https://publisher.example/news/central-bank-2026'),'Generic publisher HTML allowed');
foreach(['https://evil.example/news/story','https://publisher.example.evil.example/news/story','https://publisher.example/newsroom/story','https://publisher.example/news/../private','https://publisher.example/news/%2e%2e/private','https://publisher.example/news/file.pdf','https://publisher.example:8443/news/story','http://publisher.example/news/story','https://user@publisher.example/news/story'] as $url){ok(!ArticleExcerpt::allowed('https://publisher.example/news/',$url),'Unsafe/out-of-scope article accepted: '.$url);}
ok(!ArticleExcerpt::allowed('','https://publisher.example/news/story'),'Legacy blank scope must not authorize');
ok(FinanceFilter::matches('Central bank decision','')&&FinanceFilter::matches('La banque centrale','')&&FinanceFilter::matches('Die Geldpolitik','')&&FinanceFilter::matches('De centrale bank',''),'Four-language finance topics');
ok(!FinanceFilter::matches('Football match','The home team won after scoring two goals in the final minutes of a thrilling match.'),'Unrelated news accepted');
$rotation=[];for($i=1;$i<=25;$i++){$rotation[]=['id'=>$i,'today'=>$i===24?1:0];}
$ordered=SourceRotation::order($rotation,22);ok(count($ordered)===25&&array_column(array_slice($ordered,0,3),'id')===[23,25,1]&&end($ordered)['id']===24,'Unbounded source rotation and daily diversity');
if(class_exists(DOMDocument::class)){
    $ex=ArticleExcerpt::extract('<p>Outside article navigation must never be copied into the article content or shown to the reader.</p><div id="article"><p>Repeated headline</p><p>The central bank announced a new economic projection following its review of credit conditions, employment and consumer prices.</p></div>','Repeated headline');
    ok(NewsQuality::meaningful('Repeated headline',$ex)&&!str_contains($ex,'Outside article'),'Extract only official article paragraphs');
    $ex=ArticleExcerpt::extract('<main><nav><p>Outside navigation should never become part of the excerpt even when its paragraph contains sufficient text.</p></nav><article><header><p>Header boilerplate must never appear in the public summary of this financial news item.</p></header><p>The central bank published its monetary policy decision and revised economic growth forecasts following the latest meeting.</p><aside><p>Related information from an entirely unrelated article must never become part of this excerpt.</p></aside></article></main>','Bank decision');
    ok(NewsQuality::meaningful('Bank decision',$ex)&&!str_contains($ex,'boilerplate')&&!str_contains($ex,'navigation')&&!str_contains($ex,'Related information'),'Semantic HTML and boilerplate exclusion');
    ok(ArticleExcerpt::extract('<body><p>This unrelated page has plenty of text about banking and investments but no semantic article container whatsoever.</p></body>','Unrelated')==='','No unrestricted body fallback');
    ok(ArticleExcerpt::extract('<article><meta itemprop="isAccessibleForFree" content="false"><p>The central bank published its monetary policy decision and revised economic growth forecasts following the latest meeting.</p></article>','Bank decision')==='','Explicit paywall excluded');
}
$atom='<feed xmlns="http://www.w3.org/2005/Atom"><entry><title>Atom fixture</title><link href="https://example.test/atom"/><summary>Permitted summary describes how the central bank assessed employment trends and issued its updated policy projections for the next quarter.</summary><updated>'.gmdate('c',time()-3600).'</updated></entry></feed>';
ok(count(FeedParser::parse($atom))===1,'Atom parsed');
$rdf='<rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#" xmlns:dc="http://purl.org/dc/elements/1.1/"><channel/><item><title>Beursgenoteerd bedrijf</title><link>https://example.test/rdf</link><description>De aandelen van het bedrijf stegen nadat de nieuwe kwartaalcijfers en resultaten aan de beleggers werden bekendgemaakt.</description><dc:date>'.gmdate('c',time()-3600).'</dc:date></item></rdf:RDF>';
ok(count(FeedParser::parse($rdf))===1,'RSS 1.0 RDF and Dublin Core dates');
ok(FinanceFilter::matches('Ahold share buyback update','')&&FinanceFilter::matches('Résultats trimestriels','')&&FinanceFilter::matches('Kwartaalcijfers','')&&FinanceFilter::matches('Quartalsergebnisse',''),'Benelux listed issuer topics');
ok(FeedParser::fingerprint('https://example.test/story?utm_source=x&amp=1')===FeedParser::fingerprint('https://example.test/story?amp=1&utm_medium=y'),'Tracking dedup');
fails(fn()=>Quota::reserve($db,101,100),'Quota request exceeded');
Quota::reserve($db,60,100);fails(fn()=>Quota::reserve($db,41,100),'Quota cumulative exceeded');
$resource='/subscriptions/12345678-1234-1234-1234-123456789012/resourceGroups/ci/providers/Microsoft.CognitiveServices/accounts/ci';
$credentials=['enabled'=>'1','resource_id'=>$resource,'region'=>'westeurope','api_key'=>'fixture-azure-key','monthly_limit'=>'2000000'];
$settings->save('translation',$credentials);
$account=['kind'=>'TextTranslation','location'=>'westeurope','sku'=>['name'=>'F0']];
AzureTranslator::verifyResource($account,['key1'=>'fixture-azure-key'],$credentials);
$paid=$account;$paid['sku']['name']='S1';
fails(fn()=>AzureTranslator::verifyResource($paid,['key1'=>'fixture-azure-key'],$credentials),'Paid SKU accepted');
fails(fn()=>AzureTranslator::verifyResource($account,['key1'=>'other'],$credentials),'Mismatched key accepted');
putenv('QUINT_AZURE_TENANT_ID=12345678-1234-1234-1234-123456789012');
putenv('QUINT_AZURE_CLIENT_ID=12345678-1234-1234-1234-123456789012');
putenv('QUINT_AZURE_CLIENT_SECRET=fixture-only');
$transport=new class($xml,$account) implements Transport {
    public int $translations=0;public int $marketCalls=0;public bool $paid=false;public bool $failMarket=false;
    private string $xml;private array $account;
    public function __construct(string $xml,array $account){$this->xml=$xml;$this->account=$account;}
    public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{
        $host=parse_url($url,PHP_URL_HOST);
        if($host==='example.test'){return $this->xml;}
        if($host==='login.microsoftonline.com'){return json_encode(['access_token'=>'fixture-token']);}
        if($host==='management.azure.com'){
            if(strpos($url,'/listKeys?')!==false){return json_encode(['key1'=>'fixture-azure-key']);}
            $a=$this->account;if($this->paid){$a['sku']['name']='S1';}return json_encode($a);
        }
        if($host==='api.cognitive.microsofttranslator.com'){
            $this->translations++;$result=[];
            foreach(json_decode($body,true) as $input){
                $ts=[];foreach(['fr','de','nl'] as $l){$ts[]=['to'=>$l,'text'=>$l.' '.$input['Text']];}$result[]=['translations'=>$ts];
            }
            return json_encode($result);
        }
        if($host==='api.twelvedata.com'){
            $this->marketCalls++;if($this->failMarket){throw new RuntimeException('fixture failure');}
            parse_str(parse_url($url,PHP_URL_QUERY),$q);
            return json_encode(['status'=>'ok','meta'=>['symbol'=>$q['symbol'],'currency'=>'USD'],'values'=>[['datetime'=>gmdate('Y-m-d H:i:s',time()-7200),'close'=>'102'],['datetime'=>gmdate('Y-m-d H:i:s',time()-10800),'close'=>'100']]]);
        }
        throw new RuntimeException('Unexpected endpoint');
    }
};
$translator=new AzureTranslator($db,$settings->get('translation',true),$transport);
$transport->paid=true;fails(fn()=>$translator->translate('en','Title','Summary'),'Paid resource translated');ok($transport->translations===0,'Paid resource used');
$transport->paid=false;
$settings->save('news-settings',['enabled'=>'1','auto_publish'=>'1','daily_limit'=>'5']);
NewsJob::run($db,$transport);$importer=new NewsImporter($db);
ok($importer->countToday()===7&&$transport->translations===42,'All seven eligible imports exceed the obsolete five-article limit');
NewsJob::run($db,$transport);ok($transport->translations===42,'Duplicate imports translated again');
$row=$db->query('SELECT record_id,source_id FROM rss_imports LIMIT 1')->fetch();
$record=(new Records($db))->get('news',(int)$row['record_id']);
ok(count($record['translations'])===4&&(int)$record['enabled']===1,'Four translated languages');
ok(strpos($record['payload']['source_url'],'https://example.test/')===0,'Original source retained');
$sourceId=(int)$row['source_id'];$db->exec('UPDATE admin_records SET enabled=0 WHERE id='.$sourceId);
ok(!in_array((int)$row['record_id'],array_column((new SiteData($db,'en'))->news(),'id'),true),'Revoked feed content still visible');
$db->exec('UPDATE admin_records SET enabled=1 WHERE id='.$sourceId);
(new Records($db))->delete('news',(int)$row['record_id']);
ok($importer->countToday()===6,'Deleted import excluded from stored count');
$quota=\Quint\Automation\NewsDailyQuota::stats($db);
ok($quota['deleted']===1&&$quota['total']===7&&!isset($quota['remaining']),'Deleted import counted separately');
ok((int)$db->query('SELECT COUNT(*) FROM rss_imports WHERE record_id IS NULL')->fetchColumn()===1,'Deleted fingerprint retained for deduplication');
ok($importer->known(['url'=>$record['payload']['source_url'],'title'=>$record['translations']['en']['title']]),'Deleted article still blocked by duplicate history');
$settings->save('translation',['enabled'=>'1','provider'=>'mymemory','mymemory_email'=>'']);
ok(MyMemoryTranslator::dailyLimit($settings->get('translation'))===5000,'Anonymous MyMemory cap');
$parts=MyMemoryTranslator::segments(str_repeat('économie ',100));
ok(count($parts)>1&&max(array_map('strlen',$parts))<=500&&implode(' ',$parts)===trim(str_repeat('économie ',100)),'UTF-8 segment limits and content');
$mmXml=str_replace(['Fixture article 6','Fixture article 7','story-6','story-7'],['MyMemory article 6','MyMemory article 7','mm-story-6','mm-story-7'],$xml);
$mm=new class($mmXml) implements ParallelTransport {
    public int $calls=0;public array $batches=[];public bool $reject=false;public bool $quotaFinished=false;public string $email='';private string $xml;
    public function __construct(string $xml){$this->xml=$xml;}
    public function requestBatch(array $urls):array{$this->batches[]=count($urls);ok(count($urls)<=3,'Bounded translation batch');return array_map(fn(string $url):string=>$this->request($url),$urls);}
    public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{
        if(parse_url($url,PHP_URL_HOST)==='example.test'){return $this->xml;}
        ok(parse_url($url,PHP_URL_HOST)==='api.mymemory.translated.net'&&parse_url($url,PHP_URL_PATH)==='/get'&&$body===null,'MyMemory GET only');
        parse_str((string)parse_url($url,PHP_URL_QUERY),$q);
        ok(strlen($q['q'])<=500&&preg_match('//u',$q['q'])===1&&($q['mt']??'')==='1','MyMemory segment contract');
        ok(($q['de']??'')===$this->email,'MyMemory email routing');
        $this->calls++;
        if($this->quotaFinished){return json_encode(['responseStatus'=>403,'quotaFinished'=>true]);}
        return json_encode($this->reject?['responseStatus'=>403,'responseData'=>['translatedText'=>'MYMEMORY WARNING']]:['responseStatus'=>200,'responseData'=>['translatedText'=>explode('|',$q['langpair'])[1].' '.$q['q']]]);
    }
};
$mt=new MyMemoryTranslator($db,$settings->get('translation',true),$mm);
$translated=$mt->translate('en','Fixture title','Fixture summary.');
ok(count($translated)===4&&$translated['en']['body']==='Fixture summary.'&&$translated['fr']['title']==='fr Fixture title','Four MyMemory languages and source preservation');
$used=MyMemoryTranslator::usage($db);ok($used===3*(strlen('Fixture title')+strlen('Fixture summary.'))&&$mm->calls===6&&$mm->batches===[3,3],'MyMemory quota accounting and parallel groups');
$before=$mm->calls;fails(fn()=>$mt->translate('en',str_repeat('x',1700),'Summary'),'Over-quota request accepted');
ok($mm->calls===$before&&MyMemoryTranslator::usage($db)===$used,'Quota rejected before network');
$mm->reject=true;fails(fn()=>$mt->translate('en','Title','Summary'),'Provider failure accepted');
ok(MyMemoryTranslator::usage($db)>$used,'Failed attempt quota not refunded');$mm->reject=false;
$mm->quotaFinished=true;$before=$mm->calls;fails(fn()=>$mt->translatePart('en','fr','Quota test'),'Provider quota-finished accepted');
$mm->quotaFinished=false;fails(fn()=>$mt->translatePart('en','fr','Quota test'),'Provider quota hold bypassed');
ok($mm->calls===$before+1,'Explicit provider quota avoids repeated network calls');
$db->prepare('DELETE FROM settings WHERE setting_key=?')->execute(['mymemory-provider-quota.'.gmdate('Y-m-d')]);
$mm->email='operator@example.test';$settings->save('translation',['mymemory_email'=>$mm->email]);
ok(MyMemoryTranslator::dailyLimit($settings->get('translation'))===50000,'Contact email cap');
$db->exec("UPDATE rss_imports SET imported_day=UTC_DATE()-INTERVAL 1 DAY");
NewsJob::run($db,$mm);
ok($importer->countToday()===2,'MyMemory imports only remaining unique articles');
$latest=$db->query('SELECT record_id FROM rss_imports ORDER BY imported_day DESC,record_id DESC LIMIT 1')->fetchColumn();
$record=(new Records($db))->get('news',(int)$latest);
ok(count($record['translations'])===4&&(int)$record['enabled']===1&&str_starts_with($record['translations']['de']['title'],'de '),'MyMemory publication end to end');
$before=$mm->calls;NewsJob::run($db,$mm);ok($mm->calls===$before,'MyMemory duplicate prevention');
$runnerTransport=new class($mm,$xml) implements Transport{
    private Transport $mm;private string $xml;public bool $alternate=false;
    public function __construct(Transport $mm,string $xml){$this->mm=$mm;$this->xml=$xml;}
    public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{
        if(parse_url($url,PHP_URL_HOST)==='example.test'){
            $prefix=$this->alternate?'Second runner ':'Runner ';
            return str_replace(['Fixture article','story-'],[$prefix.'article',str_replace(' ','-',strtolower($prefix)).'story-'],$this->xml);
        }
        return $this->mm->request($url,$headers,$body,$maxBytes);
    }
};
$settings->save('news-settings',['visitor_scheduler'=>'1']);Setup::sync($db);
$db->exec("UPDATE scheduled_jobs SET next_run=UTC_TIMESTAMP()+INTERVAL 1 DAY WHERE job_key='rss.import'");
ok(NewsRunner::visitor($db,$runnerTransport)==='not_due','Visitor must respect future schedule');
$other=Database::connect(Storage::config());
$lock='quint-job-'.substr(hash('sha256',$db->query('SELECT DATABASE()')->fetchColumn().':rss.import'),0,40);
$q=$other->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);ok((int)$q->fetchColumn()===1,'Independent connection lock acquired');
$before=$mm->calls;
ok(NewsRunner::manual($db,$runnerTransport)==='busy'&&$mm->calls===$before,'Manual cannot overlap CLI lock');
$db->exec("UPDATE scheduled_jobs SET next_run=UTC_TIMESTAMP() WHERE job_key='rss.import'");
ok(NewsRunner::visitor($db,$runnerTransport)==='busy'&&$mm->calls===$before,'Visitor cannot overlap CLI lock');
$q=$other->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);$q->fetchColumn();
$db->exec("UPDATE scheduled_jobs SET next_run=UTC_TIMESTAMP()+INTERVAL 1 DAY WHERE job_key='rss.import'");
ok(NewsRunner::manual($db,$runnerTransport)==='success'&&$importer->countToday()===9,'Manual bypasses schedule with no daily cap');
ok(NewsRunner::manual($db,$runnerTransport)==='success','Immediate manual rerun has no cooldown');
ok(!NewsRunner::visitorDue($db),'Automatic visitor still respects scheduled interval');
$db->exec("UPDATE rss_imports SET imported_day=UTC_DATE()-INTERVAL 1 DAY");
$db->exec("UPDATE scheduled_jobs SET next_run=UTC_TIMESTAMP() WHERE job_key='rss.import'");
ok(NewsRunner::visitor($db,$runnerTransport)==='success'&&$importer->countToday()===0,'Due visitor does not reimport duplicates');
ok(NewsRunner::visitor($db,$runnerTransport)==='not_due','Visitor respects advanced schedule');
$runnerTransport->alternate=true;$mm->reject=true;
$db->exec("UPDATE scheduled_jobs SET next_run=UTC_TIMESTAMP() WHERE job_key='rss.import'");
ok(NewsRunner::visitor($db,$runnerTransport)==='failed'&&$importer->countToday()===0,'Failed visitor does not publish incomplete translation');
ok((int)$db->query("SELECT COUNT(*) FROM scheduled_jobs WHERE job_key='rss.import' AND last_status='failed' AND next_run>UTC_TIMESTAMP()")->fetchColumn()===1,'Failure backoff persisted');
ok(NewsRunner::manual($db,$runnerTransport)==='failed','Immediate manual retry after failure actually runs');
$mm->reject=false;
ok(NewsRunner::manual($db,$runnerTransport)==='success'&&$importer->countToday()===7,'Immediate successful retry resumes failed draft and imports all new items');
$settings->save('news-settings',['visitor_scheduler'=>'0']);
$db->exec("UPDATE scheduled_jobs SET next_run=UTC_TIMESTAMP() WHERE job_key='rss.import'");
ok(NewsRunner::visitor($db,$runnerTransport)==='not_due','Disabled visitor mode cannot execute');
ok((int)$db->query("SELECT COUNT(*) FROM job_runs WHERE job_key='rss.import' AND status='success'")->fetchColumn()>=2,'Manual and visitor runs recorded');
fails(fn()=>(new HttpClient(microtime(true)-1))->request('https://example.test'),'Expired web budget accepted');
$badId=(int)$db->query("SELECT record_id FROM rss_imports WHERE record_id IS NOT NULL LIMIT 1")->fetchColumn();
$q=$db->prepare("SELECT payload FROM admin_record_translations WHERE record_id=? AND locale='en'");$q->execute([$badId]);$original=$q->fetchColumn();$bad=json_decode($original,true);$bad['body']=$bad['title'];
$q=$db->prepare("UPDATE admin_record_translations SET payload=? WHERE record_id=? AND locale='en'");$q->execute([json_encode($bad),$badId]);
ok(!in_array($badId,array_column((new SiteData($db,'fr'))->news(),'id'),true),'Low-quality imported story hidden in every locale before review');
$beforeCount=(int)$db->query('SELECT COUNT(*) FROM rss_imports')->fetchColumn();
ok(NewsQuality::review($db)===1,'Low-quality imported story moved to draft');
ok((int)(new Records($db))->get('news',$badId)['enabled']===0,'Review preserves editable draft');
ok((int)$db->query('SELECT COUNT(*) FROM rss_imports')->fetchColumn()===$beforeCount,'Review preserves dedup and daily accounting');
ok(NewsQuality::review($db)===0,'Review idempotent');
// Reproduce a web deadline after one complete article and one segment of the next.
$slice=new class($mm,$xml) implements Transport{
    public int $calls=0;
    public bool $stall=false;
    public function __construct(private Transport $mm,private string $xml){}
    public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{
        if($this->stall){throw new RuntimeException('web_time_budget');}
        if(parse_url($url,PHP_URL_HOST)==='example.test'){
            return str_replace(['Fixture article','story-'],['Deadline article','deadline-story-'],$this->xml);
        }
        if(++$this->calls===8){throw new RuntimeException('web_time_budget');}
        return $this->mm->request($url,$headers,$body,$maxBytes);
    }
};
$startCount=$importer->countToday();$startCalls=$mm->calls;
ok(NewsRunner::manual($db,$slice)==='continuing'&&$importer->countToday()===$startCount+1,'One article saved before timeout');
ok(count((new \Quint\Automation\NewsDrafts($db))->pending())===1,'Interrupted second article retained');
ok(NewsRunner::manual($db,$slice)==='success'&&$importer->countToday()===$startCount+7,'Remaining six articles resumed');
ok($mm->calls===$startCalls+42,'Only missing translations requested across slices');
$slice->stall=true;
ok(NewsRunner::manual($db,$slice)==='time_limit','No progress must not automatically loop');
echo "News deadline recovery passed: one plus six, no duplicate calls, stall stopped\n";
// Exhausted MyMemory capacity leaves a durable original and completed pieces; reset resumes without repeating them.
$records=new Records($db);
$pendingNames=array_fill_keys(\Quint\Core\Locale::ALL,['title'=>'Quota fixture']);
$pendingId=$records->save('rss',0,['record_key'=>'quota-resume','enabled'=>'1','data'=>['url'=>'https://quota.example/feed','language'=>'en','category'=>'markets','rights'=>'1'],'t'=>$pendingNames]);
$mixed=new class implements Transport{
    public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{
        if(parse_url($url,PHP_URL_HOST)==='quota.example'){throw new RuntimeException('dns_failed');}
        return '<rss><channel/></rss>';
    }
};
ok(NewsRunner::manual($db,$mixed)==='partial','One unavailable feed must not fail a healthy scan');
$db->exec("UPDATE admin_records SET enabled=0 WHERE section='rss' AND id<>".$pendingId);
ok(NewsRunner::manual($db,$mixed,$why)==='failed'&&$why==='feed_failed','All feeds unavailable must remain a failure');
$quotaXml='<rss><channel><item><title>Quota financial story</title><link>https://quota.example/story</link><description>The central bank published new economic projections and discussed investment conditions after reviewing the latest financial results.</description><pubDate>'.$date.'</pubDate></item></channel></rss>';
$qt=new class($mm,$quotaXml) implements Transport{
    public bool $empty=false;
    public function __construct(private Transport $mm,private string $xml){}
    public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{
        if(parse_url($url,PHP_URL_HOST)==='quota.example'){return $this->empty?'<rss><channel/></rss>':$this->xml;}
        return $this->mm->request($url,$headers,$body,$maxBytes);
    }
};
$key='mymemory-usage.'.gmdate('Y-m-d');$saved=MyMemoryTranslator::usage($db);$q=$db->prepare("UPDATE settings SET setting_value=? WHERE setting_key=?");$q->execute([(string)(50000-strlen('Quota financial story')),$key]);
$before=$mm->calls;NewsJob::run($db,$qt);
$drafts=new \Quint\Automation\NewsDrafts($db);$pending=$drafts->pending();
ok(count($pending)===1&&$mm->calls===$before+1,'Quota exhaustion commits exactly one translated title and pending draft');
$draftId=$pending[0];$draft=$records->get('news',$draftId);
ok((int)$draft['enabled']===0&&!empty($draft['translations']['fr']['title'])&&$draft['translations']['fr']['body']==='','Partial fields stored in disabled actual news record');
foreach(\Quint\Core\Locale::ALL as $locale){ok(!in_array($draftId,array_column((new SiteData($db,$locale))->news(),'id'),true),'Pending article not public '.$locale);}
$before=$mm->calls;ok(NewsRunner::manual($db,$qt)==='quota','Quota pause must stop continuation');ok($mm->calls===$before&&$drafts->pending()===[$draftId],'Exhausted quota does not retry translated parts');
$qt->empty=true;$q->execute(['0',$key]);NewsJob::run($db,$qt);
ok($mm->calls===$before+5&&$drafts->pending()===[]&&(int)$records->get('news',$draftId)['enabled']===1,'Quota reset resumes missing five pieces and publishes same record even after RSS removal');
$completed=$records->get('news',$draftId);
foreach(\Quint\Core\Locale::ALL as $locale){ok(NewsQuality::meaningful($completed['translations'][$locale]['title'],$completed['translations'][$locale]['body']),'Resumed article complete '.$locale);}
$q->execute([(string)$saved,$key]);
$records->delete('rss',$pendingId);$db->exec("UPDATE admin_records SET enabled=1 WHERE id=".$sourceId);
// Azure F0 also checkpoints under a monthly quota; permission changes and deletion prevent retries.
$azureId=$records->save('rss',0,['record_key'=>'azure-resume','enabled'=>'1','data'=>['url'=>'https://azure-quota.example/feed','language'=>'en','category'=>'markets','rights'=>'1'],'t'=>$pendingNames]);
$source=$records->get('rss',$azureId);$item=['title'=>'Azure financial story','summary'=>'Financial analysts reviewed market conditions and published revised forecasts for investment and economic growth in the next quarter.','url'=>'https://azure-quota.example/story','published_at'=>gmdate('Y-m-d H:i:s')];
$item['available_chars']=mb_strlen($item['summary'],'UTF-8');$draft=$drafts->begin($azureId,$item,$source['payload']);$aid=(int)$draft['record_id'];
$settings->save('translation',['provider'=>'azure']);
$azure=new AzureTranslator($db,$settings->get('translation',true),$transport);
$month=gmdate('Y-m');$quotaQ=$db->prepare('SELECT reserved_chars FROM translation_usage WHERE month_key=?');$quotaQ->execute([$month]);$savedAzure=(int)$quotaQ->fetchColumn();
$setAzure=$db->prepare('UPDATE translation_usage SET reserved_chars=? WHERE month_key=?');$setAzure->execute([2000000-strlen($item['title']),$month]);
$before=$transport->translations;fails(fn()=>$drafts->resume($draft,$azure),'Azure quota did not pause');
ok($transport->translations===$before+1&&(int)$records->get('news',$aid)['enabled']===0,'Azure partial title checkpoint with no publication');
$setAzure->execute([0,$month]);$db->exec('UPDATE admin_records SET enabled=0 WHERE id='.$azureId);
ok(!$drafts->resume($drafts->get($aid),$azure)&&$transport->translations===$before+1,'Disabled source does not resume translation');
$db->exec('UPDATE admin_records SET enabled=1 WHERE id='.$azureId);
ok($drafts->resume($drafts->get($aid),$azure)&&$transport->translations===$before+6&&(int)$records->get('news',$aid)['enabled']===1,'Azure quota reset resumes remaining fields exactly once');
$item['title']='Deleted pending financial story';$item['url']='https://azure-quota.example/deleted';
$deletedDraft=$drafts->begin($azureId,$item,$source['payload']);$records->delete('news',(int)$deletedDraft['record_id']);
ok(!$drafts->resume($deletedDraft,$azure)&&$drafts->get((int)$deletedDraft['record_id'])===null&&$importer->known($item),'Deleted pending draft cannot be resurrected');
$setAzure->execute([$savedAzure,$month]);$records->delete('rss',$azureId);$settings->save('translation',['provider'=>'mymemory']);
// Independent multi-source regression; leave existing single-source and scheduler assertions intact.
$records=new Records($db);$db->exec("UPDATE rss_imports SET imported_day=UTC_DATE()-INTERVAL 1 DAY");
$catalogId=SourceCatalog::add($db,'bis');$catalog=$records->get('rss',$catalogId);
ok(count(SourceCatalog::entries())>=5&&SourceCatalog::add($db,'bis')===$catalogId,'Official catalog and idempotent add');
ok((int)$catalog['enabled']===0&&empty($catalog['payload']['rights'])&&empty($catalog['payload']['article_rights'])&&(int)$catalog['payload']['excerpt_percent']===10,'Catalog does not grant permissions');
fails(fn()=>SourceCatalog::add($db,'unknown'),'Unknown catalog entry accepted');
ok((int)$catalog['payload']['excerpt_words']===400&&strpos($catalog['payload']['license_notes'],SourceCatalog::REVIEW_DATE)!==false,'BIS policy preset with date and word cap');
foreach(\Quint\Core\Locale::ALL as $locale){ok(trim($catalog['translations'][$locale]['license_notice'])!=='','Catalog notice '.$locale);}
$grant=$catalog['payload'];$grant['license_notes']='';$grant['rights']='1';fails(fn()=>$records->save('rss',$catalogId,['record_key'=>'bis','enabled'=>'1','data'=>$grant,'t'=>$catalog['translations']]),'Catalog reused without evidence');
$sample=str_repeat('The financial market reviewed investment conditions and monetary policy projections. ',20);
$bounded=SourceLicense::excerpt(['excerpt_chars'=>200,'excerpt_words'=>15,'excerpt_percent'=>10],$sample,mb_strlen($sample,'UTF-8'));
ok(SourceLicense::words($bounded)<=15&&mb_strlen($bounded,'UTF-8')<=min(200,(int)floor(mb_strlen($sample,'UTF-8')/10)),'Combined quote limits');
ok(SourceLicense::excerpt(['excerpt_percent'=>10],$sample,0)===''&&!SourceLicense::permits(['excerpt_percent'=>10],[]),'Unknown percentage denominator rejected');
ok(count(array_unique(array_map([SourceLicense::class,'notice'],['en','fr','de','nl'])))===4,'Four-language translation notices');
$probeTransport=new class($xml) implements Transport {
    private string $xml;public bool $fail=false;public int $calls=0;
    public function __construct(string $xml){$this->xml=$xml;}
    public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{
        $this->calls++;ok(parse_url($url,PHP_URL_HOST)==='www.bis.org','Probe escaped saved origin');
        if($this->fail){throw new RuntimeException('fixture network failure');}return $this->xml;
    }
};
$probe=SourceHealth::probe($db,$catalogId,$probeTransport);
ok($probe['status']==='ok'&&$probe['items']===7&&$probe['preview']===[]&&$probeTransport->calls===1,'Disabled unlicensed catalog connection test without preview');
$probeTransport->fail=true;$probe=SourceHealth::probe($db,$catalogId,$probeTransport);
ok($probe['status']==='failed'&&SourceHealth::status($db,$catalogId,$catalog['payload'])['status']==='failed','Failed feed health persisted');
$grant['license_notes']='Fixture-only documented permission';$grant['excerpt_percent']='0';
$records->save('rss',$catalogId,['record_key'=>'bis','enabled'=>'0','data'=>$grant,'t'=>$catalog['translations']]);
ok(SourceHealth::status($db,$catalogId,$grant)['status']==='untested','Old health not reused for changed settings');
$probeTransport->fail=false;$before=$importer->countToday();$probe=SourceHealth::probe($db,$catalogId,$probeTransport);
ok($probe['status']==='ok'&&count($probe['preview'])===3&&$importer->countToday()===$before,'Licensed preview limited to three without publishing');
$custom=$records->get('rss',$catalogId);$p=$custom['payload'];$p['excerpt_chars']='180';$p['excerpt_words']='20';
$records->save('rss',$catalogId,['record_key'=>'bis','sort_order'=>'7','enabled'=>'1','data'=>$p,'t'=>$custom['translations']]);
SourceCatalog::apply($db,$catalogId);$updated=$records->get('rss',$catalogId);
ok((int)$updated['enabled']===0&&empty($updated['payload']['rights'])&&empty($updated['payload']['article_rights']),'Preset resets approvals and publication');
ok((int)$updated['sort_order']===7&&(int)$updated['payload']['excerpt_chars']===180&&(int)$updated['payload']['excerpt_words']===20&&(int)$updated['payload']['excerpt_percent']===10,'Preset preserves stricter caps and metadata');
ok(strpos($updated['payload']['license_notes'],'Fixture-only documented permission')!==false,'Preset preserves prior evidence');
SourceCatalog::apply($db,$catalogId);ok($records->get('rss',$catalogId)['payload']===$updated['payload'],'Preset idempotent');
$records->delete('rss',$catalogId);
foreach(['federal-reserve','ecb','bls','sec','afm-sector','dnb-financial-markets','ahold-delhaize','van-lanschot-kempen','la-libre-economie'] as $key){
    $preset=SourceCatalog::preset($key);ok(count($preset['notices'])===4&&strpos($preset['notes'],SourceCatalog::REVIEW_DATE)!==false,'Policy preset '.$key);
}

$names=['en'=>['title'=>'Universal source'],'fr'=>['title'=>'Universal source'],'de'=>['title'=>'Universal source'],'nl'=>['title'=>'Universal source']];
$ids=[];
foreach(['alpha','beta','gamma'] as $name){
    $ids[$name]=$records->save('rss',0,['record_key'=>'universal-'.$name,'enabled'=>'1','data'=>['url'=>'https://'.$name.'.example/feed','language'=>'en','category'=>'markets','rights'=>'1','article_rights'=>$name==='beta'?'1':'0','article_scope'=>$name==='beta'?'https://publisher.example/news/':''],'t'=>$names]);
}
$db->exec("UPDATE admin_records SET enabled=0 WHERE section='rss' AND id NOT IN (".implode(',',array_values($ids)).")");
$universal=new class($mm,$date) implements Transport{
    public array $requests=[];private Transport $mm;private string $date;
    public function __construct(Transport $mm,string $date){$this->mm=$mm;$this->date=$date;}
    public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{
        $host=parse_url($url,PHP_URL_HOST);
        if($host==='api.mymemory.translated.net'){return $this->mm->request($url,$headers,$body,$maxBytes);}
        $this->requests[]=$url;
        if($host==='publisher.example'){return '<article><p>The central bank announced new monetary policy measures after evaluating economic growth and credit conditions in the latest quarter.</p></article>';}
        if($host==='gamma.example'){
            return '<feed xmlns="http://www.w3.org/2005/Atom"><entry><title>Gamma investment outlook</title><link href="https://gamma.example/outlook"/><summary>Financial analysts reviewed market conditions and updated their investment forecasts following a change in economic policy.</summary><updated>'.gmdate('c',time()-3600).'</updated></entry></feed>';
        }
        if($host==='beta.example'){
            return '<rss><channel><item><title>Beta monetary policy</title><link>https://publisher.example/news/beta</link><description>Beta monetary policy</description><pubDate>'.$this->date.'</pubDate></item><item><title>Unauthorized enrichment</title><link>https://unapproved.example/news/story</link><description>Unauthorized enrichment</description><pubDate>'.$this->date.'</pubDate></item></channel></rss>';
        }
        ok($host==='alpha.example','Unexpected universal feed request '.$url);
        $xml='<rss><channel><item><title>Football match</title><link>https://alpha.example/sports</link><description>The home team won after scoring two goals in the final minutes of a thrilling match between local rivals.</description><pubDate>'.$this->date.'</pubDate></item>';
        for($i=1;$i<=5;$i++){$xml.='<item><title>Alpha financial story '.$i.'</title><link>https://alpha.example/story-'.$i.'</link><description>Financial analysts published updated investment forecasts and reviewed economic growth and market conditions for the coming quarter.</description><pubDate>'.$this->date.'</pubDate></item>';}
        return $xml.'</channel></rss>';
    }
};
NewsJob::run($db,$universal);
$today=$db->query("SELECT source_id,COUNT(*) AS total FROM rss_imports WHERE imported_day=UTC_DATE() GROUP BY source_id")->fetchAll(PDO::FETCH_KEY_PAIR);
ok($importer->countToday()===(class_exists(DOMDocument::class)?7:6)&&(int)($today[$ids['alpha']]??0)===5&&(int)($today[$ids['gamma']]??0)===1,'Uncapped diverse RSS/Atom sources');
ok(!in_array('https://unapproved.example/news/story',$universal->requests,true),'Unapproved article host was fetched');
$alpha=$records->get('rss',$ids['alpha']);$health=SourceHealth::status($db,$ids['alpha'],$alpha['payload']);
ok($health['status']==='ok'&&$health['origin']==='import'&&$health['last_import']!==''&&$health['today']>=3,'Importer updates source health and last success');
$q=$db->prepare('SELECT record_id FROM rss_imports WHERE source_id=? LIMIT 1');$q->execute([$ids['alpha']]);$alphaStory=(int)$q->fetchColumn();
foreach(['en','fr','de','nl'] as $locale){
    $stories=array_column((new SiteData($db,$locale))->news(),null,'id');
    ok(!empty($stories[$alphaStory]['data']['imported_excerpt']),'Imported notice flag '.$locale);
}
$data=$alpha['payload'];$data['excerpt_chars']='40';
$records->save('rss',$ids['alpha'],['record_key'=>'universal-alpha','enabled'=>'1','data'=>$data,'t'=>$names]);
ok(!in_array($alphaStory,array_column((new SiteData($db,'fr'))->news(),'id'),true),'Tighter license cap hides existing import');

ok((int)$db->query("SELECT COUNT(*) FROM automation_events WHERE component='rss' AND event_code='non_financial_skipped'")->fetchColumn()>0,'Finance filter applied before translation');
if(class_exists(DOMDocument::class)){
    ok((int)($today[$ids['beta']]??0)===1&&in_array('https://publisher.example/news/beta',$universal->requests,true),'Explicit cross-host enrichment');
    $q=$db->prepare('SELECT record_id FROM rss_imports WHERE source_id=?');$q->execute([$ids['beta']]);$enriched=(int)$q->fetchColumn();
    ok(in_array($enriched,array_column((new SiteData($db,'nl'))->news(),'id'),true),'Enriched article published in fourth language');
    $beta=$records->get('rss',$ids['beta']);$data=$beta['payload'];$data['article_rights']='0';
    $records->save('rss',$ids['beta'],['record_key'=>'universal-beta','enabled'=>'1','data'=>$data,'t'=>$names]);
    ok(!in_array($enriched,array_column((new SiteData($db,'en'))->news(),'id'),true),'Article-specific permission revocation hides enrichment');
}
$before=$mm->calls;NewsJob::run($db,$universal);ok($mm->calls===$before,'Repeat scans do not translate known items');
$gamma=$records->get('rss',$ids['gamma']);
$q=$db->prepare('SELECT record_id FROM rss_imports WHERE source_id=? AND imported_day=? AND record_id IS NOT NULL LIMIT 1');$q->execute([$ids['gamma'],gmdate('Y-m-d')]);
$deletedId=(int)$q->fetchColumn();$deletedStory=$records->get('news',$deletedId);
$records->delete('news',$deletedId);
ok($importer->countToday()===(class_exists(DOMDocument::class)?6:5)&&$importer->known(['url'=>$deletedStory['payload']['source_url'],'title'=>$deletedStory['translations']['en']['title']]),'Same-day deletion preserves duplicate history');
$replacement=['url'=>'https://gamma.example/replacement-quota-fixture','title'=>'Fresh financial market policy update','summary'=>'The financial market reviewed new monetary policy projections and investment conditions for the coming quarter.','published_at'=>gmdate('Y-m-d H:i:s')];
$replacement['available_chars']=mb_strlen($replacement['summary'],'UTF-8');$translations=[];
foreach(\Quint\Core\Locale::ALL as $locale){$translations[$locale]=['title'=>$replacement['title'],'body'=>$replacement['summary']];}
ok($importer->store($ids['gamma'],$replacement,$translations,$gamma['payload'])&&$importer->countToday()===(class_exists(DOMDocument::class)?7:6),'Unique news stored without article quota');
ok(!$importer->store($ids['gamma'],$replacement,$translations,$gamma['payload']),'Duplicate replacement blocked');
$quota=\Quint\Automation\NewsDailyQuota::stats($db);
ok(!isset($quota['limit'],$quota['remaining'])&&$quota['deleted']===1,'No reset or article quota, deletion history retained');
$db->exec("UPDATE rss_imports SET imported_day=UTC_DATE()-INTERVAL 1 DAY WHERE imported_day=UTC_DATE()");
$db->exec("UPDATE admin_records SET enabled=0 WHERE section='rss' AND record_key LIKE 'universal-%'");
$db->exec("UPDATE admin_records SET enabled=1 WHERE section='rss' AND id=".$sourceId);
$settings->save('translation',['provider'=>'azure','mymemory_email'=>'']);

$settings->save('news-settings',['enabled'=>'0']);
$settings->save('market-settings',['enabled'=>'1','provider'=>'twelve-data','api_key'=>'fixture-market-key','license_confirmed'=>'1','refresh_minutes'=>'15']);
$db->exec('DELETE FROM market_snapshots');
MarketJob::run($db,$transport);
ok($transport->marketCalls===3,'One request per distinct symbol');
ok((int)$db->query('SELECT COUNT(*) FROM market_snapshots')->fetchColumn()===7,'Snapshots across placements');
MarketJob::run($db,$transport);ok($transport->marketCalls===3,'Market cache reused');
$quote=(new SiteData($db,'fr'))->markets('hero')[0]['quote'];ok($quote!==null&&$quote['source_name']==='Twelve Data'&&$quote['price']==102,'Market public readback');
$db->exec('DELETE FROM automation_cache');$transport->failMarket=true;
fails(fn()=>MarketJob::run($db,$transport),'Provider failure not reported');
ok((int)$db->query('SELECT COUNT(*) FROM market_snapshots')->fetchColumn()===7,'Last good data lost');
$db->exec("UPDATE market_snapshots SET observed_at=UTC_TIMESTAMP()-INTERVAL 8 DAY");
ok((new SiteData($db,'en'))->markets('hero')[0]['quote']===null,'Expired quote visible');
$settings->save('market-settings',['enabled'=>'0']);
$settings->save('smtp',['enabled'=>'1','host'=>'smtp.example.test','from_email'=>'sender@example.test']);
$q=$db->query("SELECT inquiry_id FROM inquiry_notifications WHERE status='pending' LIMIT 1");$id=(int)$q->fetchColumn();ok($id>0,'Notification fixture');
Notifications::run($db,static function():void{throw new RuntimeException('fixture SMTP failure');});
$q=$db->prepare('SELECT attempts,status FROM inquiry_notifications WHERE inquiry_id=?');$q->execute([$id]);$n=$q->fetch();ok((int)$n['attempts']===1&&$n['status']==='pending','SMTP retry');
$db->exec("UPDATE inquiry_notifications SET next_run=UTC_TIMESTAMP() WHERE inquiry_id=".$id);
$sent=0;Notifications::run($db,static function(array $smtp,string $recipient,string $subject,string $body)use(&$sent):void{ok($recipient==='notify@example.test','SMTP recipient');ok(strpos($body,'CI only')===false,'Personal text in email');$sent++;});
$q->execute([$id]);ok($q->fetch()['status']==='sent'&&$sent>0,'SMTP completion');
$settings->save('smtp',['enabled'=>'0']);$settings->save('translation',['enabled'=>'0'],['api_key'=>'1']);
Setup::sync($db);Setup::sync($db);
ok((int)$db->query("SELECT COUNT(*) FROM scheduled_jobs WHERE job_key IN ('rss.import','markets.refresh','inquiries.notify')")->fetchColumn()===3,'Idempotent scheduler');
ok((int)$db->query("SELECT COUNT(*) FROM automation_events WHERE component='markets' AND event_code='fetch_failed'")->fetchColumn()>0,'Provider errors persisted');
$settings->save('news-settings',['enabled'=>'1','interval'=>'15']);
$db->exec("UPDATE scheduled_jobs SET enabled=0,next_run=UTC_TIMESTAMP()+INTERVAL 1 DAY WHERE job_key='rss.import'");
Setup::sync($db);
ok((int)$db->query("SELECT COUNT(*) FROM scheduled_jobs WHERE job_key='rss.import' AND enabled=1 AND next_run<=UTC_TIMESTAMP()")->fetchColumn()===1,'Reenabled job scheduled immediately');
$settings->save('news-settings',['enabled'=>'0']);Setup::sync($db);
echo "Automation acceptance passed (isolated provider fixtures, no external requests)\n";
