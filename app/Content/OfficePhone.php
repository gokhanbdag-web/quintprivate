<?php
declare(strict_types=1);
namespace Quint\Content;
final class OfficePhone
{
    // Return a normalized, unique list of valid international telephone display values.
    public static function lines(string $value):array
    {
        $out=[];
        foreach(preg_split('/\\R/u',$value) as $line){
            $line=trim($line);if($line===''){continue;}
            $dial=self::dial($line);
            if($dial===''){throw new \\InvalidArgumentException('Use one international telephone number starting with + per line.');}
            if(!isset($out[$dial])){$out[$dial]=$line;}
        }
        return $out;
    }
    public static function dial(string $value):string
    {
        if(!preg_match('/^\+[1-9][0-9 ()-]{6,40}$/D',$value)){return '';}
        // An optional national trunk prefix is printed for local callers, not dialled internationally.
        $value=preg_replace('/^(\+[1-9][0-9]{0,2}) ?\(0\)/','$1',$value);
        $value=str_replace([' ','-','(',')'],'',$value);
        return preg_match('/^\+[1-9][0-9]{6,14}$/D',$value)?$value:'';
    }
}
