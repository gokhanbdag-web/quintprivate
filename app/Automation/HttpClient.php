<?php
declare(strict_types=1);
namespace Quint\Automation;
final class HttpClient implements Transport
{
    private ?float $deadline;
    public function __construct(?float $deadline=null){$this->deadline=$deadline;}
    private function remainingMs():int
    {
        if($this->deadline===null){return 15000;}
        $ms=(int)floor(($this->deadline-microtime(true))*1000);
        if($ms<=0){throw new \RuntimeException('web_time_budget');}
        return min(15000,$ms);
    }
    public static function publicIp(string $ip):bool
    {
        if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)){return false;}
        $n=explode('.',$ip);$a=(int)$n[0];$b=(int)$n[1];
        return !($a===0||$a>=224||($a===100&&$b>=64&&$b<=127)||($a===192&&$b===0)||($a===198&&in_array($b,[18,19,51],true))||($a===203&&$b===0));
    }
    public static function host(string $url):string
    {
        $p=parse_url($url);
        if(!is_array($p)||($p['scheme']??'')!=='https'||!isset($p['host'])||isset($p['user'])||isset($p['pass'])||isset($p['fragment'])||isset($p['port'])&&$p['port']!==443){throw new \RuntimeException('invalid_url');}
        $host=strtolower($p['host']);
        if(!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/D',$host)){throw new \RuntimeException('invalid_host');}
        return $host;
    }
    public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string
    {
        $this->remainingMs();$host=self::host($url);
        $ips=gethostbynamel($host);
        if(!$ips){throw new \RuntimeException('dns_failed');}
        foreach($ips as $ip){if(!self::publicIp($ip)){throw new \RuntimeException('blocked_address');}}
        foreach($headers as $h){if(!is_string($h)||preg_match('/[\r\n]/',$h)){throw new \RuntimeException('invalid_header');}}
        $timeout=$this->remainingMs();$ch=curl_init($url);if($ch===false){throw new \RuntimeException('http_init');}
        $response='';$limit=false;
        $options=[
            CURLOPT_HTTPHEADER=>$headers,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_MAXREDIRS=>0,
            CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_CONNECTTIMEOUT_MS=>min(5000,$timeout),CURLOPT_TIMEOUT_MS=>$timeout,
            CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROXY=>'',
            CURLOPT_RESOLVE=>[$host.':443:'.$ips[0]],CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,
            CURLOPT_USERAGENT=>'QuintSite/1.0',CURLOPT_ENCODING=>'',
            CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$response,&$limit,$maxBytes):int{
                if(strlen($response)+strlen($chunk)>$maxBytes){$limit=true;return 0;}$response.=$chunk;return strlen($chunk);
            }
        ];
        if($body!==null){$options[CURLOPT_POST]=true;$options[CURLOPT_POSTFIELDS]=$body;}
        try{
            curl_setopt_array($ch,$options);
            $ok=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
            if($limit){throw new \RuntimeException('response_limit');}
            if($ok===false||$status<200||$status>=300){throw new \RuntimeException('http_failed');}
            return $response;
        }finally{curl_close($ch);}
    }
}
