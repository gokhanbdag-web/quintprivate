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
$mappingRow=$records->byKey('sec-issuers',$key);secPipelineCheck($mappingRow!==null,'SEC mapping disappeared before readback integrity test');
$renamedMapping=$mapping;$renamedMapping['data']['issuer_name']='Renamed Example Issuer N.V.';
$records->save('sec-issuers',(int)$mappingRow['id'],$renamedMapping);
secPipelineCheck((new SiteData($db,'en'))->secFundamentals($symbol)===null,'SEC facts remained visible after active issuer mapping name changed');
$records->save('sec-issuers',(int)$mappingRow['id'],$mapping);
secPipelineCheck((new SiteData($db,'en'))->secFundamentals($symbol)!==null,'SEC facts did not become visible after restoring the verified issuer mapping');

$older=['entityName'=>'Example Issuer N.V.','facts'=>['us-gaap'=>['RevenueFromContractWithCustomerExcludingAssessedTax'=>['units'=>['USD'=>[['val'=>1,'start'=>'2024-01-01','end'=>'2024-12-31','filed'=>'2025-02-20','form'=>'20-F']]]]]]];
$olderTransport=new class(json_encode($older,JSON_THROW_ON_ERROR)) implements Transport{private string $json;public function __construct(string $json){$this->json=$json;}public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{return $this->json;}};
SecEdgarFundamentalsJob::run($db,$olderTransport);$preserved=(new SiteData($db,'en'))->secFundamentals($symbol);
secPipelineCheck($preserved!==null&&$preserved['facts']['revenue']['value']===123456789.0,'Older filing overwrote newer facts');
$badMap=$mapping;$badMap['record_key']='ci-sec-mapping-mismatch';$badMap['data']['symbol']='XETR:ALV';$badMap['data']['issuer_name']='Different Company';$records->save('sec-issuers',0,$badMap);
$failed=false;try{SecEdgarFundamentalsJob::run($db,$transport);}catch(RuntimeException $e){$failed=$e->getMessage()==='sec_fundamentals_refresh_failed';}
secPipelineCheck($failed,'Issuer identity mismatch did not fail the job safely');

$catalog=\\Quint\\Content\\EuropeanMarkets::researchCatalog();$usedSymbols=[];
foreach($db->query("SELECT payload FROM admin_records WHERE section='sec-issuers'")->fetchAll(PDO::FETCH_COLUMN) as $payload){$data=json_decode($payload,true,512,JSON_THROW_ON_ERROR);if(!empty($data['symbol'])){$usedSymbols[]=$data['symbol'];}}
$availableSymbols=array_values(array_diff(array_keys($catalog),$usedSymbols));secPipelineCheck(count($availableSymbols)>=21,'Not enough unused catalogue symbols for the 21-mapping pagination regression');
$priorEnabled=$db->query("SELECT id FROM admin_records WHERE section='sec-issuers' AND enabled=1")->fetchAll(PDO::FETCH_COLUMN);
$paginationKeys=[];$paginationSymbols=[];$issuerByCik=[];
$db->exec("UPDATE admin_records SET enabled=0 WHERE section='sec-issuers'");
try{
 for($i=0;$i<21;$i++){
  $paginationSymbol=$availableSymbols[$i];$paginationCik=sprintf('%010d',100+$i);$issuerName=$catalog[$paginationSymbol];$paginationKey='ci-sec-pagination-'.str_pad((string)$i,2,'0',STR_PAD_LEFT);
  $paginationTranslations=[];foreach(Locale::ALL as $locale){$paginationTranslations[$locale]=['title'=>'Pagination SEC mapping '.$i.' '.$locale];}
  $paginationInput=['record_key'=>$paginationKey,'enabled'=>'1','sort_order'=>(string)$i,'data'=>['symbol'=>$paginationSymbol,'cik'=>$paginationCik,'issuer_name'=>$issuerName,'mapping_source_url'=>'https://www.sec.gov/edgar/browse/?CIK='.(100+$i)],'t'=>$paginationTranslations];
  $records->save('sec-issuers',0,$paginationInput);$paginationKeys[]=$paginationKey;$paginationSymbols[]=$paginationSymbol;$issuerByCik[$paginationCik]=$issuerName;
 }
 $paginationTransport=new class($issuerByCik) implements Transport{
  public array $urls=[];private array $issuers;
  public function __construct(array $issuers){$this->issuers=$issuers;}
  public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{
   if(!preg_match('#/CIK([0-9]{10})[.]json$#D',$url,$m)||!isset($this->issuers[$m[1]])||$body!==null||$maxBytes!==12582912||!in_array('User-Agent: QuintPrivate Equity Research (quintprivateequity@gmail.com)',$headers,true)){throw new RuntimeException('Unexpected SEC pagination request');}
   $this->urls[]=$url;return json_encode(['entityName'=>$this->issuers[$m[1]],'facts'=>['us-gaap'=>['RevenueFromContractWithCustomerExcludingAssessedTax'=>['units'=>['USD'=>[['val'=>1000,'start'=>'2025-01-01','end'=>'2025-12-31','filed'=>'2026-02-20','form'=>'20-F']]]]]]],JSON_THROW_ON_ERROR);
  }
 };
 SecEdgarFundamentalsJob::run($db,$paginationTransport);
 secPipelineCheck(count($paginationTransport->urls)===21&&count(array_unique($paginationTransport->urls))===21,'SEC refresh did not process every mapping beyond the former 20-record limit');
 $placeholders=implode(',',array_fill(0,count($paginationSymbols),'?'));$q=$db->prepare('SELECT COUNT(*) FROM sec_company_facts WHERE symbol IN ('.$placeholders.')');$q->execute($paginationSymbols);
 secPipelineCheck((int)$q->fetchColumn()===21,'SEC refresh did not persist all 21 enabled issuer mappings');
}finally{
 if($paginationSymbols){$placeholders=implode(',',array_fill(0,count($paginationSymbols),'?'));$db->prepare('DELETE FROM sec_company_facts WHERE symbol IN ('.$placeholders.')')->execute($paginationSymbols);}
 if($paginationKeys){$placeholders=implode(',',array_fill(0,count($paginationKeys),'?'));$db->prepare("DELETE FROM admin_records WHERE section='sec-issuers' AND record_key IN (".$placeholders.")")->execute($paginationKeys);}
 foreach($priorEnabled as $enabledId){$q=$db->prepare("UPDATE admin_records SET enabled=1 WHERE section='sec-issuers' AND id=?");$q->execute([(int)$enabledId]);}
 Setup::sync($db);
}
$db->prepare('DELETE FROM sec_company_facts WHERE symbol IN (?,?)')->execute([$symbol,'XETR:ALV']);$db->prepare("DELETE FROM admin_records WHERE section='sec-issuers' AND record_key IN (?,?)")->execute([$key,'ci-sec-mapping-mismatch']);Setup::sync($db);
secPipelineCheck((int)$db->query("SELECT COUNT(*) FROM scheduled_jobs WHERE job_key='sec.fundamentals' AND enabled=0")->fetchColumn()===1,'SEC job remained enabled after all test mappings were disabled');
echo "SEC EDGAR pipeline acceptance passed: validated mappings, scheduled refresh, stored fundamentals, page readback, stale filing protection and issuer mismatch rejection\n";
