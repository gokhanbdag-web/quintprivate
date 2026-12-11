<?php
declare(strict_types=1);
namespace Quint\Automation;
final class EcbMarketProvider
{
    public const SOURCE='ECB statistics';
    public const URL='https://www.ecb.europa.eu/stats/policy_and_exchange_rates/euro_reference_exchange_rates/html/index.en.html';
    public const FEED='https://www.ecb.europa.eu/stats/eurofxref/eurofxref-hist-90d.xml';
    private Transport $http;
    private ?array $rates=null;
    public function __construct(Transport $http){$this->http=$http;}
    public static function supported(string $symbol):bool
    {
        return preg_match('#^EUR/(USD|GBP|CHF|JPY|CZK|DKK|HUF|PLN|RON|SEK|ISK|NOK|TRY|AUD|BRL|CAD|CNY|HKD|IDR|ILS|INR|KRW|MXN|MYR|NZD|PHP|SGD|THB|ZAR)$#D',$symbol)===1;
    }
    public static function parse(string $xml):array
    {
        if(strlen($xml)>1048576||strpos($xml,"\0")!==false||preg_match('/<!\s*(?:DOCTYPE|ENTITY)/i',$xml)){throw new \RuntimeException('ecb_invalid_xml');}
        $old=libxml_use_internal_errors(true);
        try{$doc=simplexml_load_string($xml,'SimpleXMLElement',LIBXML_NONET);if($doc===false){throw new \RuntimeException('ecb_invalid_xml');}
            $doc->registerXPathNamespace('gesmes','http://www.gesmes.org/xml/2002-08-01');
            $doc->registerXPathNamespace('ecb','http://www.ecb.int/vocabulary/2002-08-01/eurofxref');
            $days=$doc->xpath('/gesmes:Envelope/ecb:Cube/ecb:Cube[@time]');
            if(!is_array($days)||count($days)<2||count($days)>100){throw new \RuntimeException('ecb_invalid_days');}
            $out=[];$seen=[];$tz=new \DateTimeZone('UTC');
            foreach($days as $day){
                $date=(string)($day->xpath('@time')[0]??'');$d=\DateTimeImmutable::createFromFormat('!Y-m-d',$date,$tz);
                if(!$d||$d->format('Y-m-d')!==$date||$d->getTimestamp()>time()||$d->getTimestamp()<time()-110*86400||isset($seen[$date])){throw new \RuntimeException('ecb_invalid_date');}
                $seen[$date]=true;
                $rows=$day->xpath('./*[local-name()="Cube" and namespace-uri()="http://www.ecb.int/vocabulary/2002-08-01/eurofxref"]');
                if(!is_array($rows)||!$rows){throw new \RuntimeException('ecb_missing_rates');}
                foreach($rows as $row){
                    $currency=(string)($row->xpath('@currency')[0]??'');
                    $rate=(string)($row->xpath('@rate')[0]??'');
                    if(!preg_match('/^[A-Z]{3}$/D',$currency)){throw new \RuntimeException('ecb_invalid_currency');}
                    $symbol='EUR/'.$currency;
                    if(!self::supported($symbol)){continue;}
                    if(!preg_match('/^[0-9]+(?:\.[0-9]{1,8})?$/D',$rate)||!is_finite((float)$rate)||(float)$rate<=0||(float)$rate>=1000000000000||isset($out[$symbol][$d->getTimestamp()])){throw new \RuntimeException('ecb_invalid_rate');}
                    $out[$symbol][$d->getTimestamp()]=['time'=>$d->getTimestamp(),'value'=>(float)$rate];
                }
            }
            if(!$out){throw new \RuntimeException('ecb_missing_supported_rates');}
            return $out;
        }finally{libxml_clear_errors();libxml_use_internal_errors($old);}
    }
    public function fetch(string $symbol,string $key=''):array
    {
        if(!self::supported($symbol)){throw new \RuntimeException('ecb_unsupported_symbol');}
        if($this->rates===null){$this->rates=self::parse($this->http->request(self::FEED,['Accept: application/xml']));}
        $series=$this->rates[$symbol]??[];ksort($series,SORT_NUMERIC);$series=array_slice(array_values($series),-48);
        if(count($series)<2){throw new \RuntimeException('ecb_insufficient_data');}
        $last=end($series);if($last['time']<time()-7*86400){throw new \RuntimeException('ecb_stale');}
        // Date-only reference observation: midnight UTC is a storage convention, not an intraday quote time.
        return ['observed_at'=>gmdate('Y-m-d H:i:s',$last['time']),'source_name'=>self::SOURCE,'source_url'=>self::URL,'currency'=>substr($symbol,4),'price'=>$last['value'],'change_percent'=>null,'series'=>$series];
    }
}
