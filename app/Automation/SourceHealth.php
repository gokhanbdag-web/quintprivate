<?php
declare(strict_types=1);
namespace Quint\Automation;
use PDO;
use Quint\Admin\Records;

final class SourceHealth
{
    private static function key(int $id,string $kind):string{return 'automation.rss.'.$kind.'.'.$id;}
    private static function put(PDO $db,int $id,string $kind,array $value):void
    {
        $q=$db->prepare('INSERT INTO settings(setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
        $q->execute([self::key($id,$kind),json_encode($value,JSON_THROW_ON_ERROR)]);
    }
    private static function get(PDO $db,int $id,string $kind):array
    {
        $q=$db->prepare('SELECT setting_value FROM settings WHERE setting_key=?');$q->execute([self::key($id,$kind)]);
        return json_decode((string)$q->fetchColumn(),true)?:[];
    }
    public static function fingerprint(array $source):string{return hash('sha256',json_encode($source,JSON_THROW_ON_ERROR));}
    public static function diagnostic(\Throwable $error):array
    {
        if($error instanceof HttpFailure){return ['code'=>$error->kind,'http'=>$error->status,'curl'=>$error->curlCode];}
        $code=$error->getMessage();
        $allowed=['dns_failed','blocked_address','invalid_url','invalid_host','invalid_header','response_limit','http_init','http_failed','unsafe_xml','invalid_xml','not_rss','web_time_budget'];
        return ['code'=>in_array($code,$allowed,true)?$code:'feed_failed','http'=>0,'curl'=>0];
    }
    public static function feed(PDO $db,int $id,array $source,bool $ok,int $count,string $origin,array $diagnostic=[],int $elapsedMs=0):void
    {
        self::put($db,$id,'health',['fingerprint'=>self::fingerprint($source),'status'=>$ok?'ok':'failed','checked_at'=>gmdate('Y-m-d H:i:s'),'items'=>$count,'origin'=>$origin,'diagnostic'=>$diagnostic,'elapsed_ms'=>$elapsedMs]);
    }
    public static function imported(PDO $db,int $id,array $source):void
    {
        self::put($db,$id,'import',['fingerprint'=>self::fingerprint($source),'at'=>gmdate('Y-m-d H:i:s')]);
    }
    public static function status(PDO $db,int $id,array $source,bool $drafts=true):array
    {
        $health=self::get($db,$id,'health');$last=self::get($db,$id,'import');$hash=self::fingerprint($source);
        if(($health['fingerprint']??'')!==$hash){$health=[];}
        if(($last['fingerprint']??'')!==$hash){$last=[];}
        $sql=$drafts?'SELECT COUNT(*) FROM rss_imports i LEFT JOIN rss_translation_drafts d ON d.record_id=i.record_id WHERE i.source_id=? AND i.imported_day=? AND d.record_id IS NULL'
            :'SELECT COUNT(*) FROM rss_imports WHERE source_id=? AND imported_day=?';
        $q=$db->prepare($sql);$q->execute([$id,gmdate('Y-m-d')]);
        return ['status'=>($health['status']??'untested')==='ok'&&($health['items']??0)===0?'no_recent_items':($health['status']??'untested'),'checked_at'=>$health['checked_at']??'','items'=>$health['items']??0,'origin'=>$health['origin']??'','last_import'=>$last['at']??'','today'=>(int)$q->fetchColumn(),'diagnostic'=>$health['diagnostic']??[],'elapsed_ms'=>$health['elapsed_ms']??0];
    }
    public static function probe(PDO $db,int $id,?Transport $http=null):array
    {
        $record=(new Records($db))->get('rss',$id);
        if(!$record||empty($record['payload']['url'])){throw new \InvalidArgumentException('Save a valid feed URL first.');}
        $source=$record['payload'];$http=$http??new HttpClient(microtime(true)+20);
        $result=['fingerprint'=>self::fingerprint($source),'status'=>'failed','items'=>0,'preview'=>[]];
        $started=microtime(true);
        try{$items=FeedParser::parse($http->request($source['url']));}
        catch(\Throwable $e){$result['diagnostic']=self::diagnostic($e);self::feed($db,$id,$source,false,0,'manual',$result['diagnostic'],(int)round((microtime(true)-$started)*1000));return $result;}
        $result['status']='ok';$result['items']=count($items);
        self::feed($db,$id,$source,true,count($items),'manual',[],(int)round((microtime(true)-$started)*1000));
        // A connection test is permitted on an inactive record. Content preview requires confirmed reuse.
        if(empty($source['rights'])){return $result;}
        foreach(array_slice($items,0,12) as $item){
            $body=$item['summary'];$available=(int)($item['available_chars']??0);
            if((!NewsQuality::meaningful($item['title'],$body)||((int)($source['excerpt_percent']??0)>0&&!NewsQuality::meaningful($item['title'],SourceLicense::excerpt($source,$body,$available))))&&!empty($source['article_rights'])&&!empty($source['article_scope'])&&ArticleExcerpt::allowed($source['article_scope'],$item['url'])){
                try{$body=ArticleExcerpt::extract($http->request($item['url']),$item['title'],$available);}catch(\Throwable $e){continue;}
            }
            $body=SourceLicense::excerpt($source,$body,$available);
            if(!NewsQuality::meaningful($item['title'],$body)||!FinanceFilter::matches($item['title'],$body)){continue;}
            $result['preview'][]=['title'=>$item['title'],'body'=>$body,'url'=>$item['url']];
            if(count($result['preview'])>=3){break;}
        }
        return $result;
    }
    public static function remove(PDO $db,int $id):void
    {
        $q=$db->prepare('DELETE FROM settings WHERE setting_key IN (?,?)');$q->execute([self::key($id,'health'),self::key($id,'import')]);
    }
}

