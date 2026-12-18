<?php
declare(strict_types=1);
namespace Quint\Automation;
use PDO;
use Quint\Core\Locale;

final class MyMemoryTranslator
{
    private PDO $db;
    private array $settings;
    private Transport $http;
    public function __construct(PDO $db,array $settings,Transport $http){$this->db=$db;$this->settings=$settings;$this->http=$http;}
    public static function dailyLimit(array $settings):int{return !empty($settings['mymemory_email'])?50000:5000;}
    private static function usageKey():string{return 'mymemory-usage.'.gmdate('Y-m-d');}
    public static function usage(PDO $db):int
    {
        $q=$db->prepare('SELECT setting_value FROM settings WHERE setting_key=?');$q->execute([self::usageKey()]);
        return (int)$q->fetchColumn();
    }
    private static function providerQuotaKey():string{return 'mymemory-provider-quota.'.gmdate('Y-m-d');}
    private function reserve(int $bytes):void
    {
        $q=$this->db->prepare('SELECT 1 FROM settings WHERE setting_key=?');$q->execute([self::providerQuotaKey()]);
        if($q->fetchColumn()){throw new \RuntimeException('quota_exhausted');}
        $limit=self::dailyLimit($this->settings);$key=self::usageKey();
        if($bytes<1||$bytes>$limit){throw new \RuntimeException('quota_exhausted');}
        $this->db->beginTransaction();
        try{
            $q=$this->db->prepare("INSERT IGNORE INTO settings(setting_key,setting_value) VALUES (?,'0')");$q->execute([$key]);
            $q=$this->db->prepare('SELECT setting_value FROM settings WHERE setting_key=? FOR UPDATE');$q->execute([$key]);$used=(int)$q->fetchColumn();
            if($used>$limit-$bytes){throw new \RuntimeException('quota_exhausted');}
            $q=$this->db->prepare('UPDATE settings SET setting_value=? WHERE setting_key=?');$q->execute([(string)($used+$bytes),$key]);
            $this->db->commit();
        }catch(\Throwable $e){$this->db->rollBack();throw $e;}
    }
    public static function segments(string $text):array
    {
        if(!preg_match('//u',$text)){throw new \RuntimeException('translation_incomplete');}
        $parts=preg_split('/(?<=[.!?])\s+|\R+/u',trim($text),-1,PREG_SPLIT_NO_EMPTY);
        $out=[];
        foreach($parts?:[] as $part){
            $part=trim($part);
            while(strlen($part)>500){
                $cut=mb_strcut($part,0,500,'UTF-8');$space=strrpos($cut,' ');
                if($space!==false&&$space>0){$cut=substr($cut,0,$space);}
                $out[]=$cut;$part=ltrim(substr($part,strlen($cut)));
            }
            if($part!==''){$out[]=$part;}
        }
        if(!$out){throw new \RuntimeException('translation_incomplete');}
        return $out;
    }
    private function url(string $from,string $to,string $text):string
    {
        $query=['q'=>$text,'langpair'=>$from.'|'.$to,'mt'=>1];
        if(!empty($this->settings['mymemory_email'])){$query['de']=$this->settings['mymemory_email'];}
        return 'https://api.mymemory.translated.net/get?'.http_build_query($query,'','&',PHP_QUERY_RFC3986);
    }
    private function decode(string $response):string
    {
        $data=json_decode($response,true,512,JSON_THROW_ON_ERROR);
        if(!empty($data['quotaFinished'])){
            $q=$this->db->prepare("INSERT IGNORE INTO settings(setting_key,setting_value) VALUES (?,'1')");$q->execute([self::providerQuotaKey()]);
            throw new \RuntimeException('quota_exhausted');
        }
        $value=$data['responseData']['translatedText']??null;
        if((int)($data['responseStatus']??0)!==200||!empty($data['quotaFinished'])||!is_string($value)||trim($value)===''){throw new \RuntimeException('mymemory_response_failed');}
        $value=trim(html_entity_decode($value,ENT_QUOTES|ENT_HTML5,'UTF-8'));
        if($value===''||!preg_match('//u',$value)||preg_match('/MYMEMORY WARNING|QUERY LENGTH LIMIT EXCEED/i',$value)){throw new \RuntimeException('mymemory_response_failed');}
        return $value;
    }
    public function translatePart(string $from,string $to,string $text):string
    {
        if(empty($this->settings['enabled'])||!in_array($from,Locale::ALL,true)||!in_array($to,Locale::ALL,true)||$from===$to||strlen($text)>500){throw new \RuntimeException('translation_disabled');}
        $this->reserve(strlen($text));
        return $this->decode($this->http->request($this->url($from,$to,$text)));
    }
    public function translate(string $from,string $title,string $summary):array
    {
        if(empty($this->settings['enabled'])||!in_array($from,Locale::ALL,true)){throw new \RuntimeException('translation_disabled');}
        $targets=array_values(array_diff(Locale::ALL,[$from]));$fields=['title'=>self::segments($title),'body'=>self::segments($summary)];
        $bytes=0;foreach($fields as $parts){foreach($parts as $part){$bytes+=strlen($part);}}
        // Reserve the complete article before any requests, including failed attempts.
        $this->reserve($bytes*count($targets));
        $out=[$from=>['title'=>$title,'body'=>$summary]];
        $requests=[];$map=[];
        foreach($targets as $to){foreach($fields as $field=>$parts){foreach($parts as $part){$requests[]=$this->url($from,$to,$part);$map[]=[$to,$field];}}}
        $texts=[];
        foreach(array_chunk($requests,3,true) as $batch){
            $responses=$this->http instanceof ParallelTransport?$this->http->requestBatch($batch):array_map(fn(string $url):string=>$this->http->request($url),$batch);
            foreach($batch as $i=>$url){
                if(!isset($responses[$i])){throw new \RuntimeException('translation_incomplete');}
                [$to,$field]=$map[$i];$texts[$to][$field][]=$this->decode($responses[$i]);
            }
        }
        foreach($targets as $to){foreach($fields as $field=>$parts){$out[$to][$field]=mb_substr(implode(' ',$texts[$to][$field]),0,$field==='title'?220:1000,'UTF-8');}}
        return $out;
    }
}
