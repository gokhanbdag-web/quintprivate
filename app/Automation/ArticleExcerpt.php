<?php
declare(strict_types=1);
namespace Quint\Automation;

final class ArticleExcerpt
{
    // A new explicit HTTPS origin/path scope is required; old boolean grants do not expand.
    private static function path(string $url):string
    {
        $path=parse_url($url,PHP_URL_PATH)?:'/';
        if(!preg_match('#^/[a-zA-Z0-9._~/-]*$#D',$path)||str_contains($path,'//')||preg_match('#(?:^|/)\.{1,2}(?:/|$)#D',$path)){throw new \InvalidArgumentException('Unsafe article path.');}
        return $path;
    }
    public static function validateScope(string $scope):void
    {
        HttpClient::host($scope);
        if(parse_url($scope,PHP_URL_QUERY)!==null||!str_ends_with(self::path($scope),'/')){throw new \InvalidArgumentException('Article scope must be an HTTPS origin or directory ending in /.');}
    }
    public static function allowed(string $scope,string $article):bool
    {
        try{
            self::validateScope($scope);
            if(HttpClient::host($scope)!==HttpClient::host($article)){return false;}
            $path=self::path($article);
            return $path!=='/'&&str_starts_with($path,self::path($scope))&&!preg_match('/\.(?:pdf|xml|rss|atom|json|zip|gz|docx?|xlsx?|pptx?|png|jpe?g|svg|gif|webp|mp[34]|exe)$/iD',$path);
        }catch(\Throwable $e){return false;}
    }
    public static function extract(string $html,string $title,?int &$available=null):string
    {
        $available=0;
        if(!class_exists(\DOMDocument::class)){throw new \RuntimeException('article_dom_unavailable');}
        if(strlen($html)>1048576||str_contains($html,"\0")||!preg_match('//u',$html)){return '';}
        $doc=new \DOMDocument();$old=libxml_use_internal_errors(true);
        try{
            if(!$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING)){return '';}
            $xpath=new \DOMXPath($doc);
            // Never attempt to unlock or authenticate to restricted articles.
            if($xpath->query('//*[@itemprop="isAccessibleForFree" and (@content="false" or @content="False")]')->length){return '';}
            foreach(['//*[@itemprop="articleBody"]','//article','//*[@id="article" or @id="article-body" or @id="content-article"]','//main | //*[@role="main"]'] as $selector){
                foreach($xpath->query($selector)?:[] as $root){
                    $parts=[];$seen=[];
                    foreach($xpath->query('.//p[not(ancestor::aside) and not(ancestor::footer) and not(ancestor::nav) and not(ancestor::header) and not(ancestor::form) and not(ancestor::script) and not(ancestor::style) and not(ancestor::*[@hidden or @aria-hidden="true" or @role="navigation" or @role="complementary"])]',$root)?:[] as $p){
                        $text=trim(preg_replace('/\s+/u',' ',$p->textContent)??'');$normalized=NewsQuality::normalize($text);
                        if(preg_match('/^(for media inquiries|for immediate release|last update|related information|media contacts|subscribe|sign up|accept cookies|all rights reserved|read more|share this|copyright|abonnez-vous|inscrivez-vous|jetzt abonnieren|meld u aan)/iu',$text)){continue;}
                        if(mb_strlen($text,'UTF-8')<60||NewsQuality::normalize($title)===$normalized||isset($seen[$normalized])){continue;}
                        $seen[$normalized]=true;$parts[]=$text;

                    }
                    $full=implode(' ',$parts);$excerpt=NewsQuality::excerpt($full,600);
                    if(NewsQuality::meaningful($title,$excerpt)){$available=mb_strlen($full,'UTF-8');return $excerpt;}
                }
            }
            return '';
        }finally{libxml_clear_errors();libxml_use_internal_errors($old);}
    }
}
