<?php
declare(strict_types=1);
namespace Quint\Automation;
use PDO;
use Quint\Admin\Settings;
use Quint\Admin\Records;
final class NewsJob
{
    public static function run(PDO $db,?Transport $transport=null):void
    {
        $settings=new Settings($db);$news=$settings->get('news-settings');
        if(!$news['enabled']){return;}
        if((new NewsImporter($db))->countToday()>=min(5,(int)$news['daily_limit'])){return;}
        $translation=$settings->get('translation',true);
        if(!$translation['enabled']){Events::log($db,'rss','translation_disabled');throw new \RuntimeException('translation_disabled');}
        $http=$transport??new HttpClient();$translator=$translation['provider']==='mymemory'?new MyMemoryTranslator($db,$translation,$http):new AzureTranslator($db,$translation,$http);$importer=new NewsImporter($db);$records=new Records($db);
        $limit=min(5,(int)$news['daily_limit']);$failed=false;$eligible=false;
        $q=$db->query("SELECT id FROM admin_records WHERE section='rss' AND enabled=1 ORDER BY sort_order,id LIMIT 20");
        foreach($q->fetchAll() as $ref){
            if($importer->countToday()>=$limit){break;}
            $source=$records->get('rss',(int)$ref['id']);
            if(!$source||!$source['payload']['rights']){continue;}$eligible=true;
            try{$items=FeedParser::parse($http->request($source['payload']['url']));}
            catch(\Throwable $e){Events::log($db,'rss','feed_failed');$failed=true;continue;}
            foreach($items as $item){
                if($importer->countToday()>=$limit){break;}
                if($importer->known($item)){continue;}
                try{
                    $texts=$translator->translate($source['payload']['language'],$item['title'],$item['summary']);
                    if($importer->store((int)$ref['id'],$item,$texts)){Events::log($db,'rss','imported');}
                }catch(\Throwable $e){Events::log($db,'translation',in_array($e->getMessage(),['quota_exhausted','f0_not_verified','f0_verification_unconfigured','translation_incomplete','mymemory_response_failed'],true)?$e->getMessage():'translation_failed');throw new \RuntimeException('translation_failed');}
            }
        }
        if(!$eligible){Events::log($db,'rss','no_sources');throw new \RuntimeException('no_sources');}
        if($failed){throw new \RuntimeException('feed_failed');}
    }
}
