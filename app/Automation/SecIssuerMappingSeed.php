<?php
declare(strict_types=1);
namespace Quint\Automation;
use PDO;
use Quint\Admin\Records;
use Quint\Core\Locale;

/** One-time seed of a listing/issuer pair verified against both primary sources. */
final class SecIssuerMappingSeed
{
    public static function run(PDO $db): void
    {
        $q=$db->prepare('SELECT setting_value FROM settings WHERE setting_key=?');$q->execute(['sec.issuer_seed_v1']);
        if($q->fetchColumn()==='1'){return;}
        $records=new Records($db);
        $mappings=[
            ['key'=>'sec-asml-euronext','symbol'=>'EURONEXT:ASML','cik'=>'0000937966','issuer'=>'ASML HOLDING NV','evidence'=>'https://investor.asml.com/share-information'],
        ];
        foreach($mappings as $mapping){
            if($records->byKey('sec-issuers',$mapping['key'])){continue;}
            $translations=[];foreach(Locale::ALL as $locale){$translations[$locale]=['title'=>$mapping['issuer'].' verified SEC issuer mapping'];}
            $records->save('sec-issuers',0,['record_key'=>$mapping['key'],'enabled'=>'1','sort_order'=>'10','data'=>[
                'symbol'=>$mapping['symbol'],'cik'=>$mapping['cik'],'issuer_name'=>$mapping['issuer'],'mapping_source_url'=>$mapping['evidence']
            ],'t'=>$translations]);
        }
        $q=$db->prepare('INSERT INTO settings(setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');$q->execute(['sec.issuer_seed_v1','1']);
    }
}
