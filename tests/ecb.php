<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('QUINT_ALLOW_HTTP')!=='1'||!getenv('QUINT_STORAGE_DIR')){exit(1);}
require dirname(__DIR__).'/bootstrap.php';
use Quint\Core\{Database,Storage};
use Quint\Admin\{Settings,Records,FreeMarketSetup};
use Quint\Automation\{EcbMarketProvider,MarketJob,Transport};
use Quint\Content\SiteData;
function ecbCheck(bool $ok,string $message):void{if(!$ok){throw new RuntimeException($message);}}
function ecbReject(callable $fn):void{try{$fn();}catch(RuntimeException|InvalidArgumentException $e){return;}throw new RuntimeException('Invalid ECB input accepted');}
$db=Database::connect(Storage::config());$s=new Settings($db);$r=new Records($db);
$marketFields=\Quint\Admin\Registry::settings()['market-settings'][2];
ecbCheck(isset($marketFields['enabled'],$marketFields['provider'],$marketFields['refresh_minutes'])&&!isset($marketFields['api_key'],$marketFields['license_confirmed']),'Market settings contain no external-provider credentials or licence toggles');
ecbCheck(array_keys($marketFields['provider'][2])===['ecb'],'ECB is the only supported configured market source');
ecbReject(fn()=>$s->save('market-settings',['enabled'=>'0','provider'=>'external']));
ecbCheck(!is_file(dirname(__DIR__).'/app/Automation/MarketProvider.php'),'Removed third-party equity market provider file');


