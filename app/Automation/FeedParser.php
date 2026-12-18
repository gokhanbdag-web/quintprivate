<?php
declare(strict_types=1);
namespace Quint\Automation;
final class FeedParser
{
    private static function clean(string $value,int $limit,?int &$available=null):string
    {
        $text=trim(preg_replace('/\s+/u',' ',html_entity_decode(strip_tags($value),ENT_QUOTES|ENT_HTML5,'UTF-8'))??'');
        $available=mb_strlen($text,'UTF-8');return NewsQuality::excerpt($text,$limit);
    }
    public static function parse(string $xml):array
    {
        if(strlen($xml)>1048576||strpos($xml,"\0")!==false||!preg_match('//u',$xml)||preg_match('/<!\s*(?:DOCTYPE|ENTITY)/i',$xml)){throw new \RuntimeException('unsafe_xml');}
        $previous=libxml_use_internal_errors(true);
        try{
            $root=simplexml_load_string($xml,'SimpleXMLElement',LIBXML_NONET|LIBXML_NOCDATA);
            if(!$root){throw new \RuntimeException('invalid_xml');}
            if(!in_array(strtolower($root->getName()),['rss','feed','rdf'],true)){throw new \RuntimeException('not_rss');}
            if(in_array(strtolower($root->getName()),['rss','rdf'],true)&&!($root->xpath('./*[local-name()="channel"]')?:[])){throw new \RuntimeException('not_rss');}
            $items=$root->xpath('//*[local-name()="channel"]/*[local-name()="item"] | /*[local-name()="feed"]/*[local-name()="entry"] | /*[local-name()="RDF"]/*[local-name()="item"]')?:[];
            $result=[];
            foreach($items as $item){
                $first=static function(string $name)use($item):string{$nodes=$item->xpath('./*[local-name()="'.$name.'"]');return $nodes?($nodes[0]->xpath('./*')?($nodes[0]->asXML()?:''):(string)$nodes[0]):'';};
                $url=trim($first('link'));
                if($url===''){
                    foreach($item->xpath('./*[local-name()="link"]')?:[] as $node){$attr=$node->attributes();if(!isset($attr['rel'])||(string)$attr['rel']==='alternate'){$url=(string)($attr['href']??'');break;}}
                }
                try{HttpClient::host($url);}catch(\Throwable $e){continue;}
                $title=self::clean($first('title'),220);$summary='';$available=0;
                foreach(['encoded','content','description','summary'] as $field){
                    $candidate=self::clean($first($field),600,$candidateLength);
                    if(NewsQuality::meaningful($title,$candidate)){$summary=$candidate;$available=$candidateLength;break;}
                }
                $date=$first('pubDate')?:($first('published')?:($first('updated')?:$first('date')));
                $time=$date!==''?strtotime($date):false;
                if($title===''||$time===false||$time>time()||$time<time()-7*86400){continue;}
                $result[]=['title'=>$title,'summary'=>$summary,'available_chars'=>$available,'url'=>$url,'published_at'=>gmdate('Y-m-d H:i:s',$time)];
            }
            usort($result,static fn(array $a,array $b):int=>strcmp($b['published_at'],$a['published_at']));return $result;
        }finally{libxml_clear_errors();libxml_use_internal_errors($previous);}
    }
    public static function fingerprint(string $url):string
    {
        $p=parse_url($url);parse_str($p['query']??'',$query);
        foreach(array_keys($query) as $k){if(strpos(strtolower($k),'utm_')===0||in_array(strtolower($k),['fbclid','gclid'],true)){unset($query[$k]);}}
        ksort($query);
        return hash('sha256',strtolower($p['host']).rtrim($p['path']??'/','/').($query?'?'.http_build_query($query):''));
    }
}
