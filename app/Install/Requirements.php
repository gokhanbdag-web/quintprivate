<?php
declare(strict_types=1);
namespace Quint\Install;
use Quint\Core\Storage;
final class Requirements
{
    public static function checks():array
    {
        $checks=['PHP 8.0 or later'=>PHP_VERSION_ID>=80000];
        foreach(['pdo_mysql','session','openssl','fileinfo','curl','simplexml','mbstring'] as $extension){$checks['PHP extension: '.$extension]=extension_loaded($extension);}
        try{
            $dir=Storage::directory();
            $checks['Private storage writable']=is_writable($dir);
            $checks['File locks and atomic file creation']=function_exists('flock')&&function_exists('link')&&function_exists('tempnam');
        }catch(\Throwable $e){$checks['Private storage writable']=false;}
        $checks['Installation content available']=is_readable(dirname(__DIR__,2).'/database/site-content.json')&&is_readable(dirname(__DIR__,2).'/database/schema.sql');
        return $checks;
    }
    public static function detectedOrigin():string
    {
        $host=strtolower((string)($_SERVER['HTTP_HOST']??''));
        // Do not accept forwarded hosts, userinfo, arbitrary ports or paths.
        return preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?$/D',$host)?'https://'.$host:'';
    }
    public static function origin(string $input):string
    {
        $input=rtrim(trim($input),'/');
        if(!preg_match('#^https://(?:[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?\.)+[a-zA-Z](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?$#D',$input)||strlen($input)>261){throw new \InvalidArgumentException('Enter the HTTPS site address without a path.');}
        return strtolower($input);
    }
}