$custom=$r->save('markets',0,['record_key'=>'custom-ecb-test','enabled'=>'1','data'=>['symbol'=>'CUSTOM','kind'=>'equity','region'=>'detail'],'t'=>array_fill_keys(['en','fr','de','nl'],['title'=>'Custom'])]);
$s->save('market-settings',['enabled'=>'0','license_confirmed'=>'0'],['api_key'=>'1']);
FreeMarketSetup::enable($db);FreeMarketSetup::enable($db);
$settings=$s->get('market-settings');ecbCheck($settings['enabled']&&$settings['provider']==='ecb'&&!array_key_exists('api_key',$settings)&&!array_key_exists('license_confirmed',$settings),'Free activation without key or commercial license purchase');
ecbCheck($r->get('markets',$custom)['payload']['symbol']==='CUSTOM','Custom instrument overwritten');
ecbCheck($r->byKey('markets','hero-sp500')['payload']['symbol']==='EUR/USD','Starter migration failed');
$xml='<gesmes:Envelope xmlns:gesmes="http://www.gesmes.org/xml/2002-08-01" xmlns="http://www.ecb.int/vocabulary/2002-08-01/eurofxref"><Cube>';
foreach([1,2,3] as $i){$xml.='<Cube time="'.gmdate('Y-m-d',time()-$i*86400).'"><Cube currency="USD" rate="1.0855"/><Cube currency="GBP" rate="0.83418"/><Cube currency="CHF" rate="0.9324"/></Cube>';}
$xml.='</Cube></gesmes:Envelope>';
ecbReject(fn()=>EcbMarketProvider::parse('<not-an-ecb-feed/>'));
ecbReject(fn()=>EcbMarketProvider::parse(str_replace('1.0855','-1',$xml)));
$parsed=EcbMarketProvider::parse($xml);ecbCheck(count($parsed['EUR/USD']??[])===3,'Namespaced XML observations parsed');
$http=new class($xml) implements Transport{
    public int $calls=0;public bool $fail=false;private string $xml;
    public function __construct(string $xml){$this->xml=$xml;}
    public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{
        if($url!==EcbMarketProvider::FEED||$body!==null){throw new RuntimeException('Unexpected provider request');}
        $this->calls++;if($this->fail){throw new RuntimeException('Fixture failure');}return $this->xml;
    }
};
$db->exec('DELETE FROM automation_cache');
MarketJob::refreshEcb($db,$http);ecbCheck($http->calls===1,'One XML request for all currencies');
MarketJob::refreshEcb($db,$http);ecbCheck($http->calls===1,'Cached daily rates');
foreach(['en','fr','de','nl'] as $l){$market=(new SiteData($db,$l))->markets('hero')[0];$q=$market['quote'];ecbCheck($q!==null&&$q['source_name']===EcbMarketProvider::SOURCE&&$q['date_only']&&$q['currency']==='USD'&&(float)$q['price']===1.0855&&count($q['values'])===3,'Public daily rate '.$l);}
$hero=(new SiteData($db,'en'))->markets('hero')[0];$quoteId=(int)$hero['id'];
$mutate=$db->prepare('UPDATE market_snapshots SET source_name=?,source_url=?,currency=? WHERE record_id=?');
$mutate->execute(['Twelve Data','https://api.twelvedata.com/time_series','USD',$quoteId]);
ecbCheck((new SiteData($db,'en'))->markets('hero')[0]['quote']===null,'Legacy Twelve Data snapshot is rejected');
$mutate->execute([EcbMarketProvider::SOURCE,EcbMarketProvider::URL,'EUR',$quoteId]);
ecbCheck((new SiteData($db,'en'))->markets('hero')[0]['quote']===null,'Mismatched ECB currency is rejected');
$mutate->execute([EcbMarketProvider::SOURCE,EcbMarketProvider::URL,'USD',$quoteId]);
ecbCheck((new SiteData($db,'en'))->markets('hero')[0]['quote']!==null,'Valid ECB snapshot remains visible after rejection checks');
$siteDataSource=file_get_contents(dirname(__DIR__).'/app/Content/SiteData.php');
ecbCheck(is_string($siteDataSource)&&stripos($siteDataSource,'twelve-data')===false&&stripos($siteDataSource,'Twelve Data')===false,'No removed equity provider fallback remains in site data');
foreach(['en','fr','de','nl'] as $l){
    $site=new SiteData($db,$l);$market=$site->markets('hero')[0];$e=[\Quint\Core\Http::class,'escape'];
    ob_start();require dirname(__DIR__).'/app/Views/site/chart.php';$html=ob_get_clean();
    ecbCheck(strpos($html,'<polyline')!==false&&strpos($html,'ECB statistics')!==false&&strpos($html,'1.0855')!==false&&strpos($html,' UTC')===false,'Rendered daily chart '.$l);
}
$db->exec("UPDATE scheduled_jobs SET next_run=UTC_TIMESTAMP() WHERE job_key='markets.refresh'");
$auto=new \Quint\Jobs\Scheduler($db,['markets.refresh'=>fn()=>MarketJob::run($db,$http),'maintenance.cleanup'=>static function():void{},'inquiries.notify'=>static function():void{},'sec.fundamentals'=>static function():void{}]);
ecbCheck($auto->run()===0&&$http->calls===1&&$db->query("SELECT last_status FROM scheduled_jobs WHERE job_key='markets.refresh'")->fetchColumn()==='success','Automatic refresh through scheduler');
ecbCheck((new SiteData($db,'en'))->markets('detail')[0]['quote']===null,'Unsupported custom instrument falsely quoted');
$db->exec('DELETE FROM automation_cache');$http->fail=true;ecbReject(fn()=>MarketJob::refreshEcb($db,$http));
ecbCheck((int)$db->query("SELECT COUNT(*) FROM automation_events WHERE component='markets' AND event_code='fetch_failed'")->fetchColumn()>0,'ECB provider failure is persisted');
ecbCheck((new SiteData($db,'en'))->markets('hero')[0]['quote']!==null,'Last good ECB rate lost');
$db->exec("UPDATE market_snapshots SET observed_at=UTC_TIMESTAMP()-INTERVAL 8 DAY WHERE source_name='ECB statistics'");
ecbCheck((new SiteData($db,'en'))->markets('hero')[0]['quote']===null,'Expired ECB rate visible');
$s->save('market-settings',['enabled'=>'0']);$r->delete('markets',$custom);
echo "Free ECB acceptance passed: no key, migration, one request, cache, four-language chart rendering, scheduler, date-only attribution, failure and expiry (isolated fixture)\n";
