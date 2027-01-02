<?php
declare(strict_types=1);
namespace Quint\Automation;

use PDO;
use Quint\Admin\Settings;
use Quint\Jobs\Scheduler;

final class EquityDataRunner
{
    public static function visitorDue(PDO $db):bool
    {
        $settings=(new Settings($db))->get('equity-data-settings');
        if(!$settings['enabled']||!$settings['external_display_authorized']||$settings['api_key']!=='configured'){return false;}
        Setup::sync($db);
        return (bool)$db->query("SELECT 1 FROM scheduled_jobs WHERE job_key='equities.refresh' AND enabled=1 AND next_run<=UTC_TIMESTAMP()")->fetchColumn();
    }

    public static function afterPage(PDO $db,?string $prioritySymbol=null):void
    {
        try{
            if(!self::visitorDue($db)){return;}
            if(session_status()===PHP_SESSION_ACTIVE){session_write_close();}
            $fallback=null;
            if(function_exists('fastcgi_finish_request')){fastcgi_finish_request();}
            elseif(function_exists('litespeed_finish_request')){litespeed_finish_request();}
            else{
                if(ob_get_level()>0){$buffer=ob_get_status();if(is_array($buffer)&&(($buffer['flags']??0)&PHP_OUTPUT_HANDLER_FLUSHABLE)){ob_flush();}}
                flush();
                $fallback=new HttpClient(microtime(true)+4);
            }
            $old=ignore_user_abort(true);
            try{
                $scheduler=new Scheduler($db,['equities.refresh'=>static fn():string=>EquityDataJob::run($db,$fallback,$prioritySymbol)]);
                $scheduler->runOne('equities.refresh');
            }finally{ignore_user_abort((bool)$old);}
        }catch(\Throwable $e){
            error_log('Quint visitor equity-data scheduler failed: '.get_class($e));
        }
    }
}
