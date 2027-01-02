<?php
declare(strict_types=1);
namespace Quint\Automation;

use PDO;
use Quint\Admin\Settings;
use Quint\Content\EquityDataStore;
use Quint\Content\EuropeanSecurityMaster;

final class EquityDataJob
{
    public static function run(PDO $db,?Transport $transport=null):string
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
        for($i=0;$i<min($batchSize,$total);$i++){
            $index=($offset+$i)%$total;
            $batch[]=['index'=>$index,'listing'=>$listings[$index]];
        }
        $provider=new TwelveDataEquityProvider($transport??new HttpClient());
        $processed=0;$failed=0;
        foreach($batch as $entry){
            try{
                $data=$provider->fetch($entry['listing'],(string)$settings['api_key']);
                EquityDataStore::save($db,$data,max(86400,(int)$settings['refresh_minutes']*180));
                Events::log($db,'equities','quote_refreshed');
            }catch(\Throwable $e){
                if($e->getMessage()==='web_time_budget'){break;}
                ++$failed;
                Events::log($db,'equities','fetch_failed');
            }
            ++$processed;
            EquityDataStore::saveCursor($db,($entry['index']+1)%$total);
        }
        if($processed===0&&$failed===0){return 'continuing';}
        if($failed>0){return 'partial';}
        $next=($offset+$processed)%$total;
        return ($next===0||$processed<$batchSize)?'success':'continuing';
    }
}
