<?php
declare(strict_types=1);
namespace Quint\Admin;
use Quint\Core\Storage;
use Quint\Core\Http;
use PDO;

final class Media
{
    public static function upload(PDO $db,string $slot,array $file): void
    {
        if(!in_array($slot,['logo','favicon'],true)||($file['error']??-1)!==UPLOAD_ERR_OK||!is_string($file['tmp_name']??null)||!is_uploaded_file($file['tmp_name'])||($file['size']??0)>2097152){throw new \InvalidArgumentException('Choose a PNG, JPEG or WebP image up to 2 MB.');}
        $info=@getimagesize($file['tmp_name']);
        $types=[IMAGETYPE_PNG=>'png',IMAGETYPE_JPEG=>'jpg',IMAGETYPE_WEBP=>'webp'];
        if(!$info||!isset($types[$info[2]])||$info[0]<1||$info[1]<1||$info[0]>3000||$info[1]>3000){throw new \InvalidArgumentException('Unsupported image or dimensions.');}
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $expected=[IMAGETYPE_PNG=>'image/png',IMAGETYPE_JPEG=>'image/jpeg',IMAGETYPE_WEBP=>'image/webp'];
        if($mime!==$expected[$info[2]]){throw new \InvalidArgumentException('Image type mismatch.');}
        $ext=$types[$info[2]];$name='media-'.$slot.'.'.$ext;$tmp=tempnam(Storage::directory(),'upload-');
        if($tmp===false){throw new \RuntimeException('Upload unavailable.');}
        try{
            if(!move_uploaded_file($file['tmp_name'],$tmp)||!chmod($tmp,0600)||!rename($tmp,Storage::path($name))){throw new \RuntimeException('Upload unavailable.');}
            (new Settings($db))->setAsset($slot,'/media/'.$slot.'/'.$ext);
            foreach($types as $other){if($other!==$ext&&is_file(Storage::path('media-'.$slot.'.'.$other))){unlink(Storage::path('media-'.$slot.'.'.$other));}}
        }finally{if(is_file($tmp)){unlink($tmp);}}
    }
    public static function serve(string $path): void
    {
        if(!preg_match('#^/media/(logo|favicon)/(png|jpg|webp)$#D',$path,$m)){Http::fail(404);return;}
        $file=Storage::path('media-'.$m[1].'.'.$m[2]);
        if(!is_file($file)){Http::fail(404);return;}
        $types=['png'=>'image/png','jpg'=>'image/jpeg','webp'=>'image/webp'];
        header('Content-Type: '.$types[$m[2]]);header('Content-Length: '.filesize($file));readfile($file);
    }
}
