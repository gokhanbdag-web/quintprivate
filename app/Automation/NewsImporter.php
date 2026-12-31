<?php
declare(strict_types=1);
namespace Quint\Automation;
use PDO;
use Quint\Admin\Records;
use Quint\Admin\Settings;
use Quint\Admin\Audit;
use Quint\Core\Locale;

final class NewsImporter
{
    private PDO $db;
    public function __construct(PDO $db){$this->db=$db;}
    public function countToday():int
    {
        return NewsDailyQuota::stats($this->db)['used'];
    }
    public function known(array $item):bool
    {
        $fingerprint=FeedParser::fingerprint($item['url']);$title=self::titleHash($item['title']);
        $q=$this->db->prepare('SELECT 1 FROM rss_imports WHERE fingerprint=? OR title_hash=?');$q->execute([$fingerprint,$title]);
        if($q->fetchColumn()){return true;}
        // Respect manually entered articles as well as automatic imports.
        $q=$this->db->query("SELECT payload FROM admin_records WHERE section='news'");
        foreach($q->fetchAll() as $row){$p=json_decode($row['payload'],true);if(!empty($p['source_url'])&&FeedParser::fingerprint($p['source_url'])===$fingerprint){return true;}}
        return false;
    }
    private static function titleHash(string $title):string
    {
        return hash('sha256',mb_strtolower(trim(preg_replace('/\s+/u',' ',$title)??''),'UTF-8'));
    }
    public function store(int $sourceId,array $item,array $translated,?array $expectedSource=null,bool $draft=false):bool
    {
        $fingerprint=FeedParser::fingerprint($item['url']);$title=self::titleHash($item['title']);
        if(!$draft){foreach(Locale::ALL as $l){
            if(!is_string($translated[$l]['title']??null)||trim($translated[$l]['title'])===''||!is_string($translated[$l]['body']??null)||trim($translated[$l]['body'])===''||!NewsQuality::meaningful($translated[$l]['title'],$translated[$l]['body'])){throw new \RuntimeException('translation_incomplete');}
        }}
        $this->db->beginTransaction();
        try{
            // Serialize with administrative edits and all imports.
            $this->db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            $settings=(new Settings($this->db))->get('news-settings');
            $source=(new Records($this->db))->get('rss',$sourceId);
            if(!$settings['enabled']||!$source||!$source['enabled']||!$source['payload']['rights']||$this->known($item)){$this->db->rollBack();return false;}
            if($expectedSource!==null&&$source['payload']!==$expectedSource){$this->db->rollBack();return false;}
            if(!empty($item['enriched'])&&(empty($source['payload']['article_rights'])||empty($source['payload']['article_scope'])||!ArticleExcerpt::allowed($source['payload']['article_scope'],$item['url']))){$this->db->rollBack();return false;}
            $metrics=SourceLicense::metrics($item['summary'],(int)($item['available_chars']??0));
            if(!SourceLicense::permits($source['payload'],$metrics)||($translated[$source['payload']['language']]['body']??null)!==$item['summary']||($translated[$source['payload']['language']]['title']??null)!==$item['title']){$this->db->rollBack();return false;}
            $language=$source['payload']['language'];$name=$source['translations'][$language]['title']??'';
            if($name===''){throw new \RuntimeException('source_name_missing');}
            $key='rss-'.$fingerprint;
            $payload=['category'=>$source['payload']['category'],'source'=>$name,'source_url'=>$item['url'],'published_at'=>$item['published_at'],'license_metrics'=>$metrics,'source_language'=>$language,'source_feed_url'=>$source['payload']['url']];
            $issuerSymbol=(string)($source['payload']['issuer_symbol']??'');
            if($issuerSymbol!==''&&isset(\\Quint\\Content\\EuropeanMarkets::researchCatalog()[$issuerSymbol])){$payload['issuer_symbol']=$issuerSymbol;}
            if(!empty($item['enriched'])){$payload['enriched_url']=$item['url'];}
            $q=$this->db->prepare("INSERT INTO admin_records(section,record_key,enabled,payload) VALUES ('news',?,?,?)");
            $q->execute([$key,$draft?0:(int)$settings['auto_publish'],json_encode($payload,JSON_THROW_ON_ERROR)]);$id=(int)$this->db->lastInsertId();
            $q=$this->db->prepare('INSERT INTO admin_record_translations(record_id,locale,payload) VALUES (?,?,?)');
            foreach(Locale::ALL as $l){
                $t=$translated[$l]??['title'=>'','body'=>''];$data=['title'=>$t['title'],'body'=>$t['body'],'slug'=>$key,'seo_title'=>$t['title'],'seo_description'=>mb_substr($t['body'],0,300,'UTF-8')];
                $q->execute([$id,$l,json_encode($data,JSON_THROW_ON_ERROR)]);
            }
            $q=$this->db->prepare('INSERT INTO rss_imports(fingerprint,title_hash,source_id,record_id,imported_day) VALUES (?,?,?,?,?)');
            $q->execute([$fingerprint,$title,$sourceId,$id,gmdate('Y-m-d')]);
            if($draft){
                $q=$this->db->prepare('INSERT INTO rss_translation_drafts(record_id,item,source_snapshot,progress) VALUES (?,?,?,?)');
                $q->execute([$id,json_encode($item,JSON_THROW_ON_ERROR),json_encode($source['payload'],JSON_THROW_ON_ERROR),'{}']);
                Audit::log($this->db,'draft','news',(string)$id);
            }else{SourceHealth::imported($this->db,$sourceId,$source['payload']);Audit::log($this->db,'import','news',(string)$id);}
            $this->db->commit();return true;
        }catch(\Throwable $e){$this->db->rollBack();throw $e;}
    }
}
