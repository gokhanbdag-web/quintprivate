<?php
declare(strict_types=1);
namespace Quint\Install;
use Quint\Core\Storage;
final class SetupKey
{
    // File-manager proof is never executed or exposed by the application.
    public static function webKey():string
    {
        $path=Storage::path('install-key.php');
        if(!is_file($path)||!is_readable($path)||is_link($path)||filesize($path)>512){return '';}
        $raw=file_get_contents($path);
        if(!is_string($raw)||!preg_match('/\A<\?php exit; \?>\r?\n([A-Za-z0-9_-]{32,128})\r?\n?\z/D',$raw,$m)){return '';}
        return $m[1];
    }
    public static function ready():bool
    {
        return self::webKey()!==''||is_file(Storage::path('install.token'));
    }
    public static function valid(string $token):bool
    {
        if(strlen($token)<32||strlen($token)>128){return false;}
        $file=Storage::path('install.token');
        // Existing CLI-created token takes precedence; never silently bypass it.
        if(is_file($file)){return !is_link($file)&&is_readable($file)&&strlen($token)===64&&hash_equals(trim((string)file_get_contents($file)),hash('sha256',$token));}
        $key=self::webKey();return $key!==''&&hash_equals($key,$token);
    }
    public static function consume():void
    {
        foreach(['install.token','install-key.php'] as $name){$path=Storage::path($name);if(is_file($path)){@unlink($path);}}
    }
}
