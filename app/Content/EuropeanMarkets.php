<?php
declare(strict_types=1);
namespace Quint\Content;
final class EuropeanMarkets
{
    public static function catalog():array
    {
        return ['CBOEEU:BEZ50P'=>'Cboe Eurozone 50','CBOEEU:BDE40G'=>'Cboe Germany 40 (gross return)','CBOEEU:BFR40P'=>'Cboe France 40','CBOEEU:BUK100P'=>'Cboe UK 100'];
    }
    public static function stockCatalog():array
    {
        static $catalog=null;
        if($catalog!==null){return $catalog;}
        $catalog=[];$rows=json_decode((string)file_get_contents(dirname(__DIR__,2).'/database/privacy-markets.json'),true,512,JSON_THROW_ON_ERROR);
        foreach($rows as $row){if($row['section']==='stock-ticker'){$catalog[$row['data']['symbol']]=$row['t']['en']['title'];}}
        return $catalog;
    }

    public static function researchCatalog():array
    {
        static $catalog=null;
        if($catalog!==null){return $catalog;}
        $catalog=[];$rows=json_decode((string)file_get_contents(dirname(__DIR__,2).'/database/european-shares.json'),true,512,JSON_THROW_ON_ERROR);
        foreach($rows as $group){foreach($group['stocks'] as $ticker=>$name){$catalog[$group['exchange'].':'.$ticker]=$name;}}
        return $catalog;
    }

    public static function researchListings():array
    {
        return EuropeanSecurityMaster::legacyListings();
    }

    public static function tickerStocks(SiteData $site):array
    {
        $allowed=self::stockCatalog();$out=[];
        foreach($site->records('stock-ticker') as $row){$symbol=$row['data']['symbol']??'';if(isset($allowed[$symbol])){$out[$symbol]=$row['text']['title'];}}
        return $out;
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
            'en'=>['equities'=>'European equity markets','fx'=>'Euro reference exchange rates','sector'=>'European equity indices'],
            'fr'=>['equities'=>'Marchés boursiers européens','fx'=>'Cours de change de référence de l’euro','sector'=>'Indices boursiers européens'],
            'de'=>['equities'=>'Europäische Aktienmärkte','fx'=>'Euro-Referenzwechselkurse','sector'=>'Europäische Aktienindizes'],
            'nl'=>['equities'=>'Europese aandelenmarkten','fx'=>'Referentiewisselkoersen van de euro','sector'=>'Europese aandelenindices']
        ][$locale]??self::labels('en');
    }

}
