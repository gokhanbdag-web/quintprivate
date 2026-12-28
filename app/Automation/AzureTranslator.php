<?php
declare(strict_types=1);
namespace Quint\Automation;
use PDO;
use Quint\Core\Locale;
final class AzureTranslator
{
    private PDO $db;
    private array $settings;
    private Transport $http;
    public function __construct(PDO $db,array $settings,Transport $http){$this->db=$db;$this->settings=$settings;$this->http=$http;}
    public static function verifyResource(array $account,array $keys,array $settings):void
    {
        $key=$settings['api_key']??'';
        if(($account['sku']['name']??'')!=='F0'||($account['kind']??'')!=='TextTranslation'||strtolower((string)($account['location']??''))!==strtolower((string)$settings['region'])||$key===''||(!hash_equals((string)($keys['key1']??''),$key)&&!hash_equals((string)($keys['key2']??''),$key))){throw new \RuntimeException('f0_not_verified');}
    }
    private function verify():void
    {
        $resource=$this->settings['resource_id']??'';
        $tenant=getenv('QUINT_AZURE_TENANT_ID')?:'';$client=getenv('QUINT_AZURE_CLIENT_ID')?:'';$secret=getenv('QUINT_AZURE_CLIENT_SECRET')?:'';
        if(!preg_match('#^/subscriptions/[a-fA-F0-9-]{36}/resourceGroups/[a-zA-Z0-9_.()-]+/providers/Microsoft\.CognitiveServices/accounts/[a-zA-Z0-9-]+$#D',$resource)||!preg_match('/^[a-fA-F0-9-]{36}$/D',$tenant)||!preg_match('/^[a-fA-F0-9-]{36}$/D',$client)||$secret===''){throw new \RuntimeException('f0_verification_unconfigured');}
        $token=json_decode($this->http->request('https://login.microsoftonline.com/'.$tenant.'/oauth2/v2.0/token',['Content-Type: application/x-www-form-urlencoded'],http_build_query(['grant_type'=>'client_credentials','client_id'=>$client,'client_secret'=>$secret,'scope'=>'https://management.azure.com/.default'])),true,512,JSON_THROW_ON_ERROR);
        if(!is_string($token['access_token']??null)){throw new \RuntimeException('f0_token_failed');}
        $headers=['Authorization: Bearer '.$token['access_token'],'Content-Type: application/json'];
        $base='https://management.azure.com'.$resource;
        $account=json_decode($this->http->request($base.'?api-version=2024-10-01',$headers),true,512,JSON_THROW_ON_ERROR);
        $keys=json_decode($this->http->request($base.'/listKeys?api-version=2024-10-01',$headers,'{}'),true,512,JSON_THROW_ON_ERROR);
        self::verifyResource($account,$keys,$this->settings);
    }
    public function translatePart(string $from,string $to,string $text):string
    {
        if(empty($this->settings['enabled'])||!in_array($from,Locale::ALL,true)||!in_array($to,Locale::ALL,true)||$from===$to||strlen($text)>500){throw new \RuntimeException('translation_disabled');}
        $this->verify();
        Quota::reserve($this->db,strlen($text),(int)$this->settings['monthly_limit']);
        $url='https://api.cognitive.microsofttranslator.com/translate?api-version=3.0&from='.$from.'&to='.$to;
        $json=$this->http->request($url,['Content-Type: application/json','Ocp-Apim-Subscription-Key: '.$this->settings['api_key'],'Ocp-Apim-Subscription-Region: '.$this->settings['region']],json_encode([['Text'=>$text]],JSON_THROW_ON_ERROR));
        $data=json_decode($json,true,512,JSON_THROW_ON_ERROR);
        foreach($data[0]['translations']??[] as $t){
            if(($t['to']??'')===$to&&is_string($t['text']??null)&&trim($t['text'])!==''){return trim($t['text']);}
        }
        throw new \RuntimeException('translation_incomplete');
    }
    public function translate(string $from,string $title,string $summary):array
    {
        if(empty($this->settings['enabled'])||!in_array($from,Locale::ALL,true)){throw new \RuntimeException('translation_disabled');}
        $targets=array_values(array_diff(Locale::ALL,[$from]));
        // Conservative byte accounting exceeds Unicode character count; failed or ambiguous calls are not refunded.
        $chars=(strlen($title)+strlen($summary))*count($targets);
        if($chars>50000){throw new \RuntimeException('translation_request_limit');}
        $this->verify();
        Quota::reserve($this->db,$chars,(int)$this->settings['monthly_limit']);
        $url='https://api.cognitive.microsofttranslator.com/translate?api-version=3.0&from='.$from.'&to='.implode('&to=',$targets);
        $json=$this->http->request($url,['Content-Type: application/json','Ocp-Apim-Subscription-Key: '.$this->settings['api_key'],'Ocp-Apim-Subscription-Region: '.$this->settings['region']],json_encode([['Text'=>$title],['Text'=>$summary]],JSON_THROW_ON_ERROR));
        $data=json_decode($json,true,512,JSON_THROW_ON_ERROR);$out=[$from=>['title'=>$title,'body'=>$summary]];
        foreach([0=>'title',1=>'body'] as $i=>$field){
            foreach($data[$i]['translations']??[] as $t){
                if(in_array($t['to']??'', $targets,true)&&is_string($t['text']??null)&&trim($t['text'])!==''){$out[$t['to']][$field]=mb_substr(trim($t['text']),0,$field==='title'?220:1000,'UTF-8');}
            }
        }
        foreach(Locale::ALL as $l){if(empty($out[$l]['title'])||empty($out[$l]['body'])){throw new \RuntimeException('translation_incomplete');}}
        return $out;
    }
}
