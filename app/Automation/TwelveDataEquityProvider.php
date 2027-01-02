<?php
declare(strict_types=1);
namespace Quint\Automation;

/**
 * Server-side Twelve Data adapter for licensed public equity display.
 * Never exposes the API key to the browser and rejects ambiguous listings.
 */
final class TwelveDataEquityProvider
{
    public const SOURCE='Twelve Data';
    public const HOME='https://twelvedata.com/';
    private Transport $http;

    public function __construct(?Transport $http=null)
    {
        $this->http=$http??new HttpClient();
    }

    public function fetch(array $listing,string $apiKey,bool $refreshSupplementary=true,?array $priorData=null):array
    {
        $ticker=strtoupper(trim((string)($listing['symbol']??'')));
        $mic=strtoupper(trim((string)($listing['mic']??'')));
        $exchange=trim((string)($listing['exchange_name']??''));
        $issuer=trim((string)($listing['issuer']??''));
        if(!preg_match('/^[A-Z0-9][A-Z0-9.\-]{0,14}$/D',$ticker)
            ||!preg_match('/^[A-Z0-9]{4}$/D',$mic)||$exchange===''||$issuer===''
            ||strlen($apiKey)<8||strlen($apiKey)>512||preg_match('/[\r\n\0]/',$apiKey)){
            throw new \InvalidArgumentException('equity_provider_mapping_invalid');
        }

        $params=['symbol'=>$ticker,'exchange'=>$mic];
        $base='https://api.twelvedata.com/';
        $query=http_build_query($params,'','&',PHP_QUERY_RFC3986);
        $headers=['Accept: application/json','Authorization: apikey '.$apiKey];
        $seriesJson=$this->http->request($base.'time_series?'.$query.'&interval=1day&outputsize=120&order=ASC',$headers);
        $parsed=self::parseTimeSeries($seriesJson,$listing);
        $series=$parsed['series'];

        $profile=is_array($priorData['profile']??null)?$priorData['profile']:[];
        $statistics=is_array($priorData['statistics']??null)?$priorData['statistics']:[];
        $supplementaryFetchedAt=(string)($priorData['fundamentals_fetched_at']??'');
        if($refreshSupplementary){
            try{
                $profileJson=$this->http->request($base.'profile?'.$query,$headers);
                $profile=self::parseProfile($profileJson,$listing);
            }catch(\Throwable $ignored){}
            try{
                $statisticsJson=$this->http->request($base.'statistics?'.$query,$headers);
                $statistics=self::parseStatistics($statisticsJson);
            }catch(\Throwable $ignored){}
            $supplementaryFetchedAt=gmdate('Y-m-d H:i:s');
        }

        $last=$series[count($series)-1];
        $prior=$series[count($series)-2];
        $change=$prior['close']>0?(($last['close']/$prior['close'])-1)*100:null;
        return [
            'provider'=>'twelve_data',
            'symbol'=>(string)$listing['catalog_symbol'],
            'ticker'=>$ticker,
            'mic'=>$mic,
            'exchange_name'=>$exchange,
            'issuer'=>$issuer,
            'currency'=>$parsed['currency'],
            'price'=>$last['close'],
            'change_percent'=>$change,
            'observed_at'=>gmdate('Y-m-d H:i:s',$last['time']),
            'fetched_at'=>gmdate('Y-m-d H:i:s'),
            'fundamentals_fetched_at'=>$supplementaryFetchedAt,
            'source_name'=>self::SOURCE,
            'source_url'=>self::HOME,
            'series'=>$series,
            'profile'=>$profile,
            'statistics'=>$statistics,
        ];
    }

    public static function parseTimeSeries(string $json,array $listing):array
    {
        if(strlen($json)>2097152){throw new \RuntimeException('equity_provider_response_too_large');}
        $doc=json_decode($json,true,64,JSON_THROW_ON_ERROR);
        if(!is_array($doc)||isset($doc['status'])&&$doc['status']==='error'||!is_array($doc['meta']??null)||!is_array($doc['values']??null)){
            throw new \RuntimeException('equity_provider_series_unavailable');
        }
        $ticker=strtoupper((string)($listing['symbol']??''));
        $mic=strtoupper((string)($listing['mic']??''));
        $exchange=strtoupper(trim((string)($listing['exchange_name']??'')));
        $metaSymbol=strtoupper(trim((string)($doc['meta']['symbol']??'')));
        if($metaSymbol!==$ticker){throw new \RuntimeException('equity_provider_symbol_mismatch');}
        $metaExchange=strtoupper(trim((string)($doc['meta']['exchange']??'')));
        if($metaExchange!==''&&!in_array($metaExchange,[$mic,$exchange],true)){
            throw new \RuntimeException('equity_provider_exchange_mismatch');
        }
        $currency=strtoupper(trim((string)($doc['meta']['currency']??'')));
        if(!preg_match('/^[A-Z]{3}$/D',$currency)){throw new \RuntimeException('equity_provider_currency_invalid');}
        if(count($doc['values'])<2||count($doc['values'])>500){throw new \RuntimeException('equity_provider_series_length_invalid');}
        $points=[];$seen=[];
        foreach($doc['values'] as $row){
            if(!is_array($row)){throw new \RuntimeException('equity_provider_candle_invalid');}
            $date=(string)($row['datetime']??'');
            $parsed=\DateTimeImmutable::createFromFormat('!Y-m-d',$date,new \DateTimeZone('UTC'));
            if(!$parsed||$parsed->format('Y-m-d')!==$date){throw new \RuntimeException('equity_provider_date_invalid');}
            $time=$parsed->getTimestamp();
            if($time>time()+86400||isset($seen[$time])){throw new \RuntimeException('equity_provider_date_invalid');}
            $seen[$time]=true;
            $values=[];
            foreach(['open','high','low','close'] as $field){
                $raw=$row[$field]??null;
                if(!is_numeric($raw)||!is_finite((float)$raw)||(float)$raw<=0){throw new \RuntimeException('equity_provider_ohlc_invalid');}
                $values[$field]=(float)$raw;
            }
            if($values['high']<max($values['open'],$values['close'],$values['low'])
                ||$values['low']>min($values['open'],$values['close'],$values['high'])){
                throw new \RuntimeException('equity_provider_ohlc_invalid');
            }
            $volume=$row['volume']??null;
            if($volume!==null&&(!is_numeric($volume)||!is_finite((float)$volume)||(float)$volume<0)){
                throw new \RuntimeException('equity_provider_volume_invalid');
            }
            $points[]=['time'=>$time,'open'=>$values['open'],'high'=>$values['high'],'low'=>$values['low'],'close'=>$values['close'],'volume'=>$volume===null?null:(float)$volume];
        }
        usort($points,static fn(array $a,array $b):int=>$a['time']<=>$b['time']);
        foreach($points as $i=>$point){if($i>0&&$point['time']<=$points[$i-1]['time']){throw new \RuntimeException('equity_provider_series_order_invalid');}}
        return ['currency'=>$currency,'series'=>$points];
    }

