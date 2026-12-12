<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('QUINT_ALLOW_HTTP')!=='1'||!getenv('QUINT_STORAGE_DIR')){exit(1);}
require dirname(__DIR__).'/bootstrap.php';
use Quint\Core\{Database,Storage};
use Quint\Admin\Settings;
use Quint\Content\EuropeanMarkets;
$db=Database::connect(Storage::config());$settings=new Settings($db);
function equityCheck(bool $ok,string $message):void{if(!$ok){throw new RuntimeException($message);}}
$initial=$settings->get('european-markets');
equityCheck(!$initial['enabled']&&count(EuropeanMarkets::symbols($initial))===4,'Safe defaults and four unique indices');
foreach(['en','fr','de','nl'] as $locale){
    foreach(['hero','ticker','overview'] as $kind){
        $widget=EuropeanMarkets::config($kind,$locale,$initial);
        equityCheck($widget['config']['locale']===$locale,'Localized widget configuration');
        $json=json_encode($widget['config'],JSON_THROW_ON_ERROR);
        equityCheck(strpos($json,'CBOEEU:BEZ50P')!==false&&strpos($json,'EUR/USD')===false&&strpos($json,'EUR/GBP')===false,'Equities only');
    }
}
$invalid=false;try{$settings->save('european-markets',['symbol_one'=>'FX:EURUSD']);}catch(InvalidArgumentException $e){$invalid=true;}
equityCheck($invalid,'Non-equity or arbitrary embed symbol rejected');
$settings->save('european-markets',['enabled'=>'1']);
equityCheck($settings->get('european-markets')['enabled']===1,'Authenticated setting persistence');
echo "European equity widget configuration acceptance passed\n";
