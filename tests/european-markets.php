<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('QUINT_ALLOW_HTTP')!=='1'||!getenv('QUINT_STORAGE_DIR')){exit(1);}
require dirname(__DIR__).'/bootstrap.php';

use Quint\Core\{Database,Storage};
use Quint\Admin\Settings;
use Quint\Content\EuropeanMarkets;
use Quint\Content\EuropeanSecurityMaster;
use Quint\Content\EquityDataStore;
use Quint\Content\SiteData;

function equityCheck(bool $ok,string $message):void
{
    if(!$ok){throw new RuntimeException($message);}
}

$db=Database::connect(Storage::config());
$catalog=EuropeanMarkets::researchCatalog();
$listings=EuropeanSecurityMaster::legacyListings();
equityCheck(count($catalog)===796,'All 796 European shares remain in the public research catalogue.');
equityCheck(count($listings)===796,'All 796 shares map to an exchange-qualified security master.');

$expected=[
    'XAMS'=>91,'XBRU'=>100,'XPAR'=>100,'XETR'=>100,'XMIL'=>100,
    'XMAD'=>100,'XWBO'=>59,'XSWX'=>100,'XLIS'=>31,'XDUB'=>15,
];
$actual=[];
$symbols=[];
foreach($listings as $listing){
    $actual[$listing['mic']]=($actual[$listing['mic']]??0)+1;
    $symbol=$listing['catalog_symbol'];
    equityCheck(isset($catalog[$symbol]),'Security master symbol must exist in catalogue: '.$symbol);
    equityCheck(!isset($symbols[$symbol]),'Exchange-qualified symbol must be unique: '.$symbol);
    $symbols[$symbol]=true;
    equityCheck($listing['identity_status']==='isin_unverified'&&$listing['isin']===null,'Legacy securities must not receive invented ISINs.');
    equityCheck(EuropeanSecurityMaster::listingByCatalogSymbol($symbol)['mic']===$listing['mic'],'Every selected listing must resolve to its exact MIC.');
}
ksort($actual);ksort($expected);
equityCheck($actual===$expected,'All ten European MIC groups retain their expected catalogue counts.');

$settings=new Settings($db);
$dataSettings=$settings->get('equity-data-settings');
equityCheck(!$dataSettings['enabled'],'Licensed market data stays disabled until an administrator configures it.');
equityCheck(!$dataSettings['external_display_authorized'],'Public display and redistribution rights must be explicitly confirmed.');
equityCheck($dataSettings['provider']==='twelve_data','Twelve Data is the selected adapter for the licensed equity data path.');
equityCheck(!EquityDataStore::enabled($db),'The public site must not call a personal or unlicensed API key.');
equityCheck(EquityDataStore::load($db,'EURONEXT:AALB')===null,'No blank or unlicensed price panel should be synthesized.');

foreach(['en','fr','de','nl'] as $locale){
    $labels=EuropeanMarkets::labels($locale);
    equityCheck(isset($labels['equities'],$labels['fx']), 'European market labels remain available in '.$locale);
    $site=new SiteData($db,$locale);
    $stocks=EuropeanMarkets::tickerStocks($site);
    equityCheck(count($stocks)===40,'Existing four-language stock ticker catalogue remains intact in '.$locale);
}

echo "European equity catalogue acceptance passed: 796 shares, ten MICs, four locales and safe disabled data defaults\n";
