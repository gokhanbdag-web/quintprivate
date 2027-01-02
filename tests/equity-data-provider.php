<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';

use Quint\Automation\TwelveDataEquityProvider;
use Quint\Content\EuropeanSecurityMaster;

function equityProviderAssert(bool $condition,string $message):void
{
    if(!$condition){throw new RuntimeException($message);}
}
function equityProviderReject(callable $fn,string $message):void
{
    try{$fn();}catch(RuntimeException $e){return;}
    throw new RuntimeException($message);
}

$listings=EuropeanSecurityMaster::legacyListings();
equityProviderAssert(count($listings)===796,'All 796 exchange-qualified listings must be mapped.');
$listing=EuropeanSecurityMaster::listingByCatalogSymbol('EURONEXT:AALB');
equityProviderAssert(is_array($listing),'Amsterdam AALB must resolve in the security master.');
equityProviderAssert($listing['mic']==='XAMS'&&$listing['exchange_name']==='Euronext Amsterdam','AALB must retain its exact Amsterdam MIC.');
equityProviderAssert($listing['catalog_symbol']==='EURONEXT:AALB'&&$listing['symbol']==='AALB','Internal listing identity must remain exchange-qualified.');

$payload=[
 'meta'=>['symbol'=>'AALB','exchange'=>'Euronext Amsterdam','currency'=>'EUR'],
 'values'=>[
  ['datetime'=>'2026-12-30','open'=>'34.10','high'=>'35.00','low'=>'33.80','close'=>'34.80','volume'=>'120000'],
  ['datetime'=>'2026-12-31','open'=>'34.80','high'=>'35.40','low'=>'34.50','close'=>'35.20','volume'=>'98000'],
  ['datetime'=>'2027-01-01','open'=>'35.20','high'=>'35.80','low'=>'35.00','close'=>'35.60','volume'=>'101000']
 ]
];
$series=TwelveDataEquityProvider::parseTimeSeries(json_encode($payload,JSON_THROW_ON_ERROR),$listing);
equityProviderAssert($series['currency']==='EUR','Quote currency must be preserved.');
equityProviderAssert(count($series['series'])===3,'All validated daily candles must be returned.');
equityProviderAssert(abs($series['series'][2]['close']-35.60)<0.00001,'Daily close must be parsed without alteration.');
equityProviderAssert($series['series'][2]['time']>$series['series'][1]['time'],'Daily candles must be sorted and unique.');

$wrongSymbol=$payload;$wrongSymbol['meta']['symbol']='ABI';
equityProviderReject(static fn()=>TwelveDataEquityProvider::parseTimeSeries(json_encode($wrongSymbol,JSON_THROW_ON_ERROR),$listing),'A different ticker must never be accepted.');
$wrongExchange=$payload;$wrongExchange['meta']['exchange']='Euronext Brussels';
equityProviderReject(static fn()=>TwelveDataEquityProvider::parseTimeSeries(json_encode($wrongExchange,JSON_THROW_ON_ERROR),$listing),'A different exchange must never be accepted.');
$wrongCurrency=$payload;$wrongCurrency['meta']['currency']='EURO';
equityProviderReject(static fn()=>TwelveDataEquityProvider::parseTimeSeries(json_encode($wrongCurrency,JSON_THROW_ON_ERROR),$listing),'Invalid quote currencies must be rejected.');
$badCandle=$payload;$badCandle['values'][1]['high']='34.00';
equityProviderReject(static fn()=>TwelveDataEquityProvider::parseTimeSeries(json_encode($badCandle,JSON_THROW_ON_ERROR),$listing),'Invalid OHLC relationships must be rejected.');

$profile=TwelveDataEquityProvider::parseProfile(json_encode([
 'symbol'=>'AALB','exchange'=>'Euronext Amsterdam','name'=>'Aalberts N.V.',
 'description'=>'<script>alert(1)</script>Industrial technology company.',
 'sector'=>'Industrials','industry'=>'Industrial Machinery','country'=>'Netherlands',
 'website'=>'http://issuer.example','employees'=>'12000'
],JSON_THROW_ON_ERROR),$listing);
equityProviderAssert(($profile['name']??'')==='Aalberts N.V.','Company profile name must be retained.');
equityProviderAssert(!isset($profile['website']),'Non-HTTPS company website must be discarded.');
equityProviderAssert(strpos((string)($profile['description']??''),'<script')===false,'Company description must be sanitized.');

$statistics=TwelveDataEquityProvider::parseStatistics(json_encode([
 'market_capitalization'=>['value'=>'4200000000'],
 'pe_ratio'=>'18.5',
 'dividend_yield'=>'2.1',
 'beta'=>'0.94',
 'invalid_metric'=>'not-a-number'
],JSON_THROW_ON_ERROR));
equityProviderAssert(($statistics['market_cap']??0)===4200000000.0,'Market capitalization must be normalized.');
equityProviderAssert(($statistics['pe_ratio']??0)===18.5,'P/E ratio must be normalized.');
equityProviderAssert(!array_key_exists('invalid_metric',$statistics),'Unrecognized statistics must not be passed through.');

$allSymbols=[];
foreach($listings as $row){
    $symbol=$row['catalog_symbol'];
    equityProviderAssert(!isset($allSymbols[$symbol]),'No duplicate exchange-qualified listing key: '.$symbol);
    $allSymbols[$symbol]=true;
    equityProviderAssert(EuropeanSecurityMaster::listingByCatalogSymbol($symbol)['mic']===$row['mic'],'MIC lookup must be stable for '.$symbol);
}

echo "Licensed equity provider parsing, exchange identity, 796-listing mapping and data validation passed\n";
