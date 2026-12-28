<?php
declare(strict_types=1);
namespace Quint\Automation;
use PDO;
use Quint\Admin\Audit;
use Quint\Core\Locale;
final class NewsQuality
{
    public static function normalize(string $text):string
    {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u',' ',mb_strtolower(html_entity_decode(strip_tags($text),ENT_QUOTES|ENT_HTML5,'UTF-8'),'UTF-8'))??'');
    }
    public static function meaningful(string $title,string $body):bool
    {
        $t=self::normalize($title);$b=self::normalize($body);
        if($t===''||$b===''||$t===$b){return false;}
        if(str_starts_with($b,$t.' ')){$b=trim(substr($b,strlen($t)));}
        elseif(str_starts_with($t,$b.' ')){return false;}
        $words=explode(' ',$b);
        return mb_strlen($b,'UTF-8')>=80&&count($words)>=12&&count(array_unique($words))>=9;
    }
    // Never rewrite facts. Only display an explicitly abbreviated headline.
    public static function headline(string $title,int $limit=110):string
    {
        if(mb_strlen($title,'UTF-8')<=$limit){return $title;}
        $cut=mb_substr($title,0,$limit-1,'UTF-8');
        $pos=mb_strrpos($cut,' ',0,'UTF-8');
        return rtrim($pos!==false&&$pos>40?mb_substr($cut,0,$pos,'UTF-8'):$cut," ,;:-").'…';
    }
    public static function excerpt(string $body,int $limit=260):string
    {
        $body=trim(preg_replace('/\s+/u',' ',$body)??'');
        return self::headline($body,$limit);
    }
    public static function importedReviewIds(PDO $db):array
    {
        $rows=$db->query("SELECT r.id,t.locale,t.payload FROM rss_imports i JOIN admin_records r ON r.id=i.record_id AND r.section='news' AND r.enabled=1 LEFT JOIN admin_record_translations t ON t.record_id=r.id")->fetchAll();
        $groups=[];foreach($rows as $row){$groups[(int)$row['id']][$row['locale']??'']=json_decode($row['payload']??'{}',true);}
        $bad=[];foreach($groups as $id=>$texts){foreach(Locale::ALL as $l){$v=$texts[$l]??[];if(!self::meaningful((string)($v['title']??''),(string)($v['body']??''))){$bad[]=$id;break;}}}
        return $bad;
    }
    public static function review(PDO $db):int
    {
        $db->beginTransaction();
        try{
            $db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            $ids=self::importedReviewIds($db);
            $q=$db->prepare("UPDATE admin_records SET enabled=0 WHERE id=? AND section='news' AND enabled=1");
            foreach($ids as $id){$q->execute([$id]);Audit::log($db,'review','news',(string)$id);}
            if($ids){Events::log($db,'rss','quality_review');}
            $db->commit();return count($ids);
        }catch(\Throwable $e){$db->rollBack();throw $e;}
    }
}
