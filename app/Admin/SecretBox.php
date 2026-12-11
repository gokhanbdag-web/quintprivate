<?php
declare(strict_types=1);
namespace Quint\Admin;
use Quint\Core\Storage;

final class SecretBox
{
    private static function key(): string
    {
        $path=Storage::path('settings.key');
        if(!is_file($path)){
            try{Storage::writeExclusive('settings.key',random_bytes(32));}
            catch(\Throwable $e){if(!is_file($path)){throw $e;}}
        }
        $key=file_get_contents($path);
        if(!is_string($key)||strlen($key)!==32){throw new \RuntimeException('Private settings key unavailable.');}
        return $key;
    }
    public static function seal(string $value,string $name): string
    {
        $iv=random_bytes(12);$tag='';
        $cipher=openssl_encrypt($value,'aes-256-gcm',self::key(),OPENSSL_RAW_DATA,$iv,$tag,$name,16);
        if($cipher===false){throw new \RuntimeException('Encryption failed.');}
        return base64_encode($iv.$tag.$cipher);
    }
    public static function open(string $value,string $name): string
    {
        $raw=base64_decode($value,true);
        if($raw===false||strlen($raw)<28){throw new \RuntimeException('Invalid encrypted value.');}
        $plain=openssl_decrypt(substr($raw,28),'aes-256-gcm',self::key(),OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16),$name);
        if($plain===false){throw new \RuntimeException('Decryption failed.');}
        return $plain;
    }
}
