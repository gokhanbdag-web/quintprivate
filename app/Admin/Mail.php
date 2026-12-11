<?php
declare(strict_types=1);
namespace Quint\Admin;
use PDO;

// TLS-only SMTP transport, reusable by the public form module.
final class Mail
{
    public static function template(PDO $db,string $key,string $locale,array $values): array
    {
        $row=(new Records($db))->byKey('templates',$key);
        if(!$row||!(int)$row['enabled']||!isset($row['translations'][$locale])){throw new \RuntimeException('Email template unavailable.');}
        $t=$row['translations'][$locale];$replace=[];
        foreach($values as $name=>$value){if(preg_match('/^[a-z_]+$/D',$name)&&is_string($value)){$replace['{{'.$name.'}}']=$value;}}
        return [strtr($t['title'],$replace),strtr($t['body'],$replace)];
    }
    public static function send(array $settings,string $recipient,string $subject,string $body): void
    {
        if(empty($settings['enabled'])){throw new \InvalidArgumentException('Enable and save SMTP first.');}
        $from=Validation::email($settings['from_email']??'');$to=Validation::email($recipient);
        $host=(string)($settings['host']??'');$port=(int)($settings['port']??0);
        if($from===''||$to===''||!preg_match('/^[a-zA-Z0-9.-]{1,253}$/D',$host)||!in_array($port,[25,465,587,2525],true)){throw new \InvalidArgumentException('Invalid SMTP configuration.');}
        \Quint\Automation\HttpClient::host('https://'.$host.'/');
        $ips=gethostbynamel($host);
        if(!$ips){throw new \RuntimeException('SMTP DNS failed.');}
        foreach($ips as $ip){if(!\Quint\Automation\HttpClient::publicIp($ip)){throw new \RuntimeException('SMTP destination blocked.');}}
        $tls=($settings['security']??'')==='tls';
        $ctx=stream_context_create(['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'peer_name'=>$host,'allow_self_signed'=>false,'SNI_enabled'=>true]]);
        $socket=@stream_socket_client(($tls?'tls':'tcp').'://'.$ips[0].':'.$port,$errno,$error,8,STREAM_CLIENT_CONNECT,$ctx);
        if(!$socket){throw new \RuntimeException('SMTP connection failed.');}
        stream_set_timeout($socket,8);
        try{
            self::response($socket,[220]);self::command($socket,'EHLO localhost',[250]);
            if(!$tls){
                self::command($socket,'STARTTLS',[220]);
                if(@stream_socket_enable_crypto($socket,true,STREAM_CRYPTO_METHOD_TLS_CLIENT)!==true){throw new \RuntimeException('SMTP TLS negotiation failed.');}
                self::command($socket,'EHLO localhost',[250]);
            }
            if(($settings['username']??'')!==''){
                self::command($socket,'AUTH LOGIN',[334]);self::command($socket,base64_encode($settings['username']),[334]);self::command($socket,base64_encode($settings['password']),[235]);
            }
            self::command($socket,'MAIL FROM:<'.$from.'>',[250]);self::command($socket,'RCPT TO:<'.$to.'>',[250,251]);self::command($socket,'DATA',[354]);
            self::command($socket,self::message($from,(string)($settings['from_name']??''),$to,$subject,$body)."\r\n.",[250]);
            // A successful DATA response is acceptance; QUIT failure must not trigger a retry.
            try{self::command($socket,'QUIT',[221]);}catch(\Throwable $ignored){}
        }finally{fclose($socket);}
    }
    public static function message(string $from,string $name,string $to,string $subject,string $body): string
    {
        if(!filter_var($from,FILTER_VALIDATE_EMAIL)||!filter_var($to,FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$name.$subject)){throw new \InvalidArgumentException('Invalid mail headers.');}
        $encoded=static function(string $s):string{return '=?UTF-8?B?'.base64_encode($s).'?=';};
        return 'From: '.($name!==''?$encoded($name).' ':'').'<'.$from.">\r\nTo: <".$to.">\r\nSubject: ".$encoded($subject)."\r\nDate: ".gmdate('D, d M Y H:i:s').' +0000'."\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".rtrim(chunk_split(base64_encode($body),76,"\r\n"),"\r\n");
    }
    private static function command($socket,string $line,array $expected): void
    {
        $data=$line."\r\n";$offset=0;$length=strlen($data);
        while($offset<$length){$n=fwrite($socket,substr($data,$offset));if(!$n){throw new \RuntimeException('SMTP write failed.');}$offset+=$n;}
        self::response($socket,$expected);
    }
    private static function response($socket,array $expected): void
    {
        for($i=0;$i<100;$i++){
            $line=fgets($socket,4096);
            if($line===false||!preg_match('/^(\d{3})([ -])/',$line,$m)){throw new \RuntimeException('Invalid SMTP response.');}
            if($m[2]===' '){if(!in_array((int)$m[1],$expected,true)){throw new \RuntimeException('SMTP server rejected the operation.');}return;}
        }
        throw new \RuntimeException('SMTP response too long.');
    }
}
