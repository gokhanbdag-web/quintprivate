<?php
declare(strict_types=1);
namespace Quint\Automation;
use PDO;
use Quint\Admin\Settings;
use Quint\Admin\Records;

final class NewsJob
{
    public static function run(PDO $db,?Transport $transport=null,?NewsDrafts $drafts=null):string
    {
        NewsQuality::review($db);
        $settings=new Settings($db);$news=$settings->get('news-settings');
        if(!$news['enabled']){return 'disabled';}
        $importer=new NewsImporter($db);$web=$drafts!==null;$drafts??=new NewsDrafts($db);
        $translation=$settings->get('translation',true);
        if(!$translation['enabled']){Events::log($db,'rss','translation_disabled');throw new \RuntimeException('translation_disabled');}
        $http=$transport??new HttpClient();
        $translator=$translation['provider']==='mymemory'?new MyMemoryTranslator($db,$translation,$http):new AzureTranslator($db,$translation,$http);
        // Resume the oldest eligible draft before scanning new feed entries, even if the item aged out of the feed.
        foreach($drafts->pending() as $id){
            $draft=$drafts->get($id);
            if(!$draft){continue;}
            try{if($drafts->resume($draft,$translator)){Events::log($db,'rss','imported');}}
            catch(\Throwable $e){if(self::translationFailure($db,$e)){return 'quota';}throw $e;}
        }
        $records=new Records($db);$failed=false;$healthy=false;$eligible=false;$queues=[];
        foreach(SourceRotation::sources($db) as $ref){
            $id=(int)$ref['id'];$source=$records->get('rss',$id);
            if(!$source||!$source['enabled']||empty($source['payload']['rights'])){continue;}
            $eligible=true;$queues[$id]=['source'=>$source['payload'],'items'=>null,'offset'=>0,'done'=>false];
        }
        if(!$eligible){Events::log($db,'rss','no_sources');throw new \RuntimeException('no_sources');}
        // One successful import per source per round. Lazy fetch; persistent cursor survives a web deadline.
        do{
            $remaining=false;
            foreach($queues as $id=>&$queue){
                if($queue['done']){continue;}
                SourceRotation::attempted($db,$id);
                $source=$queue['source'];
                if($queue['items']===null){
                    $started=microtime(true);
                    try{$queue['items']=FeedParser::parse($http->request($source['url']));$healthy=true;SourceHealth::feed($db,$id,$source,true,count($queue['items']),'import',[],(int)round((microtime(true)-$started)*1000));}
                    catch(\Throwable $e){
                        if($e->getMessage()==='web_time_budget'){throw $e;}
                        SourceHealth::feed($db,$id,$source,false,0,'import',SourceHealth::diagnostic($e),(int)round((microtime(true)-$started)*1000));Events::log($db,'rss','feed_failed');$failed=true;$queue['done']=true;continue;
                    }
                }
                // Bound work per source/round so a noisy feed does not monopolize other sources.
                for($attempt=0;$attempt<8&&isset($queue['items'][$queue['offset']]);$attempt++){
                    $item=$queue['items'][$queue['offset']++];
                    if($importer->known($item)){Events::log($db,'rss','duplicate_skipped');continue;}
                    $available=(int)($item['available_chars']??0);
                    if(!NewsQuality::meaningful($item['title'],$item['summary'])||((int)($source['excerpt_percent']??0)>0&&!NewsQuality::meaningful($item['title'],SourceLicense::excerpt($source,$item['summary'],$available)))){
                        if(!empty($source['article_rights'])&&!empty($source['article_scope'])&&ArticleExcerpt::allowed($source['article_scope'],$item['url'])){
                            try{$item['summary']=ArticleExcerpt::extract($http->request($item['url']),$item['title'],$available);$item['enriched']=true;}
                            catch(\Throwable $e){
                                if($e->getMessage()==='web_time_budget'){throw $e;}
                                Events::log($db,'rss',$e->getMessage()==='article_dom_unavailable'?'article_dom_unavailable':'article_fetch_failed');continue;
                            }
                        }
                        if(!NewsQuality::meaningful($item['title'],$item['summary'])){Events::log($db,'rss','thin_article_skipped');continue;}
                    }
                    $item['summary']=SourceLicense::excerpt($source,$item['summary'],$available);$item['available_chars']=$available;
                    if(!NewsQuality::meaningful($item['title'],$item['summary'])){Events::log($db,'rss','license_excerpt_skipped');continue;}
                    if(!FinanceFilter::matches($item['title'],$item['summary'])){Events::log($db,'rss','non_financial_skipped');continue;}
                    try{
                        $draft=$drafts->begin($id,$item,$source);
                        if($draft&&$drafts->resume($draft,$translator)){Events::log($db,'rss','imported');break;}
                    }catch(\Throwable $e){if(self::translationFailure($db,$e)){return 'quota';}throw $e;}
                }
                $queue['done']=!isset($queue['items'][$queue['offset']]);
                if(!$queue['done']){$remaining=true;}
            }
            unset($queue);
        }while($remaining);
        unset($queue);
        if($failed&&(!$web||(!$healthy&&!$drafts->madeProgress()))){throw new \RuntimeException('feed_failed');}
        return $failed?'partial':'success';
    }
    private static function translationFailure(PDO $db,\Throwable $e):bool
    {
        $code=$e->getMessage();
        Events::log($db,'translation',in_array($code,['quota_exhausted','f0_not_verified','f0_verification_unconfigured','translation_incomplete','mymemory_response_failed','translation_quality_failed','web_time_budget'],true)?$code:'translation_failed');
        // Quota exhaustion is an expected pause, not a failed or partially published article.
        return $code==='quota_exhausted';
    }
}
