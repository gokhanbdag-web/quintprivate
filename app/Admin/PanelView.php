<?php
declare(strict_types=1);
namespace Quint\Admin;
use Quint\Core\Http;
use Quint\Security\Session;

final class PanelView
{
    public static function render(array $data): void
    {
        $e=[Http::class,'escape'];$csrf=Session::token();$section=$data['section'];$base='/admin/'.$section;
        $views=dirname(__DIR__).'/Views/admin-panel';
        $field=static function(string $name,array $def,$value) use($e,$views):void{require $views.'/field.php';};
        header('Content-Type: text/html; charset=utf-8');
        require $views.'/layout.php';
    }
}
