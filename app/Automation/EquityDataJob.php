<?php
declare(strict_types=1);
namespace Quint\Automation;

use PDO;
use Quint\Admin\Settings;
use Quint\Content\EquityDataStore;
use Quint\Content\EuropeanSecurityMaster;

final class EquityDataJob
{
    public static function run(PDO $db,?Transport $transport=null,?string $prioritySymbol=null,bool $priorityOnly=false):string
    {
        $settings=(new Settings($db))->get('equity-data-settings',true);
        if(!$settings['enabled']||!$settings['external_display_authorized']||$settings['provider']!=='twelve_data'||trim((string)$settings['api_key'])===''){
            Events::log($db,'equities','provider_unconfigured');
            return 'disabled';
        }
        $listings=EuropeanSecurityMaster::legacyListings();
        $total=count($listings);
        if($total!==796){throw new \RuntimeException('equity_catalogue_count_unexpected');}
        $offset=EquityDataStore::cursor($db)%$total;
        $batchSize=max(1,min(100,(int)$settings['batch_size']));
        $batch=[];
        $bySymbol=[];foreach($listings as $listing){$bySymbol[$listing['catalog_symbol']]=$listing;}
        if($priorityOnly){
            if(!is_string($prioritySymbol)||!isset($bySymbol[$prioritySymbol])){throw new \InvalidArgumentException('equity_symbol_not_in_catalogue');}
            $batch=[['index'=>null,'listing'=>$bySymbol[$prioritySymbol]]];
        }else{
            for($i=0;$i<min($batchSize,$total);$i++){
                $index=($offset+$i)%$total;
                $batch[]=['index'=>$index,'listing'=>$listings[$index]];
            }
        }
        if(!$priorityOnly&&is_string($prioritySymbol)&&isset($bySymbol[$prioritySymbol])){
            $present=false;foreach($batch as $entry){if($entry['listing']['catalog_symbol']===$prioritySymbol){$present=true;break;}}
            if(!$present&&!EquityDataStore::load($db,$prioritySymbol)){
                array_unshift($batch,['index'=>null,'listing'=>$bySymbol[$prioritySymbol]]);
            }
        }
        $provider=new TwelveDataEquityProvider($transport??new HttpClient());
        $processed=0;$cycleProcessed=0;$failed=0;$timeLimited=false;
        foreach($batch as $entry){
            try{
                $prior=EquityDataStore::load($db,$entry['listing']['catalog_symbol']);
                $lastSupplementary=strtotime((string)($prior['fundamentals_fetched_at']??'').' UTC')?:0;
                $refreshSupplementary=!$prior||$lastSupplementary<time()-30*86400;
                $data=$provider->fetch($entry['listing'],(string)$settings['api_key'],$refreshSupplementary,$prior);
                EquityDataStore::save($db,$data,604800);
                Events::log($db,'equities','quote_refreshed');
            }catch(\Throwable $e){
                if($e->getMessage()==='web_time_budget'){$timeLimited=true;break;}
                ++$failed;
                Events::log($db,'equities','fetch_failed');
            }
            ++$processed;
            if($entry['index']!==null){++$cycleProcessed;EquityDataStore::saveCursor($db,($entry['index']+1)%$total);}
        }
        if($timeLimited){return 'continuing';}
        if($processed===0&&$failed===0){return 'continuing';}
        if($failed>0){return 'partial';}
        if($priorityOnly){return 'success';}
        $next=($offset+$cycleProcessed)%$total;
        return ($next===0||$processed<$batchSize)?'success':'continuing';
    }
}
