<?php
$renderMenu=static function(array $items,string $parent='') use(&$renderMenu,$e):void{
    foreach($items as $item){
        if(($item['data']['parent']??'')!==$parent){continue;}
        $children=array_filter($items,static fn(array $x):bool=>($x['data']['parent']??'')===$item['key']);
        echo '<li>';
        if($children){echo '<details class="subnav"><summary>'.$e($item['text']['title']).'</summary><ul><li><a href="'.$e($item['text']['url']).'">'.$e($item['text']['title']).'</a></li>';$renderMenu($items,$item['key']);echo '</ul></details>';}
        else{echo '<a href="'.$e($item['text']['url']).'">'.$e($item['text']['title']).'</a>';}
        echo '</li>';
    }
};
