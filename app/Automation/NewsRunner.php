<?php
declare(strict_types=1);
namespace Quint\Automation;

use PDO;
use Quint\Admin\Settings;
use Quint\Jobs\Scheduler;

final class NewsRunner
{
    // The web path never executes SMTP, maintenance or market jobs.
    private static function scheduler(PDO $db,?Transport $transport=null):Scheduler
    {
        $http=$transport??new HttpClient(microtime(true)+40);
        return new Scheduler($db,['rss.import'=>static function()use($db,$http):void{NewsJob::run($db,$http);}]);
    }
    public static function manual(PDO $db,?Transport $transport=null):string
    {
        Setup::sync($db);
        return self::scheduler($db,$transport)->runOne('rss.import',true);
    }
    public static function visitorDue(PDO $db):bool
    {
        $s=new Settings($db);$news=$s->get('news-settings');
        if(!$news['enabled']||!$news['visitor_scheduler']||!$s->get('translation')['enabled']){return false;}
        if((new NewsImporter($db))->countToday()>=min(5,(int)$news['daily_limit'])){return false;}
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
            if(function_exists('fastcgi_finish_request')){fastcgi_finish_request();}
            elseif(function_exists('litespeed_finish_request')){litespeed_finish_request();}
            $old=ignore_user_abort(true);
            try{self::visitor($db);}finally{ignore_user_abort((bool)$old);}
        }catch(\Throwable $e){error_log('Quint visitor news scheduler failed: '.get_class($e));}
    }
}
