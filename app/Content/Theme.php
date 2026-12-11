<?php
declare(strict_types=1);
namespace Quint\Content;
use PDO;
use Quint\Admin\Settings;
final class Theme
{
    public static function serve(PDO $db):void
    {
        $a=(new Settings($db))->get('appearance');
        $defaults=['navy'=>'#101D30','steel'=>'#20364D','gold'=>'#B39A64','paper'=>'#F3F5F7','white'=>'#FFFFFF'];
        header('Content-Type: text/css; charset=utf-8');
        echo ':root{';
        foreach($defaults as $name=>$default){$value=$a[$name]??'';echo '--'.$name.':'.(preg_match('/^#[a-fA-F0-9]{6}$/D',$value)?$value:$default).';';}
        foreach(['heading','body'] as $name){echo '--'.$name.':'.(($a[$name.'_font']??'')==='serif'?'Georgia,serif':'system-ui,sans-serif').';';}
        echo '}';
    }
}
