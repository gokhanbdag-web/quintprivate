<?php
declare(strict_types=1);
namespace Quint\Core;

final class AssetVersion
{
    public static function url(string $path):string
    {
        if(!preg_match('#^/assets/(?:css|js)/[a-zA-Z0-9_-]+\.(?:css|js)$#D',$path)){
            throw new \InvalidArgumentException('Invalid local asset path.');
        }
        $file=dirname(__DIR__,2).$path;
        if(!is_file($file)||!is_readable($file)){return $path;}
        $hash=hash_file('sha256',$file);
        return is_string($hash)?$path.'?v='.substr($hash,0,16):$path;
    }
}
