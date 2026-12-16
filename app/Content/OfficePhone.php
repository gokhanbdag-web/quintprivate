<?php
declare(strict_types=1);
namespace Quint\Content;
final class OfficePhone
{
    public static function dial(string $value):string
    {
        if(!preg_match('/^\+[1-9][0-9 ()-]{6,40}$/D',$value)){return '';}
        // An optional national trunk prefix is printed for local callers, not dialled internationally.
        $value=preg_replace('/^(\+[1-9][0-9]{0,2}) ?\(0\)/','$1',$value);
        $value=str_replace([' ','-','(',')'],'',$value);
        return preg_match('/^\+[1-9][0-9]{6,14}$/D',$value)?$value:'';
    }
}
