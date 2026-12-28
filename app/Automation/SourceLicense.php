<?php
declare(strict_types=1);
namespace Quint\Automation;

final class SourceLicense
{
    public static function words(string $text):int
    {
        return preg_match_all('/[\p{L}\p{N}]+(?:[’\'-][\p{L}\p{N}]+)*/u',$text)?:0;
    }
    public static function limit(array $source,int $available):int
    {
        $chars=min(600,max(1,(int)($source['excerpt_chars']??600)));
        $percent=(int)($source['excerpt_percent']??0);
        if($percent>0){$chars=min($chars,(int)floor(max(0,$available)*min(100,$percent)/100));}
        return $chars;
    }
    // Source text only. Never invent or infer full article length from metadata.
    public static function excerpt(array $source,string $text,int $available):string
    {
        $limit=self::limit($source,$available);if($limit<1){return '';}
        $text=trim(preg_replace('/\s+/u',' ',$text)??'');
        $wordLimit=(int)($source['excerpt_words']??0);
        if($wordLimit>0&&self::words($text)>$wordLimit){
            preg_match_all('/[\p{L}\p{N}]+(?:[’\'-][\p{L}\p{N}]+)*/u',$text,$matches,PREG_OFFSET_CAPTURE);
            $next=$matches[0][$wordLimit][1]??strlen($text);$text=rtrim(substr($text,0,$next));
        }
        if(mb_strlen($text,'UTF-8')>$limit){
            $text=mb_substr($text,0,$limit,'UTF-8');
            $pos=mb_strrpos($text,' ',0,'UTF-8');
            if($pos!==false){$text=mb_substr($text,0,$pos,'UTF-8');}
            else{return '';}
        }
        return rtrim($text);
    }
    public static function permits(array $source,array $metrics):bool
    {
        $restricted=(int)($source['excerpt_chars']??600)<600||(int)($source['excerpt_words']??0)>0||(int)($source['excerpt_percent']??0)>0;
        if(!$metrics){return !$restricted;}
        $chars=(int)($metrics['chars']??0);$words=(int)($metrics['words']??0);
        $wordLimit=(int)($source['excerpt_words']??0);
        return $chars>0&&$words>0&&$chars<=self::limit($source,(int)($metrics['available']??0))&&(!$wordLimit||$words<=$wordLimit);
    }
    public static function metrics(string $body,int $available):array
    {
        return ['chars'=>mb_strlen($body,'UTF-8'),'words'=>self::words($body),'available'=>max(0,$available)];
    }
    public static function notice(string $locale):string
    {
        return [
            'en'=>'Excerpt from the linked original. Any translation is unofficial; the source institution does not guarantee its accuracy or completeness.',
            'fr'=>'Extrait de l’original accessible par le lien. Toute traduction est non officielle ; l’institution source n’en garantit ni l’exactitude ni l’exhaustivité.',
            'de'=>'Auszug aus dem verlinkten Original. Übersetzungen sind nicht offiziell; die herausgebende Institution übernimmt keine Gewähr für ihre Richtigkeit oder Vollständigkeit.',
            'nl'=>'Fragment uit het gelinkte origineel. Vertalingen zijn niet officieel; de broninstelling staat niet in voor de juistheid of volledigheid ervan.'
        ][$locale]??'';
    }
}
