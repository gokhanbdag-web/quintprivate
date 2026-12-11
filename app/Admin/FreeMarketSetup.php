<?php
declare(strict_types=1);
namespace Quint\Admin;
use PDO;
final class FreeMarketSetup
{
    public static function enable(PDO $db):void
    {
        $mapping=['hero-sp500'=>['S&P 500','EUR/USD'],'ticker-0'=>['S&P 500','EUR/USD'],'overview-0'=>['S&P 500','EUR/USD'],'ticker-1'=>['DAX','EUR/GBP'],'overview-1'=>['DAX','EUR/GBP'],'ticker-2'=>['EURO STOXX 50','EUR/CHF'],'overview-2'=>['EURO STOXX 50','EUR/CHF']];
        $db->beginTransaction();
        try{
            $db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();$records=new Records($db);
            foreach($mapping as $key=>[$old,$symbol]){
                $row=$records->byKey('markets',$key);if(!$row||$row['payload']['symbol']!==$old||$row['payload']['kind']!=='index'){continue;}
                // Only untouched starter labels are replaced, never custom market definitions.
                foreach($row['translations'] as $t){if(($t['title']??'')!==$old||($t['body']??'')!==''){continue 2;}}
                $payload=$row['payload'];$payload['symbol']=$symbol;$payload['kind']='currency';
                $t=[];foreach(\Quint\Core\Locale::ALL as $locale){$t[$locale]=['title'=>$symbol,'body'=>''];}
                $records->save('markets',(int)$row['id'],['record_key'=>$key,'enabled'=>(string)$row['enabled'],'sort_order'=>(string)$row['sort_order'],'data'=>$payload,'t'=>$t],true);
            }
            (new Settings($db))->save('market-settings',['enabled'=>'1','provider'=>'ecb','refresh_minutes'=>'60'],[],true);
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction()){$db->rollBack();}throw $e;}
        \Quint\Automation\Setup::sync($db);
    }
}
