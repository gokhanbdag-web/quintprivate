<?php
declare(strict_types=1);
namespace Quint\Automation;
use PDO;
use Quint\Admin\{Audit,Records,Settings};
use Quint\Core\Locale;

final class NewsDrafts
{
    public function __construct(private PDO $db){}
    public static function available(PDO $db):bool
    {
        try{
            $db->query('SELECT record_id FROM rss_translation_drafts LIMIT 0')->closeCursor();
            return true;
        }catch(\PDOException $e){
            if(($e->errorInfo[1]??0)!==1146){throw $e;}
            return false;
        }
    }
    public static function installMissing(PDO $db):void
    {
        if(self::available($db)){return;}
        $schema=(string)file_get_contents(dirname(__DIR__,2).'/database/schema.sql');
        foreach(explode(';',$schema) as $sql){
            if(str_starts_with(trim($sql),'CREATE TABLE IF NOT EXISTS rss_translation_drafts (')){
                $db->exec($sql);
                if(self::available($db)){return;}
            }
        }
        throw new \RuntimeException('Draft schema unavailable.');
    }
    public function begin(int $sourceId,array $item,array $source):?array
    {
        $original=[$source['language']=>['title'=>$item['title'],'body'=>$item['summary']]];
        if(!(new NewsImporter($this->db))->store($sourceId,$item,$original,$source,true)){return null;}
        $q=$this->db->prepare('SELECT record_id FROM rss_imports WHERE fingerprint=?');$q->execute([FeedParser::fingerprint($item['url'])]);
        return $this->get((int)$q->fetchColumn());
    }
    public function get(int $id):?array
    {
        $q=$this->db->prepare('SELECT d.*,i.source_id FROM rss_translation_drafts d JOIN rss_imports i ON i.record_id=d.record_id WHERE d.record_id=?');$q->execute([$id]);$row=$q->fetch();
        if(!$row){return null;}
        foreach(['item','source_snapshot','progress'] as $field){$row[$field]=json_decode($row[$field],true,512,JSON_THROW_ON_ERROR);}
        return $row;
    }
    public function pending():array
    {
        return array_map('intval',$this->db->query('SELECT record_id FROM rss_translation_drafts ORDER BY record_id')->fetchAll(PDO::FETCH_COLUMN));
    }
    private function valid(array $draft):bool
    {
        $source=(new Records($this->db))->get('rss',(int)$draft['source_id']);
        return (new Settings($this->db))->get('news-settings')['enabled']&&$source&&$source['enabled']&&!empty($source['payload']['rights'])&&$source['payload']===$draft['source_snapshot'];
    }
    private static function fields(array $draft,array $progress):array
    {
        $item=$draft['item'];$from=$draft['source_snapshot']['language'];$out=[$from=>['title'=>$item['title'],'body'=>$item['summary']]];
        foreach(array_diff(Locale::ALL,[$from]) as $to){
            foreach(['title'=>$item['title'],'body'=>$item['summary']] as $field=>$input){
                $parts=MyMemoryTranslator::segments($input);$done=$progress[$to][$field]??[];
                $out[$to][$field]=count($done)===count($parts)?mb_substr(implode(' ',$done),0,$field==='title'?220:1000,'UTF-8'):'';
            }
        }
        return $out;
    }
    // Checkpoint only completed provider calls. The record stays disabled until an atomic final commit.
    private function checkpoint(array $draft,array $progress,bool $complete=false):bool
    {
        $id=(int)$draft['record_id'];$this->db->beginTransaction();
        try{
            $this->db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            if(!$this->get($id)||!$this->valid($draft)){$this->db->rollBack();return false;}
            $texts=self::fields($draft,$progress);
            if($complete){
                foreach(Locale::ALL as $l){
                    if(!NewsQuality::meaningful($texts[$l]['title'],$texts[$l]['body'])){
                        $q=$this->db->prepare('DELETE FROM rss_translation_drafts WHERE record_id=?');$q->execute([$id]);
                        Events::log($this->db,'translation','translation_quality_failed');
                        Audit::log($this->db,'review','news',(string)$id);$this->db->commit();return false;
                    }
                }
            }
            $key='rss-'.FeedParser::fingerprint($draft['item']['url']);
            $q=$this->db->prepare('UPDATE admin_record_translations SET payload=? WHERE record_id=? AND locale=?');
            foreach($texts as $locale=>$t){
                $data=['title'=>$t['title'],'body'=>$t['body'],'slug'=>$key,'seo_title'=>$t['title'],'seo_description'=>mb_substr($t['body'],0,300,'UTF-8')];
                $q->execute([json_encode($data,JSON_THROW_ON_ERROR),$id,$locale]);
            }
            if($complete){
                $publish=(new Settings($this->db))->get('news-settings')['auto_publish'];
                $q=$this->db->prepare('UPDATE admin_records SET enabled=? WHERE id=? AND section=\'news\'');$q->execute([(int)$publish,$id]);
                $q=$this->db->prepare('UPDATE rss_imports SET imported_day=? WHERE record_id=?');$q->execute([gmdate('Y-m-d'),$id]);
                $q=$this->db->prepare('DELETE FROM rss_translation_drafts WHERE record_id=?');$q->execute([$id]);
                SourceHealth::imported($this->db,(int)$draft['source_id'],$draft['source_snapshot']);Audit::log($this->db,'import','news',(string)$id);
            }else{
                $q=$this->db->prepare('UPDATE rss_translation_drafts SET progress=? WHERE record_id=?');$q->execute([json_encode($progress,JSON_THROW_ON_ERROR),$id]);
            }
            $this->db->commit();return true;
        }catch(\Throwable $e){if($this->db->inTransaction()){$this->db->rollBack();}throw $e;}
    }
    private bool $advanced=false;
    public function madeProgress():bool{return $this->advanced;}
    public function resume(array $draft,AzureTranslator|MyMemoryTranslator $translator):bool
    {
        if(!$this->valid($draft)){return false;}
        $progress=$draft['progress'];$from=$draft['source_snapshot']['language'];$item=$draft['item'];
        foreach(array_diff(Locale::ALL,[$from]) as $to){
            foreach(['title'=>$item['title'],'body'=>$item['summary']] as $field=>$input){
                foreach(MyMemoryTranslator::segments($input) as $i=>$part){
                    if(isset($progress[$to][$field][$i])){continue;}
                    // A deletion, manual save or source permission change cancels further work.
                    if(!$this->get((int)$draft['record_id'])||!$this->valid($draft)){return false;}
                    $progress[$to][$field][$i]=$translator->translatePart($from,$to,$part);
                    if(!$this->checkpoint($draft,$progress)){return false;}
                    $this->advanced=true;
                }
            }
        }
        $saved=$this->checkpoint($draft,$progress,true);
        if($saved){$this->advanced=true;}
        return $saved;
    }
}