    public static function parseProfile(string $json,array $listing):array
    {
        if(strlen($json)>262144){return [];}
        $doc=json_decode($json,true,32);
        if(!is_array($doc)||isset($doc['status'])&&$doc['status']==='error'){return [];}
        if(strtoupper(trim((string)($doc['symbol']??'')))!==strtoupper((string)$listing['symbol'])){return [];}
        $exchange=strtoupper(trim((string)($doc['exchange']??'')));
        if($exchange!==''&&!in_array($exchange,[strtoupper((string)$listing['mic']),strtoupper((string)$listing['exchange_name'])],true)){return [];}
        $text=static function($value,int $max=500):string{
            if(!is_string($value)&&!is_numeric($value)){return '';}
            $value=trim(strip_tags((string)$value));
            if($value===''||preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',$value)){return '';}
            return mb_substr($value,0,$max,'UTF-8');
        };
        $website=$text($doc['website']??'',2048);
        if($website!==''&&(!filter_var($website,FILTER_VALIDATE_URL)||parse_url($website,PHP_URL_SCHEME)!=='https')){$website='';}
        return array_filter([
            'name'=>$text($doc['name']??$doc['company_name']??'',255),
            'description'=>$text($doc['description']??'',3000),
            'sector'=>$text($doc['sector']??'',160),
            'industry'=>$text($doc['industry']??'',160),
            'country'=>$text($doc['country']??'',100),
            'city'=>$text($doc['city']??'',160),
            'website'=>$website,
            'employees'=>self::number($doc['employees']??null),
            'currency'=>preg_match('/^[A-Z]{3}$/D',strtoupper((string)($doc['currency']??'')))?strtoupper((string)$doc['currency']):'',
        ],static fn($v)=>$v!==''&&$v!==null);
    }

    public static function parseStatistics(string $json):array
    {
        if(strlen($json)>524288){return [];}
        $doc=json_decode($json,true,64);
        if(!is_array($doc)||isset($doc['status'])&&$doc['status']==='error'){return [];}
        $map=[
            'market_capitalization'=>'market_cap','market_cap'=>'market_cap',
            'pe_ratio'=>'pe_ratio','price_to_earnings_ratio_ttm'=>'pe_ratio','trailing_pe'=>'pe_ratio',
            'dividend_yield'=>'dividend_yield','dividend_yield_ttm'=>'dividend_yield',
            'eps_ttm'=>'eps','earnings_per_share_ttm'=>'eps',
            'beta'=>'beta','profit_margin'=>'profit_margin','net_profit_margin'=>'profit_margin',
            'return_on_equity'=>'return_on_equity','return_on_assets'=>'return_on_assets',
            'revenue_ttm'=>'revenue','total_revenue_ttm'=>'revenue',
            'debt_to_equity'=>'debt_equity','shares_outstanding'=>'shares_outstanding',
            '52_week_high'=>'week_52_high','52_week_low'=>'week_52_low',
        ];
        $flat=[];
        $walk=static function(array $node)use(&$walk,&$flat):void{
            foreach($node as $key=>$value){
                if(is_array($value)){if(array_key_exists('value',$value)){$flat[strtolower((string)$key)]=$value['value'];}else{$walk($value);}}
                elseif(is_scalar($value)){$flat[strtolower((string)$key)]=$value;}
            }
        };
        $walk($doc);
        $out=[];
        foreach($map as $source=>$target){
            if(!array_key_exists($source,$flat)||isset($out[$target])){continue;}
            $value=$flat[$source];
            if(is_numeric($value)&&is_finite((float)$value)){$out[$target]=(float)$value;}
        }
        return $out;
    }

    private static function number($value):?int
    {
        if(!is_numeric($value)||!is_finite((float)$value)||(float)$value<0||(float)$value>1000000000){return null;}
        return (int)$value;
    }
}
