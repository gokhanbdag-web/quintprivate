<?php
declare(strict_types=1);
namespace Quint\Http;
use PDO;
use Quint\Core\Http;
use Quint\Admin\Settings;
use Quint\Content\EuropeanMarkets;
final class MarketWidgetController
{
    public static function handle(PDO $db,string $path,string $method):void
    {
        if($method!=='GET'){Http::fail(405);return;}
        if(!preg_match('#^/market-widget/(en|fr|de|nl)/(hero|ticker|overview)$#D',$path,$m)){Http::fail(404);return;}
        $settings=(new Settings($db))->get('european-markets');
        if(!$settings['enabled']){Http::fail(404);return;}
        $locale=$m[1];$kind=$m[2];$widget=EuropeanMarkets::config($kind,$locale,$settings);$labels=EuropeanMarkets::labels($locale);
        // External scripts are confined to an opaque-origin sandbox, never the public page or admin.
        header('X-Frame-Options: SAMEORIGIN');
        header("Content-Security-Policy: default-src 'none'; script-src https://s3.tradingview.com; style-src 'unsafe-inline'; frame-src https://*.tradingview.com https://*.tradingview-widget.com; img-src https://*.tradingview.com data:; frame-ancestors 'self'; base-uri 'none'; form-action 'none'; sandbox allow-scripts allow-popups allow-popups-to-escape-sandbox");
        header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow');header('Content-Type: text/html; charset=utf-8');
        $e=[Http::class,'escape'];require dirname(__DIR__).'/Views/site/market-widget.php';
    }
}
