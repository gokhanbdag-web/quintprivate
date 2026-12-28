<?php
declare(strict_types=1);
namespace Quint\Content;
use PDO;

/**
 * Seeds only future events explicitly listed in Euronext N.V.'s own financial calendar.
 * This is not a pan-European issuer calendar and never implies coverage of other issuers.
 * The source snapshot was checked on 2026-12-28; editors must re-verify before extending it.
 */
final class InvestorCalendarSeed
{
    private const SOURCE='https://www.euronext.com/en/investor-relations/financial-calendar';
    private const CHECKED='28 December 2026';
    public static function run(PDO $db):void
    {
        $check=$db->prepare('SELECT setting_value FROM settings WHERE setting_key=?');
        $check->execute(['content.euronext_calendar_seed_v1']);
        if($check->fetchColumn()==='1'){return;}
        $events=[
            ['key'=>'euronext-2027-egm','date'=>'2027-01-26','type'=>'agm','titles'=>['en'=>'Euronext N.V. extraordinary general meeting','fr'=>'Assemblée générale extraordinaire d’Euronext N.V.','de'=>'Außerordentliche Hauptversammlung der Euronext N.V.','nl'=>'Buitengewone algemene vergadering van Euronext N.V.']],
            ['key'=>'euronext-2026-full-year-results','date'=>'2027-02-18','type'=>'earnings','titles'=>['en'=>'Euronext N.V. full-year 2026 results','fr'=>'Résultats annuels 2026 d’Euronext N.V.','de'=>'Jahresergebnis 2026 der Euronext N.V.','nl'=>'Jaarresultaten 2026 van Euronext N.V.']],
            ['key'=>'euronext-2027-q1-results','date'=>'2027-05-19','type'=>'earnings','titles'=>['en'=>'Euronext N.V. Q1 2027 results','fr'=>'Résultats du T1 2027 d’Euronext N.V.','de'=>'Ergebnisse des 1. Quartals 2027 der Euronext N.V.','nl'=>'Resultaten van Q1 2027 van Euronext N.V.']],
            ['key'=>'euronext-2027-agm','date'=>'2027-05-20','type'=>'agm','titles'=>['en'=>'Euronext N.V. annual general meeting','fr'=>'Assemblée générale annuelle d’Euronext N.V.','de'=>'Ordentliche Hauptversammlung der Euronext N.V.','nl'=>'Jaarlijkse algemene vergadering van Euronext N.V.']],
            ['key'=>'euronext-2027-q2-results','date'=>'2027-07-29','type'=>'earnings','titles'=>['en'=>'Euronext N.V. Q2 2027 results','fr'=>'Résultats du T2 2027 d’Euronext N.V.','de'=>'Ergebnisse des 2. Quartals 2027 der Euronext N.V.','nl'=>'Resultaten van Q2 2027 van Euronext N.V.']],
            ['key'=>'euronext-2027-q3-results','date'=>'2027-11-04','type'=>'earnings','titles'=>['en'=>'Euronext N.V. Q3 2027 results','fr'=>'Résultats du T3 2027 d’Euronext N.V.','de'=>'Ergebnisse des 3. Quartals 2027 der Euronext N.V.','nl'=>'Resultaten van Q3 2027 van Euronext N.V.']],
        ];
        $descriptions=[
            'en'=>'Scheduled date published in the official Euronext N.V. financial calendar. Source checked '.self::CHECKED.'. This is an issuer-specific event, not a calendar for all European listed companies.',
            'fr'=>'Date annoncée dans le calendrier financier officiel d’Euronext N.V. Source vérifiée le '.self::CHECKED.'. Cet événement concerne cet émetteur uniquement, et non toutes les sociétés cotées européennes.',
            'de'=>'Termin laut offiziellem Finanzkalender der Euronext N.V. Quelle geprüft am '.self::CHECKED.'. Dieses Ereignis betrifft ausschließlich diesen Emittenten, nicht alle europäischen börsennotierten Unternehmen.',
            'nl'=>'Geplande datum volgens de officiële financiële kalender van Euronext N.V. Bron gecontroleerd op '.self::CHECKED.'. Dit betreft uitsluitend deze uitgevende instelling, niet alle Europese beursgenoteerde bedrijven.',
        ];
        $insert=$db->prepare('INSERT IGNORE INTO admin_records(section,record_key,sort_order,enabled,payload) VALUES (?,?,?,?,?)');
        $translation=$db->prepare('INSERT IGNORE INTO admin_record_translations(record_id,locale,payload) VALUES (?,?,?)');
        foreach($events as $i=>$event){
            $payload=['symbol'=>'EURONEXT:ENX','event_type'=>$event['type'],'event_date'=>$event['date'],'source_name'=>'Euronext N.V. financial calendar','source_url'=>self::SOURCE];
            $insert->execute(['events',$event['key'],$i+1,1,json_encode($payload,JSON_THROW_ON_ERROR)]);
            $id=(int)$db->lastInsertId();
            if($id===0){$find=$db->prepare('SELECT id FROM admin_records WHERE section=? AND record_key=?');$find->execute(['events',$event['key']]);$id=(int)$find->fetchColumn();}
            if($id===0){throw new \\RuntimeException('Unable to resolve seeded investor event.');}
            foreach(['en','fr','de','nl'] as $locale){
                $copy=['title'=>$event['titles'][$locale],'description'=>$descriptions[$locale]];
                $translation->execute([$id,$locale,json_encode($copy,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
            }
        }
        $done=$db->prepare('INSERT INTO settings(setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
        $done->execute(['content.euronext_calendar_seed_v1','1']);
    }
}
