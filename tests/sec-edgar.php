<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
use Quint\Automation\SecEdgarCompanyFacts;
use Quint\Automation\Transport;
function secCheck(bool $ok,string $message):void{if(!$ok){throw new RuntimeException($message);}}
function secReject(callable $fn,string $message):void{try{$fn();}catch(InvalidArgumentException|RuntimeException|JsonException){return;}throw new RuntimeException($message);}
$index=SecEdgarCompanyFacts::tickerIndex(json_encode([
 'fields'=>['cik','name','ticker','exchange'],
 'data'=>[
  [320193,'Apple Inc.','AAPL','Nasdaq'],
  [1326801,'Meta Platforms, Inc.','META','Nasdaq'],
  [320193,'Apple Inc.','AAPL','NYSE'],
  [0,'Invalid CIK','BAD','Nasdaq'],
  [320193,'Invalid ticker','bad ticker','Nasdaq'],
  [1318605,'Tesla, Inc.','TSLA','Nasdaq'],
  [1321655,'Palantir Technologies Inc.','PLTR','Nasdaq'],
  [1234567,'Numeric-leading ticker Inc.','1ST','NYSE']
 ]
],JSON_THROW_ON_ERROR));
secCheck($index['NASDAQ|AAPL']['cik']==='0000320193'&&$index['NASDAQ|META']['name']==='Meta Platforms, Inc.'&&$index['NYSE|AAPL']['cik']==='0000320193'&&$index['NASDAQ|TSLA']['name']==='Tesla, Inc.'&&$index['NASDAQ|PLTR']['name']==='Palantir Technologies Inc.'&&$index['NYSE|1ST']['ticker']==='1ST','SEC ticker index normalization');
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

$ifrs=['entityName'=>'Example SE','facts'=>['ifrs-full'=>[
 'Revenue'=>['units'=>['EUR'=>[$fact(250000000,'2024-01-01','2024-12-31','2025-03-01','20-F')]]],
 'ProfitLoss'=>['units'=>['EUR'=>[$fact(22000000,'2024-01-01','2024-12-31','2025-03-01','20-F')]]],
 'DilutedEarningsPerShare'=>['units'=>['EUR / shares'=>[$fact(1.25,'2024-01-01','2024-12-31','2025-03-01','20-F')]]],
 'Assets'=>['units'=>['EUR'=>[['val'=>800000000,'end'=>'2024-12-31','filed'=>'2025-03-01','form'=>'20-F']]]],
 'Equity'=>['units'=>['EUR'=>[['val'=>400000000,'end'=>'2024-12-31','filed'=>'2025-03-01','form'=>'20-F']]]],
 'CashFlowsFromUsedInOperatingActivities'=>['units'=>['EUR'=>[$fact(50000000,'2024-01-01','2024-12-31','2025-03-01','20-F')]]],
 'PurchaseOfPropertyPlantAndEquipmentClassifiedAsInvestingActivities'=>['units'=>['EUR'=>[$fact(12000000,'2024-01-01','2024-12-31','2025-03-01','20-F')]]]
]]];
$ifrsParsed=SecEdgarCompanyFacts::parse(json_encode($ifrs,JSON_THROW_ON_ERROR),'0000123456');
secCheck($ifrsParsed['revenue']['value']===250000000.0&&$ifrsParsed['revenue']['taxonomy']==='ifrs-full'&&$ifrsParsed['free_cash_flow']['value']===38000000.0,'IFRS issuer facts and period-matched free cash flow');


$tickerHttp=new class implements Transport{
 public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{
  if($url!==SecEdgarCompanyFacts::TICKERS_URL||$body!==null||$maxBytes!==2097152||
   !in_array('User-Agent: QuintPrivate Equity Research (quintprivateequity@gmail.com)',$headers,true)){throw new RuntimeException('Unexpected SEC ticker-index request');}
  return json_encode(['fields'=>['cik','name','ticker','exchange'],'data'=>[[320193,'Apple Inc.','AAPL','Nasdaq']]],JSON_THROW_ON_ERROR);
 }
};
$remoteIndex=(new SecEdgarCompanyFacts($tickerHttp))->fetchTickerIndex();
secCheck(isset($remoteIndex['NASDAQ|AAPL']),'SEC exchange-aware ticker index fetched from official endpoint');

$http=new class(json_encode($doc,JSON_THROW_ON_ERROR)) implements Transport{
 public array $calls=[];private string $body;
 public function __construct(string $body){$this->body=$body;}
 public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{
  $this->calls[]=[$url,$headers,$maxBytes];
  if($url!==SecEdgarCompanyFacts::FACTS_URL.'0000320193.json'||$body!==null||$maxBytes!==12582912||!in_array('User-Agent: QuintPrivate Equity Research (quintprivateequity@gmail.com)',$headers,true)){throw new RuntimeException('Unexpected SEC request contract');}
  return $this->body;
 }
};
$live=(new SecEdgarCompanyFacts($http))->fetch('0000320193');
secCheck($live['issuer']==='Apple Inc.'&&count($http->calls)===1,'SEC adapter fetch contract');
secReject(fn()=>(new SecEdgarCompanyFacts($http))->fetch('AAPL'),'Ticker accepted where CIK is required');
$callsBefore=count($http->calls);
$invalidContact=new SecEdgarCompanyFacts($http,'not-an-email');
secReject(fn()=>$invalidContact->fetch('0000320193'),'Invalid SEC contact email was accepted');
secReject(fn()=>$invalidContact->fetchTickerIndex(),'Invalid SEC contact email was accepted for ticker index');
secCheck(count($http->calls)===$callsBefore,'SEC requests were sent without a valid contact email');
$customContact=new SecEdgarCompanyFacts($http,'research@example.test');
secCheck($customContact instanceof SecEdgarCompanyFacts,'Explicit SEC contact email accepted');
echo "SEC EDGAR acceptance passed: issuer index, CIK validation, XBRL period selection, sourced facts, derived free cash flow and transport contract\n";
