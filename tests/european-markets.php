<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('QUINT_ALLOW_HTTP')!=='1'||!getenv('QUINT_STORAGE_DIR')){exit(1);}
require dirname(__DIR__).'/bootstrap.php';

use Quint\Core\{Database,Storage};
use Quint\Admin\Settings;
use Quint\Content\EuropeanMarkets;
use Quint\Content\EuropeanSecurityMaster;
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
foreach(['en','fr','de','nl'] as $locale){
    $labels=EuropeanMarkets::labels($locale);
    equityCheck(isset($labels['equities'],$labels['fx']), 'European market labels remain available in '.$locale);
    $site=new SiteData($db,$locale);
    $stocks=EuropeanMarkets::tickerStocks($site);
    equityCheck(count($stocks)===40,'Existing four-language stock ticker catalogue remains intact in '.$locale);
}

$registry=\Quint\Admin\Registry::settings();
equityCheck(!isset($registry['equity-data-settings']),'No paid or personal-use market-data provider may be configured for public prices.');
equityCheck(!is_file(dirname(__DIR__).'/app/Automation/TwelveDataEquityProvider.php'),'No commercial market-data API adapter may be included.');
equityCheck(!is_file(dirname(__DIR__).'/app/Automation/EquityDataJob.php'),'No paid-provider refresh job may remain.');
echo "European equity catalogue acceptance passed: 796 shares, ten MICs, four locales and safe disabled data defaults\n";
