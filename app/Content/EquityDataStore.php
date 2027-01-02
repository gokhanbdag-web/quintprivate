<?php
declare(strict_types=1);
namespace Quint\Content;

use PDO;
use Quint\Admin\Settings;
use Quint\Automation\TwelveDataEquityProvider;

final class EquityDataStore
{
    public static function cacheKey(string $symbol):string
    {
        return hash('sha256','quint:equity-data:twelve-data:v1:'.strtoupper(trim($symbol)));
    }

    public static function enabled(PDO $db):bool
    {
        $settings=(new Settings($db))->get('equity-data-settings');
        return (bool)$settings['enabled']
            && (bool)$settings['external_display_authorized']
            && $settings['provider']==='twelve_data'
            && $settings['api_key']==='configured';
    }

    public static function load(PDO $db,string $symbol):?array
    {
        $symbol=strtoupper(trim($symbol));
        if(!self::enabled($db)){return null;}
        $listing=EuropeanSecurityMaster::listingByCatalogSymbol($symbol);
        if(!$listing){return null;}
        $key=self::cacheKey($symbol);
        $q=$db->prepare('SELECT payload FROM automation_cache WHERE cache_key=? AND expires_at>UTC_TIMESTAMP() LIMIT 1');
        $q->execute([$key]);$raw=$q->fetchColumn();
        if(!is_string($raw)||$raw===''){return null;}
        try{$data=json_decode($raw,true,64,JSON_THROW_ON_ERROR);}catch(\Throwable $e){return null;}
        if(!is_array($data)||($data['provider']??'')!=='twelve_data'||($data['symbol']??'')!==$symbol
            ||($data['source_name']??'')!==TwelveDataEquityProvider::SOURCE
            ||($data['source_url']??'')!==TwelveDataEquityProvider::HOME
            ||($data['ticker']??'')!==$listing['symbol']
            ||($data['mic']??'')!==$listing['mic']
            ||($data['exchange_name']??'')!==$listing['exchange_name']
            ||($data['issuer']??'')!==$listing['issuer']
            ||!preg_match('/^[A-Z]{4}$/D',(string)($data['mic']??''))
            ||!preg_match('/^[A-Z]{3}$/D',(string)($data['currency']??''))
            ||!is_numeric($data['price']??null)||!is_finite((float)$data['price'])||(float)$data['price']<=0
            ||!is_string($data['observed_at']??null)||!is_string($data['fetched_at']??null)){
            return null;
        }
        $observed=strtotime($data['observed_at'].' UTC');$fetched=strtotime($data['fetched_at'].' UTC');
        if($observed===false||$fetched===false||$observed>time()+86400||$fetched>time()+300||$fetched<time()-7*86400){return null;}
        $series=$data['series']??null;
        if(!is_array($series)||count($series)<2||count($series)>500){return null;}
        $last=0;
        foreach($series as $bar){
            if(!is_array($bar)||!isset($bar['time'],$bar['open'],$bar['high'],$bar['low'],$bar['close'])
                ||!is_int($bar['time'])||$bar['time']<=$last||$bar['time']>$observed+86400){
                return null;
            }
            foreach(['open','high','low','close'] as $field){if(!is_numeric($bar[$field])||!is_finite((float)$bar[$field])||(float)$bar[$field]<=0){return null;}}
            if((float)$bar['high']<max((float)$bar['open'],(float)$bar['close'],(float)$bar['low'])
                ||(float)$bar['low']>min((float)$bar['open'],(float)$bar['close'],(float)$bar['high'])){return null;}
            $last=$bar['time'];
        }
        $data['series']=$series;
        return $data;
    }

    public static function quotes(PDO $db,array $symbols):array
    {
        $out=[];
        foreach($symbols as $symbol=>$label){
            $quote=self::load($db,(string)$symbol);
            if($quote){$quote['label']=is_string($label)?$label:(string)$symbol;$out[$symbol]=$quote;}
        }
        return $out;
    }

    public static function save(PDO $db,array $data,int $ttlSeconds=259200):void
    {
        $symbol=strtoupper(trim((string)($data['symbol']??'')));
        if($symbol===''||!isset(EuropeanMarkets::researchCatalog()[$symbol])){throw new \InvalidArgumentException('equity_cache_symbol_invalid');}
        $payload=json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
        if(strlen($payload)>1048576){throw new \RuntimeException('equity_cache_payload_too_large');}
        $q=$db->prepare('INSERT INTO automation_cache(cache_key,payload,expires_at) VALUES (?,?,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload),expires_at=VALUES(expires_at)');
        $q->execute([self::cacheKey($symbol),$payload,gmdate('Y-m-d H:i:s',time()+max(3600,min(604800,$ttlSeconds)))]);
    }

    public static function cursor(PDO $db):int
    {
        $key=hash('sha256','quint:equity-data:twelve-data:catalogue-cursor:v1');
        $q=$db->prepare('SELECT payload FROM automation_cache WHERE cache_key=? AND expires_at>UTC_TIMESTAMP() LIMIT 1');
        $q->execute([$key]);$raw=$q->fetchColumn();
        if(!is_string($raw)){return 0;}
        $data=json_decode($raw,true);
        return is_array($data)&&is_int($data['offset']??null)&&$data['offset']>=0?$data['offset']:0;
    }

    public static function saveCursor(PDO $db,int $offset):void
    {
        $key=hash('sha256','quint:equity-data:twelve-data:catalogue-cursor:v1');
        $q=$db->prepare('INSERT INTO automation_cache(cache_key,payload,expires_at) VALUES (?,?,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload),expires_at=VALUES(expires_at)');
        $q->execute([$key,json_encode(['offset'=>max(0,$offset)],JSON_THROW_ON_ERROR),gmdate('Y-m-d H:i:s',time()+90*86400)]);
    }
}
