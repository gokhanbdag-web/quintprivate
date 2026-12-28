<?php
declare(strict_types=1);
namespace Quint\Automation;
final class HttpClient implements ParallelTransport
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
    private function prepare(string $url,array $headers,?string $body,int $maxBytes):array
    {
        $this->remainingMs();$host=self::host($url);
        $ips=gethostbynamel($host);
        if(!$ips){throw new \RuntimeException('dns_failed');}
        foreach($ips as $ip){if(!self::publicIp($ip)){throw new \RuntimeException('blocked_address');}}
        foreach($headers as $h){if(!is_string($h)||preg_match('/[\r\n]/',$h)){throw new \RuntimeException('invalid_header');}}
        $timeout=$this->remainingMs();$ch=curl_init($url);if($ch===false){throw new \RuntimeException('http_init');}
        $buffer=(object)['response'=>'','limit'=>false];
        $options=[
            CURLOPT_HTTPHEADER=>$headers,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_MAXREDIRS=>0,
            CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_CONNECTTIMEOUT_MS=>min(5000,$timeout),CURLOPT_TIMEOUT_MS=>$timeout,
            CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROXY=>'',
            CURLOPT_RESOLVE=>[$host.':443:'.$ips[0]],CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,
            CURLOPT_USERAGENT=>'QuintSite/1.0',CURLOPT_ENCODING=>'',
            CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use($buffer,$maxBytes):int{
                if(strlen($buffer->response)+strlen($chunk)>$maxBytes){$buffer->limit=true;return 0;}$buffer->response.=$chunk;return strlen($chunk);
            }
        ];
        if($body!==null){$options[CURLOPT_POST]=true;$options[CURLOPT_POSTFIELDS]=$body;}
        try{if(!curl_setopt_array($ch,$options)){throw new \RuntimeException('http_init');}return [$ch,$buffer];}
        catch(\Throwable $e){curl_close($ch);throw $e;}
    }
    private function result($ch,object $buffer,bool $ok):string
    {
        if($buffer->limit){throw new \RuntimeException('response_limit');}
        $status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
        if(!$ok&&curl_errno($ch)===28&&$this->deadline!==null&&microtime(true)+0.05>=$this->deadline){
            throw new \RuntimeException('web_time_budget');
        }
        if(!$ok||$status<200||$status>=300){throw new HttpFailure($status,curl_errno($ch));}
        return $buffer->response;
    }
    public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string
    {
        [$ch,$buffer]=$this->prepare($url,$headers,$body,$maxBytes);
        try{return $this->result($ch,$buffer,curl_exec($ch)!==false);}
        finally{curl_close($ch);}
    }
    public function requestBatch(array $urls):array
    {
        if(count($urls)>3){throw new \InvalidArgumentException('batch_limit');}
        if(!$urls){return [];}
        $multi=curl_multi_init();$handles=[];$out=[];
        try{
            foreach($urls as $key=>$url){
                [$ch,$buffer]=$this->prepare($url,[],null,262144);
                $handles[$key]=[$ch,$buffer];
                if(curl_multi_add_handle($multi,$ch)!==CURLM_OK){throw new \RuntimeException('http_init');}
            }
            do{
                $this->remainingMs();
                $code=curl_multi_exec($multi,$active);
                if($code!==CURLM_OK&&$code!==CURLM_CALL_MULTI_PERFORM){throw new \RuntimeException('http_failed');}
                if($active&&$code===CURLM_OK&&curl_multi_select($multi,min(0.25,$this->remainingMs()/1000))===-1){usleep(10000);}
            }while($active||$code===CURLM_CALL_MULTI_PERFORM);
            $completed=[];
            while($info=curl_multi_info_read($multi)){$completed[spl_object_id($info['handle'])]=$info['result']===CURLE_OK;}
            foreach($handles as $key=>[$ch,$buffer]){$out[$key]=$this->result($ch,$buffer,$completed[spl_object_id($ch)]??false);}
            return $out;
        }finally{
            foreach($handles as [$ch,$buffer]){curl_multi_remove_handle($multi,$ch);curl_close($ch);}
            curl_multi_close($multi);
        }
    }
}
