<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
use Quint\Admin\Records;
use Quint\Automation\SecEdgarFundamentalsJob;
use Quint\Automation\Setup;
use Quint\Automation\Transport;
use Quint\Content\SiteData;
use Quint\Core\Database;
use Quint\Core\Storage;
use Quint\Core\Locale;
function secPipelineCheck(bool $ok,string $message):void{if(!$ok){throw new RuntimeException($message);}}
function secPipelineReject(callable $fn,string $message):void{try{$fn();}catch(InvalidArgumentException){return;}throw new RuntimeException($message);}
$document=['entityName'=>'Example Issuer N.V.','facts'=>['us-gaap'=>[
 'RevenueFromContractWithCustomerExcludingAssessedTax'=>['units'=>['USD'=>[['val'=>123456789,'start'=>'2025-01-01','end'=>'2025-12-31','filed'=>'2026-02-20','form'=>'20-F']]]],
 'NetIncomeLoss'=>['units'=>['USD'=>[['val'=>12345678,'start'=>'2025-01-01','end'=>'2025-12-31','filed'=>'2026-02-20','form'=>'20-F']]]],
 'Assets'=>['units'=>['USD'=>[['val'=>500000000,'end'=>'2025-12-31','filed'=>'2026-02-20','form'=>'20-F']]]
]]]];
$json=json_encode($document,JSON_THROW_ON_ERROR);
$transport=new class($json) implements Transport{
 public array $urls=[];private string $json;
 public function __construct(string $json){$this->json=$json;}
 public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{$this->urls[]=$url;if($url!=='https://data.sec.gov/api/xbrl/companyfacts/CIK0000000001.json'||$body!==null||$maxBytes!==12582912||!in_array('User-Agent: QuintPrivate Equity Research (quintprivateequity@gmail.com)',$headers,true)){throw new RuntimeException('Unexpected SEC pipeline request');}return $this->json;}
};
$db=Database::connect(Storage::config());$records=new Records($db);$symbol='XETR:SAP';$key='ci-sec-mapping-pipeline';
$seed=$records->byKey('sec-issuers','sec-asml-euronext');secPipelineCheck($seed!==null&&$seed['payload']['cik']==='0000937966'&&$seed['payload']['symbol']==='EURONEXT:ASML','Verified ASML SEC issuer mapping seed missing');
$db->exec("UPDATE admin_records SET enabled=0 WHERE section='sec-issuers' AND record_key='sec-asml-euronext'");
$db->prepare('DELETE FROM sec_company_facts WHERE symbol=?')->execute([$symbol]);$db->prepare("DELETE FROM admin_records WHERE section='sec-issuers' AND record_key=?")->execute([$key]);
$translations=[];foreach(Locale::ALL as $locale){$translations[$locale]=['title'=>'Example issuer SEC mapping '.$locale];}
$mapping=['record_key'=>$key,'enabled'=>'1','sort_order'=>'1','data'=>['symbol'=>$symbol,'cik'=>'0000000001','issuer_name'=>'Example Issuer N.V.','mapping_source_url'=>'https://www.sec.gov/edgar/browse/?CIK=1'],'t'=>$translations];
$bad=$mapping;$bad['record_key']='ci-sec-mapping-bad';$bad['data']['cik']='1';secPipelineReject(fn()=>$records->save('sec-issuers',0,$bad),'Non-normalized CIK mapping accepted');
$bad=$mapping;$bad['record_key']='ci-sec-mapping-http';$bad['data']['mapping_source_url']='http://www.sec.gov/';secPipelineReject(fn()=>$records->save('sec-issuers',0,$bad),'HTTP mapping evidence accepted');
$records->save('sec-issuers',0,$mapping);Setup::sync($db);
secPipelineCheck((int)$db->query("SELECT COUNT(*) FROM scheduled_jobs WHERE job_key='sec.fundamentals' AND enabled=1")->fetchColumn()===1,'SEC job not enabled for an approved mapping');
SecEdgarFundamentalsJob::run($db,$transport);secPipelineCheck(count($transport->urls)===1,'SEC company facts request not made exactly once');
$stored=(new SiteData($db,'en'))->secFundamentals($symbol);
secPipelineCheck($stored!==null&&$stored['facts']['revenue']['value']===123456789.0&&$stored['facts']['as_of']==='2026-02-20','SEC facts were not stored and exposed to the stock page');
secPipelineCheck($stored['facts']['source_url']==='https://data.sec.gov/api/xbrl/companyfacts/CIK0000000001.json','SEC provenance was not preserved');
$older=['entityName'=>'Example Issuer N.V.','facts'=>['us-gaap'=>['RevenueFromContractWithCustomerExcludingAssessedTax'=>['units'=>['USD'=>[['val'=>1,'start'=>'2024-01-01','end'=>'2024-12-31','filed'=>'2025-02-20','form'=>'20-F']]]]]]];
$olderTransport=new class(json_encode($older,JSON_THROW_ON_ERROR)) implements Transport{private string $json;public function __construct(string $json){$this->json=$json;}public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{return $this->json;}};
SecEdgarFundamentalsJob::run($db,$olderTransport);$preserved=(new SiteData($db,'en'))->secFundamentals($symbol);
secPipelineCheck($preserved!==null&&$preserved['facts']['revenue']['value']===123456789.0,'Older filing overwrote newer facts');
$badMap=$mapping;$badMap['record_key']='ci-sec-mapping-mismatch';$badMap['data']['symbol']='XETR:ALV';$badMap['data']['issuer_name']='Different Company';$records->save('sec-issuers',0,$badMap);
$failed=false;try{SecEdgarFundamentalsJob::run($db,$transport);}catch(RuntimeException $e){$failed=$e->getMessage()==='sec_fundamentals_refresh_failed';}
secPipelineCheck($failed,'Issuer identity mismatch did not fail the job safely');
$db->prepare('DELETE FROM sec_company_facts WHERE symbol IN (?,?)')->execute([$symbol,'XETR:ALV']);$db->prepare("DELETE FROM admin_records WHERE section='sec-issuers' AND record_key IN (?,?)")->execute([$key,'ci-sec-mapping-mismatch']);Setup::sync($db);
secPipelineCheck((int)$db->query("SELECT COUNT(*) FROM scheduled_jobs WHERE job_key='sec.fundamentals' AND enabled=0")->fetchColumn()===1,'SEC job remained enabled after all test mappings were disabled');
echo "SEC EDGAR pipeline acceptance passed: validated mappings, scheduled refresh, stored fundamentals, page readback, stale filing protection and issuer mismatch rejection\n";
