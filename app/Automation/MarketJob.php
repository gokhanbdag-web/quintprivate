<?php
declare(strict_types=1);
namespace Quint\Automation;
use PDO;
use Quint\Admin\Settings;
use Quint\Admin\Records;
final class MarketJob
{
    public static function refreshEcb(PDO $db,?Transport $transport=null):void
    {
        $name='quint-job-'.substr(hash('sha256',$db->query('SELECT DATABASE()')->fetchColumn().':markets.refresh'),0,40);
        $q=$db->prepare('SELECT GET_LOCK(?,0)');$q->execute([$name]);
        if((int)$q->fetchColumn()!==1){throw new \InvalidArgumentException('A market refresh is already running.');}
        try{
            $s=(new Settings($db))->get('market-settings');
            if(!$s['enabled']||$s['provider']!=='ecb'){throw new \InvalidArgumentException('Enable ECB first.');}
            self::run($db,$transport);
        }finally{$q=$db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$name]);}
    }
    public static function run(PDO $db,?Transport $transport=null):void
    {
        $settings=new Settings($db);$s=$settings->get('market-settings');if($s['provider']==='twelve-data'){$s=$settings->get('market-settings',true);}
        if(!$s['enabled']){return;}
        if(!in_array($s['provider'],['ecb','twelve-data'],true)||($s['provider']==='twelve-data'&&(!$s['license_confirmed']||$s['api_key']===''))){Events::log($db,'markets','provider_unconfigured');throw new \RuntimeException('provider_unconfigured');}
        $q=$db->query("SELECT id,payload FROM admin_records WHERE section='markets' AND enabled=1 ORDER BY id LIMIT 100");$rows=$q->fetchAll();
        $isEcb=$s['provider']==='ecb';$provider=$isEcb?new EcbMarketProvider($transport??new HttpClient()):new MarketProvider($transport??new HttpClient());$memo=[];$failed=false;
        foreach($rows as $row){
            $p=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);$symbol=$p['symbol'];if($isEcb&&!EcbMarketProvider::supported($symbol)){continue;}
            try{
                if(!array_key_exists($symbol,$memo)){
                    $cacheKey=hash('sha256',$s['provider'].':'.$symbol.':'.($isEcb?'daily-v1':hash('sha256',$s['api_key'])));
                    $c=$db->prepare('SELECT payload FROM automation_cache WHERE cache_key=? AND expires_at>UTC_TIMESTAMP()');$c->execute([$cacheKey]);$hit=$c->fetchColumn();
                    if($hit!==false){$memo[$symbol]=json_decode($hit,true,512,JSON_THROW_ON_ERROR);}
                    else{
                        $memo[$symbol]=$provider->fetch($symbol,$isEcb?'':$s['api_key']);
                        $c=$db->prepare('INSERT INTO automation_cache(cache_key,payload,expires_at) VALUES (?,?,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload),expires_at=VALUES(expires_at)');
                        $c->execute([$cacheKey,json_encode($memo[$symbol],JSON_THROW_ON_ERROR),gmdate('Y-m-d H:i:s',time()+max(60,(int)$s['refresh_minutes']*60))]);
                    }
                }
                if($memo[$symbol]===null){continue;}
                self::store($db,(int)$row['id'],$symbol,$memo[$symbol]);
            }catch(\Throwable $e){$memo[$symbol]=null;Events::log($db,'markets','fetch_failed');$failed=true;}
        }
        if($failed){throw new \RuntimeException('market_fetch_failed');}
        Events::log($db,'markets','refresh_completed');
    }
    public static function store(PDO $db,int $id,string $symbol,array $quote):void
    {
        $db->beginTransaction();
        try{
            $db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            $row=(new Records($db))->get('markets',$id);
            $settings=(new Settings($db))->get('market-settings');$source=$settings['provider']==='ecb'?EcbMarketProvider::SOURCE:'Twelve Data';
            if(!$settings['enabled']||!in_array($settings['provider'],['ecb','twelve-data'],true)||$source!==$quote['source_name']){$db->rollBack();return;}
            if(!$row||!$row['enabled']||$row['payload']['symbol']!==$symbol){$db->rollBack();return;}
            $q=$db->prepare('SELECT observed_at,source_name FROM market_snapshots WHERE record_id=? FOR UPDATE');$q->execute([$id]);$prior=$q->fetch();
            if($prior!==false&&$prior['source_name']===$quote['source_name']&&$prior['observed_at']>$quote['observed_at']){$db->rollBack();return;}
            $q=$db->prepare('INSERT INTO market_snapshots(record_id,observed_at,source_name,source_url,currency,price,change_percent,series_json) VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE observed_at=VALUES(observed_at),source_name=VALUES(source_name),source_url=VALUES(source_url),currency=VALUES(currency),price=VALUES(price),change_percent=VALUES(change_percent),series_json=VALUES(series_json)');
            $q->execute([$id,$quote['observed_at'],$quote['source_name'],$quote['source_url'],$quote['currency'],$quote['price'],$quote['change_percent'],json_encode($quote['series'],JSON_THROW_ON_ERROR)]);
            $db->commit();
        }catch(\Throwable $e){$db->rollBack();throw $e;}
    }
}
