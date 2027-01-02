<?php
declare(strict_types=1);
namespace Quint\Automation;

use PDO;
use Quint\Admin\Settings;
use Quint\Content\EquityDataStore;
use Quint\Content\EuropeanSecurityMaster;

final class EquityDataJob
{
    public static function run(PDO $db,?Transport $transport=null,?string $prioritySymbol=null):string
    {
        $settings=(new Settings($db))->get('equity-data-settings',true);
        if(!$settings['enabled']||!$settings['external_display_authorized']||$settings['provider']!=='twelve_data'||trim((string)$settings['api_key'])===''){
            Events::log($db,'equities','provider_unconfigured');
            return 'disabled';
        }
        $listings=EuropeanSecurityMaster::legacyListings();
        $total=count($listings);
        if($total!==796){throw new \RuntimeException('equity_catalogue_count_unexpected');}
        $bySymbol=[];foreach($listings as $listing){$bySymbol[$listing['catalog_symbol']]=$listing;}
        $offset=EquityDataStore::cursor($db)%$total;
        $batchSize=max(1,min(100,(int)$settings['batch_size']));
        $batch=array_slice($listings,$offset,$batchSize);
        if($prioritySymbol!==null&&isset($bySymbol[$prioritySymbol])){
            $cached=EquityDataStore::load($db,$prioritySymbol);
            if(!$cached){$batch=array_values(array_filter($batch,static fn(array $row):bool=>$row['catalog_symbol']!==$prioritySymbol));array_unshift($batch,$bySymbol[$prioritySymbol]);}
        }
        $provider=new TwelveDataEquityProvider($transport??new HttpClient());
        $processed=0;$failed=0;$deadline=(float)(getenv('QUINT_EQUITY_JOB_DEADLINE')?:0);
        foreach($batch as $listing){
            if($deadline>0&&microtime(true)>$deadline){break;}
            try{
                $data=$provider->fetch($listing,(string)$settings['api_key']);
                EquityDataStore::save($db,$data,max(86400,(int)$settings['refresh_minutes']*180));
                Events::log($db,'equities','quote_refreshed');
            }catch(\Throwable $e){
                if($e->getMessage()==='web_time_budget'){break;}
                ++$failed;
                Events::log($db,'equities','fetch_failed');
            }
            ++$processed;
            $current=array_search($listing['catalog_symbol'],array_column($listings,'catalog_symbol'),true);
            if($current!==false){EquityDataStore::saveCursor($db,((int)$current+1)%$total);}
        }
        if($processed===0&&$failed===0){return 'continuing';}
        if($failed>0){return 'partial';}
        return min($batchSize,$total-$offset)>$processed?'continuing':'success';
    }
}
