<?php
declare(strict_types=1);
namespace Quint\Automation;
final class MarketProvider
{
    private Transport $http;
    public function __construct(Transport $http){$this->http=$http;}
    public function fetch(string $symbol,string $key):array
    {
        if($key===''||!preg_match('#^[a-zA-Z0-9._:/ &-]{1,80}$#D',$symbol)){throw new \RuntimeException('market_configuration');}
        $url='https://api.twelvedata.com/time_series?'.http_build_query(['symbol'=>$symbol,'interval'=>'1h','outputsize'=>48,'timezone'=>'UTC','apikey'=>$key]);
        return self::parse(json_decode($this->http->request($url),true,512,JSON_THROW_ON_ERROR),$symbol);
    }
    public static function parse(array $data,string $symbol):array
    {
        if(($data['status']??'')==='error'||!is_array($data['values']??null)||count($data['values'])<2||count($data['values'])>48||strcasecmp((string)($data['meta']['symbol']??''),$symbol)!==0){throw new \RuntimeException('market_invalid_response');}
        $currency=strtoupper((string)($data['meta']['currency']??''));
        if(!preg_match('/^[A-Z]{3,12}$/D',$currency)){throw new \RuntimeException('market_currency_missing');}
        $series=[];$zone=new \DateTimeZone('UTC');
        foreach($data['values'] as $v){
            $date=(string)($v['datetime']??'');$d=\DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$date,$zone);
            $price=$v['close']??null;
            if(!$d||$d->format('Y-m-d H:i:s')!==$date||$d->getTimestamp()>time()||!is_numeric($price)||!is_finite((float)$price)||(float)$price<=0||(float)$price>=1000000000000){throw new \RuntimeException('market_invalid_point');}
            // Intraday timestamps are candle starts; exclude incomplete hourly bars.
            if($d->getTimestamp()+3600>time()){continue;}
            if(isset($series[$d->getTimestamp()+3600])){throw new \RuntimeException('market_duplicate_time');}
            $series[$d->getTimestamp()+3600]=['time'=>$d->getTimestamp()+3600,'value'=>(float)$price];
        }
        if(count($series)<2){throw new \RuntimeException('market_insufficient_completed_bars');}
        ksort($series,SORT_NUMERIC);$series=array_values($series);$last=end($series);
        if($last['time']<time()-7*86400){throw new \RuntimeException('market_stale');}
        return ['observed_at'=>gmdate('Y-m-d H:i:s',$last['time']),'source_name'=>'Twelve Data','source_url'=>'https://twelvedata.com/','currency'=>$currency,'price'=>$last['value'],'change_percent'=>null,'series'=>$series];
    }
}
