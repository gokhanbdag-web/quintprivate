<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){exit(1);}
require dirname(__DIR__).'/bootstrap.php';
use Quint\Automation\{EcbMarketProvider,HttpClient};
try{
    $provider=new EcbMarketProvider(new HttpClient());
    foreach(['EUR/USD','EUR/GBP','EUR/CHF'] as $symbol){
        $q=$provider->fetch($symbol);
        if(count($q['series'])<2||$q['source_name']!==EcbMarketProvider::SOURCE||$q['currency']!==substr($symbol,4)){throw new RuntimeException('Invalid live result');}
        echo "ECB live ".$symbol." date=".substr($q['observed_at'],0,10)." observations=".count($q['series'])."\n";
    }
    echo "ECB live HTTPS provider verification passed\n";
}catch(Throwable $e){fwrite(STDERR,"ECB live HTTPS provider verification failed: ".$e->getMessage()."\n");exit(1);}
