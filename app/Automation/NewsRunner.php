<?php
declare(strict_types=1);
namespace Quint\Automation;

use PDO;
use Quint\Admin\Settings;
use Quint\Jobs\Scheduler;

final class NewsRunner
{
    // The web path never executes SMTP, maintenance or market jobs.
    private static function scheduler(PDO $db,?Transport $transport=null,?string &$reason=null):Scheduler
    {
        $http=$transport??new HttpClient(microtime(true)+12);
        return new Scheduler($db,['rss.import'=>static function()use($db,$http,&$reason):string{
            $drafts=new NewsDrafts($db);
            try{return NewsJob::run($db,$http,$drafts);}
            catch(\Throwable $e){
                $code=$e->getMessage();
                if($code==='web_time_budget'){
                    return $drafts->madeProgress()?'continuing':'time_limit';
                }
                if($e instanceof HttpFailure){
                    $reason=$e->status===429?'rate_limit':($e->kind==='timeout'?'provider_timeout':'transport');
                }elseif(in_array($code,['translation_disabled','no_sources','feed_failed','mymemory_response_failed','translation_incomplete','f0_not_verified','f0_verification_unconfigured'],true)){
                    $reason=$code;
                }
                throw $e;
            }
        }]);
    }
    public static function manual(PDO $db,?Transport $transport=null,?string &$reason=null):string
    {
        $reason=null;
        Setup::sync($db);
        return self::scheduler($db,$transport,$reason)->runOne('rss.import',true);
    }
    public static function visitorDue(PDO $db):bool
    {
        $s=new Settings($db);$news=$s->get('news-settings');
        if(!$news['enabled']||!$news['visitor_scheduler']||!$s->get('translation')['enabled']){return false;}
        return (bool)$db->query("SELECT 1 FROM scheduled_jobs WHERE job_key='rss.import' AND enabled=1 AND next_run<=UTC_TIMESTAMP()")->fetchColumn();
    }
    public static function visitor(PDO $db,?Transport $transport=null):string
    {
        if(!self::visitorDue($db)){return 'not_due';}
        return self::scheduler($db,$transport)->runOne('rss.import');
    }
    // Called only after a successful public HTML render, not from a public job endpoint.
    public static function afterPage(PDO $db):void
    {
        try{
            if(!self::visitorDue($db)){return;}
            if(session_status()===PHP_SESSION_ACTIVE){session_write_close();}
            // Prefer releasing the response before network calls when the SAPI supports it.
            $fallback=null;
            if(function_exists('fastcgi_finish_request')){fastcgi_finish_request();}
            elseif(function_exists('litespeed_finish_request')){litespeed_finish_request();}
            else{
                // Shared hosts without response finalization must keep visitor work strictly bounded.
                if(ob_get_level()>0){$buffer=ob_get_status();if(is_array($buffer)&&(($buffer['flags']??0)&PHP_OUTPUT_HANDLER_FLUSHABLE)){ob_flush();}}
                flush();
                $fallback=new HttpClient(microtime(true)+4);
            }
            $old=ignore_user_abort(true);
            try{self::visitor($db,$fallback);}finally{ignore_user_abort((bool)$old);}
        }catch(\Throwable $e){error_log('Quint visitor news scheduler failed: '.get_class($e));}
    }
}
