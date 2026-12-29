<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
use Quint\Automation\SecEdgarCompanyFacts;
use Quint\Automation\Transport;
function secCheck(bool $ok,string $message):void{if(!$ok){throw new RuntimeException($message);}}
function secReject(callable $fn,string $message):void{try{$fn();}catch(InvalidArgumentException|RuntimeException|JsonException){return;}throw new RuntimeException($message);}
$index=SecEdgarCompanyFacts::tickerIndex(json_encode([
 ['cik_str'=>320193,'ticker'=>'AAPL','title'=>'Apple Inc.'],
 ['cik_str'=>1326801,'ticker'=>'META','title'=>'Meta Platforms, Inc.'],
 ['cik_str'=>0,'ticker'=>'BAD','title'=>'Invalid CIK'],
 ['cik_str'=>320193,'ticker'=>'bad ticker','title'=>'Invalid ticker']
],JSON_THROW_ON_ERROR));
secCheck($index['AAPL']['cik']==='0000320193'&&$index['META']['name']==='Meta Platforms, Inc.','SEC ticker index normalization');
secReject(fn()=>SecEdgarCompanyFacts::tickerIndex('[]'),'Empty SEC ticker index accepted');
$fact=static fn(float $value,string $start,string $end,string $filed,string $form):array=>['val'=>$value,'start'=>$start,'end'=>$end,'filed'=>$filed,'form'=>$form];
$doc=['entityName'=>'Apple Inc.','facts'=>['us-gaap'=>[
 'RevenueFromContractWithCustomerExcludingAssessedTax'=>['units'=>['USD'=>[
  $fact(383285000000,'2024-09-29','2025-09-27','2025-10-31','10-K'),
  $fact(94930000000,'2025-06-29','2025-09-27','2025-10-30','10-Q')
 ]]],
 'NetIncomeLoss'=>['units'=>['USD'=>[$fact(101000000000,'2024-09-29','2025-09-27','2025-10-31','10-K')]]],
 'EarningsPerShareDiluted'=>['units'=>['USD / shares'=>[$fact(6.08,'2024-09-29','2025-09-27','2025-10-31','10-K')]]],
 'Assets'=>['units'=>['USD'=>[['val'=>359000000000,'end'=>'2025-09-27','filed'=>'2025-10-31','form'=>'10-K']]]],
 'StockholdersEquity'=>['units'=>['USD'=>[['val'=>62000000000,'end'=>'2025-09-27','filed'=>'2025-10-31','form'=>'10-K']]]],
 'NetCashProvidedByUsedInOperatingActivities'=>['units'=>['USD'=>[$fact(110000000000,'2024-09-29','2025-09-27','2025-10-31','10-K')]]],
 'PaymentsToAcquirePropertyPlantAndEquipment'=>['units'=>['USD'=>[$fact(12000000000,'2024-09-29','2025-09-27','2025-10-31','10-K')]]]
]]];
$parsed=SecEdgarCompanyFacts::parse(json_encode($doc,JSON_THROW_ON_ERROR),'0000320193');
secCheck($parsed['issuer']==='Apple Inc.'&&$parsed['source_name']==='SEC EDGAR XBRL Company Facts','SEC issuer provenance');
secCheck($parsed['revenue']['value']===383285000000.0&&$parsed['revenue']['form']==='10-K','Annual revenue chosen over newer quarterly filing');
secCheck($parsed['diluted_eps']['value']===6.08&&$parsed['total_assets']['value']===359000000000.0,'EPS and instant facts parsed');
secCheck($parsed['free_cash_flow']['value']===98000000000.0,'Free cash flow derived only from matching reported periods');
secCheck($parsed['source_url']==='https://data.sec.gov/api/xbrl/companyfacts/CIK0000320193.json','Official source URL');
secReject(fn()=>SecEdgarCompanyFacts::parse(json_encode($doc,JSON_THROW_ON_ERROR),'320193'),'Non-padded CIK accepted');
$http=new class(json_encode($doc,JSON_THROW_ON_ERROR)) implements Transport{
 public array $calls=[];private string $body;
 public function __construct(string $body){$this->body=$body;}
 public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{
  $this->calls[]=[$url,$headers,$maxBytes];
  if($url!==SecEdgarCompanyFacts::FACTS_URL.'0000320193.json'||$body!==null||$maxBytes!==12582912||!in_array('User-Agent: QuintPrivate Equity Research (research@example.test)',$headers,true)){throw new RuntimeException('Unexpected SEC request contract');}
  return $this->body;
 }
};
secCheck(SecEdgarCompanyFacts::DEFAULT_CONTACT_EMAIL==='quintprivateequity@gmail.com','Configured SEC contact email');
$live=(new SecEdgarCompanyFacts($http,'research@example.test'))->fetch('0000320193');
secCheck($live['issuer']==='Apple Inc.'&&count($http->calls)===1,'SEC adapter explicit contact fetch contract');
$defaultHttp=new class(json_encode($doc,JSON_THROW_ON_ERROR)) implements Transport{
 public array $calls=[];private string $body;
 public function __construct(string $body){$this->body=$body;}
 public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{
  $this->calls[]=[$url,$headers,$maxBytes];
  if(!in_array('User-Agent: QuintPrivate Equity Research (quintprivateequity@gmail.com)',$headers,true)){throw new RuntimeException('Configured SEC contact email missing from User-Agent');}
  return $this->body;
 }
};
$default=(new SecEdgarCompanyFacts($defaultHttp))->fetch('0000320193');
secCheck($default['issuer']==='Apple Inc.'&&count($defaultHttp->calls)===1,'SEC adapter configured default contact fetch contract');
secReject(fn()=>(new SecEdgarCompanyFacts($http))->fetch('AAPL'),'Ticker accepted where CIK is required');
echo "SEC EDGAR acceptance passed: issuer index, CIK validation, XBRL period selection, sourced facts, derived free cash flow and transport contract\n";
