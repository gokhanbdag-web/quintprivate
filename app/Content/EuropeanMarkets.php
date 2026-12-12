<?php
declare(strict_types=1);
namespace Quint\Content;
final class EuropeanMarkets
{
    public static function catalog():array
    {
        return ['CBOEEU:BEZ50P'=>'Cboe Eurozone 50','CBOEEU:BDE40G'=>'Cboe Germany 40 (gross return)','CBOEEU:BFR40P'=>'Cboe France 40','CBOEEU:BUK100P'=>'Cboe UK 100'];
    }
    public static function symbols(array $settings):array
    {
        $catalog=self::catalog();$out=[];
        foreach(['symbol_one','symbol_two','symbol_three','symbol_four'] as $slot){$symbol=$settings[$slot]??'';if(isset($catalog[$symbol])){$out[$symbol]=$catalog[$symbol];}}
        return $out?:$catalog;
    }
    public static function labels(string $locale):array
    {
        return [
            'en'=>['equities'=>'European equity markets','fx'=>'Euro reference exchange rates','disclosure'=>'Market data by TradingView. Availability and delays depend on the exchange; for information only.','external'=>'Open European markets on TradingView','sector'=>'European equity indices'],
            'fr'=>['equities'=>'Marchés boursiers européens','fx'=>'Cours de change de référence de l’euro','disclosure'=>'Données de marché par TradingView. Disponibilité et délais selon la place boursière ; à titre informatif.','external'=>'Voir les marchés européens sur TradingView','sector'=>'Indices boursiers européens'],
            'de'=>['equities'=>'Europäische Aktienmärkte','fx'=>'Euro-Referenzwechselkurse','disclosure'=>'Marktdaten von TradingView. Verfügbarkeit und Verzögerung sind börsenabhängig; nur zur Information.','external'=>'Europäische Märkte auf TradingView öffnen','sector'=>'Europäische Aktienindizes'],
            'nl'=>['equities'=>'Europese aandelenmarkten','fx'=>'Referentiewisselkoersen van de euro','disclosure'=>'Marktgegevens van TradingView. Beschikbaarheid en vertraging verschillen per beurs; uitsluitend ter informatie.','external'=>'Europese markten op TradingView bekijken','sector'=>'Europese aandelenindices']
        ][$locale]??self::labels('en');
    }
    public static function embedUrl(string $kind,string $locale,array $settings):string
    {
        $widget=self::config($kind,$locale,$settings);
        $paths=['hero'=>'mini-symbol-overview','ticker'=>'ticker-tape','overview'=>'market-overview'];
        $languages=['en'=>'en','fr'=>'fr','de'=>'de_DE','nl'=>'nl_NL'];
        return 'https://www.tradingview-widget.com/embed-widget/'.$paths[$kind].'/?locale='.rawurlencode($languages[$locale]??'en').'#'.rawurlencode(json_encode($widget['config'],JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES));
    }
    public static function config(string $kind,string $locale,array $settings):array
    {
        $symbols=self::symbols($settings);$first=(string)array_key_first($symbols);
        if($kind==='hero'){
            return ['script'=>'embed-widget-mini-symbol-overview.js','config'=>['symbol'=>$first,'width'=>'100%','height'=>'100%','locale'=>$locale,'dateRange'=>'3M','colorTheme'=>'dark','isTransparent'=>false,'autosize'=>true,'largeChartUrl'=>'']];
        }
        if($kind==='ticker'){
            $items=[];foreach($symbols as $symbol=>$title){$items[]=['proName'=>$symbol,'title'=>$title];}
            return ['script'=>'embed-widget-ticker-tape.js','config'=>['symbols'=>$items,'colorTheme'=>'light','locale'=>$locale,'largeChartUrl'=>'','isTransparent'=>false,'showSymbolLogo'=>true,'displayMode'=>'adaptive']];
        }
        if($kind!=='overview'){throw new \InvalidArgumentException('Unknown widget');}
        $items=[];foreach($symbols as $symbol=>$title){$items[]=['s'=>$symbol,'d'=>$title];}
        return ['script'=>'embed-widget-market-overview.js','config'=>['colorTheme'=>'light','dateRange'=>'12M','locale'=>$locale,'largeChartUrl'=>'','isTransparent'=>false,'showFloatingTooltip'=>false,'showSymbolLogo'=>true,'showChart'=>true,'width'=>'100%','height'=>'100%','tabs'=>[['title'=>self::labels($locale)['sector'],'symbols'=>$items,'originalTitle'=>'European equity indices']]]];
    }
}
