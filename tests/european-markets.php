<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('QUINT_ALLOW_HTTP')!=='1'||!getenv('QUINT_STORAGE_DIR')){exit(1);}
require dirname(__DIR__).'/bootstrap.php';
use Quint\Core\{Database,Storage};
use Quint\Admin\Settings;
use Quint\Content\EuropeanMarkets;
use Quint\Content\SiteData;
$db=Database::connect(Storage::config());$settings=new Settings($db);
function equityCheck(bool $ok,string $message):void{if(!$ok){throw new RuntimeException($message);}}
$initial=$settings->get('european-markets');
equityCheck(!$initial['enabled']&&count(EuropeanMarkets::symbols($initial))===4,'Safe defaults and four unique indices');
$stockCatalog=EuropeanMarkets::stockCatalog();
equityCheck(count($stockCatalog)===40,'Forty unique individual equities');
foreach(['en','fr','de','nl'] as $locale){
    $labels=EuropeanMarkets::labels($locale);equityCheck(!array_key_exists('disclosure',$labels)&&!array_key_exists('external',$labels),'No application-added TradingView disclosure or external-link copy');
    foreach(['hero','ticker','overview'] as $kind){
        $widget=EuropeanMarkets::config($kind,$locale,$initial);
        equityCheck($widget['config']['locale']===$locale,'Localized widget configuration');
        $json=json_encode($widget['config'],JSON_THROW_ON_ERROR);
        if($kind==='ticker'){
            $items=$widget['config']['symbols'];equityCheck(count($items)===40&&array_column($items,'proName')===array_keys($stockCatalog),'Full stock catalogue in ticker');
            equityCheck(strpos($json,'CBOEEU:')===false&&strpos($json,'EURONEXT:ASML')!==false&&strpos($json,'XETR:SAP')!==false,'Ticker is individual shares, not indices');
            equityCheck(EuropeanMarkets::config('ticker',$locale,$initial,[])['config']['symbols']===[],'No resurrected disabled stocks');
            equityCheck(count(EuropeanMarkets::tickerStocks(new SiteData($db,$locale)))===40,'Four-language persisted stock selections');
        }else{equityCheck(strpos($json,'CBOEEU:BEZ50P')!==false,'Preserved separate hero and overview index');}
        equityCheck(strpos($json,'EUR/USD')===false&&strpos($json,'EUR/GBP')===false,'Equities only');
    }
}
$invalid=false;try{$settings->save('european-markets',['symbol_one'=>'FX:EURUSD']);}catch(InvalidArgumentException $e){$invalid=true;}
equityCheck($invalid,'Non-equity or arbitrary embed symbol rejected');
$settings->save('european-markets',['enabled'=>'1']);
equityCheck($settings->get('european-markets')['enabled']===1,'Authenticated setting persistence');
echo "European equity widget configuration acceptance passed\n";
