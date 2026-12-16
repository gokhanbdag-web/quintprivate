<?php
declare(strict_types=1);
namespace Quint\Automation;
final class ArticleExcerpt
{
    // Explicit opt-in, only official Federal Reserve press-release HTML.
    public static function allowed(string $feed,string $article):bool
    {
        try{
            if(HttpClient::host($feed)!=='www.federalreserve.gov'||HttpClient::host($article)!=='www.federalreserve.gov'){return false;}
        }catch(\Throwable $e){return false;}
        $p=parse_url($article);
        return !isset($p['query'])&&preg_match('#^/newsevents/pressreleases/[a-z0-9]+\.htm$#D',$p['path']??'')===1;
    }
    public static function extract(string $html,string $title):string
    {
        if(!class_exists(\DOMDocument::class)){throw new \RuntimeException('article_dom_unavailable');}
        if(strlen($html)>1048576){return '';}
        $doc=new \DOMDocument();$old=libxml_use_internal_errors(true);
        try{
            if(!$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING)){return '';}
            $xpath=new \DOMXPath($doc);$parts=[];
            foreach($xpath->query('//*[@id="article"]//p[not(ancestor::aside) and not(ancestor::footer) and not(ancestor::nav)]')?:[] as $p){
                $text=trim(preg_replace('/\s+/u',' ',$p->textContent)??'');
                if(preg_match('/^(for media inquiries|for immediate release|last update|related information|media contacts)/i',$text)){continue;}
                if(mb_strlen($text,'UTF-8')<60||NewsQuality::normalize($title)===NewsQuality::normalize($text)){continue;}
                $parts[]=$text;
                if(mb_strlen(implode(' ',$parts),'UTF-8')>=600){break;}
            }
            return NewsQuality::excerpt(implode("\n\n",$parts),600);
        }finally{libxml_clear_errors();libxml_use_internal_errors($old);}
    }
}
