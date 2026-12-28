<?php
declare(strict_types=1);
namespace Quint\Content;
use PDO;

/** Insert-only events copied from issuer-published 2027 financial calendars, checked 28 Dec 2026. */
final class EuropeanIssuerCalendarSeed
{
    private const CHECKED='28 December 2026';
    public static function run(PDO $db):void
    {
        $check=$db->prepare('SELECT setting_value FROM settings WHERE setting_key=?');
        $check->execute(['content.european_issuer_calendar_seed_v1']);
        if($check->fetchColumn()==='1'){return;}
        $events=[
            ['key'=>'asml-2026-q4-results','symbol'=>'XAMS:ASML','date'=>'2027-01-27','type'=>'earnings','source'=>'ASML Holding N.V. Statutory Interim Report 2026, financial calendar','url'=>'https://ourbrand.asml.com/asset/468514ab-2a25-42be-a284-1560ebebcb6a/Statu#page=25','titles'=>['en'=>'ASML Q4 and full-year 2026 results','fr'=>'Résultats du quatrième trimestre et de l’exercice 2026 d’ASML','de'=>'ASML-Ergebnisse für Q4 und das Gesamtjahr 2026','nl'=>'ASML-resultaten vierde kwartaal en boekjaar 2026']],
            ['key'=>'asml-2026-annual-report','symbol'=>'XAMS:ASML','date'=>'2027-02-24','type'=>'other','source'=>'ASML Holding N.V. Statutory Interim Report 2026, financial calendar','url'=>'https://ourbrand.asml.com/asset/468514ab-2a25-42be-a284-1560ebebcb6a/Statu#page=25','titles'=>['en'=>'ASML 2026 annual report publication','fr'=>'Publication du rapport annuel 2026 d’ASML','de'=>'Veröffentlichung des ASML-Geschäftsberichts 2026','nl'=>'Publicatie jaarverslag 2026 van ASML']],
            ['key'=>'asml-2027-q1-results','symbol'=>'XAMS:ASML','date'=>'2027-04-28','type'=>'earnings','source'=>'ASML Holding N.V. Statutory Interim Report 2026, financial calendar','url'=>'https://ourbrand.asml.com/asset/468514ab-2a25-42be-a284-1560ebebcb6a/Statu#page=25','titles'=>['en'=>'ASML Q1 2027 results','fr'=>'Résultats du premier trimestre 2027 d’ASML','de'=>'ASML-Ergebnisse für Q1 2027','nl'=>'ASML-resultaten eerste kwartaal 2027']],
            ['key'=>'asml-2027-agm','symbol'=>'XAMS:ASML','date'=>'2027-04-29','type'=>'agm','source'=>'ASML Holding N.V. Statutory Interim Report 2026, financial calendar','url'=>'https://ourbrand.asml.com/asset/468514ab-2a25-42be-a284-1560ebebcb6a/Statu#page=25','titles'=>['en'=>'ASML annual general meeting','fr'=>'Assemblée générale annuelle d’ASML','de'=>'Ordentliche Hauptversammlung von ASML','nl'=>'Jaarlijkse algemene vergadering van ASML']],
            ['key'=>'asml-2027-capital-markets-day','symbol'=>'XAMS:ASML','date'=>'2027-06-10','type'=>'other','source'=>'ASML Holding N.V. Statutory Interim Report 2026, financial calendar','url'=>'https://ourbrand.asml.com/asset/468514ab-2a25-42be-a284-1560ebebcb6a/Statu#page=25','titles'=>['en'=>'ASML Capital Markets Day','fr'=>'Journée des marchés financiers d’ASML','de'=>'ASML Capital Markets Day','nl'=>'ASML Capital Markets Day']],
            ['key'=>'sap-2026-q4-results','symbol'=>'XETR:SAP','date'=>'2027-01-28','type'=>'earnings','source'=>'SAP SE Investor Relations events calendar','url'=>'https://www.sap.com/investors/en/financial-documents-and-events/events.html','titles'=>['en'=>'SAP Q4 and FY 2026 financial results','fr'=>'Résultats financiers du T4 et de l’exercice 2026 de SAP','de'=>'SAP-Finanzergebnisse für Q4 und das Geschäftsjahr 2026','nl'=>'Financiële resultaten van SAP over Q4 en boekjaar 2026']],
            ['key'=>'sap-2026-integrated-report','symbol'=>'XETR:SAP','date'=>'2027-03-04','type'=>'other','source'=>'SAP SE Investor Relations events calendar','url'=>'https://www.sap.com/investors/en/financial-documents-and-events/events.html','titles'=>['en'=>'SAP 2026 integrated report publication','fr'=>'Publication du rapport intégré 2026 de SAP','de'=>'Veröffentlichung des integrierten SAP-Berichts 2026','nl'=>'Publicatie geïntegreerd verslag 2026 van SAP']],
            ['key'=>'sap-2027-q1-results','symbol'=>'XETR:SAP','date'=>'2027-04-22','type'=>'earnings','source'=>'SAP SE Investor Relations events calendar','url'=>'https://www.sap.com/investors/en/financial-documents-and-events/events.html','titles'=>['en'=>'SAP Q1 2027 financial results','fr'=>'Résultats financiers du T1 2027 de SAP','de'=>'SAP-Finanzergebnisse für Q1 2027','nl'=>'Financiële resultaten van SAP over Q1 2027']],
            ['key'=>'sap-2027-agm','symbol'=>'XETR:SAP','date'=>'2027-05-05','type'=>'agm','source'=>'SAP SE Investor Relations events calendar','url'=>'https://www.sap.com/investors/en/financial-documents-and-events/events.html','titles'=>['en'=>'SAP annual general meeting','fr'=>'Assemblée générale annuelle de SAP','de'=>'Ordentliche Hauptversammlung von SAP','nl'=>'Jaarlijkse algemene vergadering van SAP']],
            ['key'=>'sap-2027-ex-dividend','symbol'=>'XETR:SAP','date'=>'2027-05-06','type'=>'ex-date','source'=>'SAP SE Investor Relations events calendar','url'=>'https://www.sap.com/investors/en/financial-documents-and-events/events.html','titles'=>['en'=>'SAP ex-dividend date','fr'=>'Date ex-dividende de SAP','de'=>'Ex-Dividenden-Tag von SAP','nl'=>'Ex-dividenddatum van SAP']],
            ['key'=>'sap-2027-dividend-payment','symbol'=>'XETR:SAP','date'=>'2027-05-11','type'=>'dividend','source'=>'SAP SE Investor Relations events calendar','url'=>'https://www.sap.com/investors/en/financial-documents-and-events/events.html','titles'=>['en'=>'SAP dividend payment date','fr'=>'Date de paiement du dividende de SAP','de'=>'Dividendenzahlung von SAP','nl'=>'Dividendbetaaldatum van SAP']],
            ['key'=>'sap-2027-q2-results','symbol'=>'XETR:SAP','date'=>'2027-07-21','type'=>'earnings','source'=>'SAP SE Investor Relations events calendar','url'=>'https://www.sap.com/investors/en/financial-documents-and-events/events.html','titles'=>['en'=>'SAP Q2 and half-year 2027 financial results','fr'=>'Résultats financiers du T2 et du premier semestre 2027 de SAP','de'=>'SAP-Finanzergebnisse für Q2 und das erste Halbjahr 2027','nl'=>'Financiële resultaten van SAP over Q2 en het eerste halfjaar 2027']],
            ['key'=>'sap-2027-q3-results','symbol'=>'XETR:SAP','date'=>'2027-10-21','type'=>'earnings','source'=>'SAP SE Investor Relations events calendar','url'=>'https://www.sap.com/investors/en/financial-documents-and-events/events.html','titles'=>['en'=>'SAP Q3 2027 financial results','fr'=>'Résultats financiers du T3 2027 de SAP','de'=>'SAP-Finanzergebnisse für Q3 2027','nl'=>'Financiële resultaten van SAP over Q3 2027']],
            ['key'=>'siemens-2027-q1-results','symbol'=>'XETR:SIE','date'=>'2027-02-11','type'=>'earnings','source'=>'Siemens AG Investor Relations financial calendar','url'=>'https://www.siemens.com/de-de/company/investor-relations/financial-calendar/','titles'=>['en'=>'Siemens Q1 FY2027 results','fr'=>'Résultats du T1 de l’exercice 2027 de Siemens','de'=>'Siemens-Ergebnisse für Q1 des Geschäftsjahres 2027','nl'=>'Siemens-resultaten eerste kwartaal boekjaar 2027']],
            ['key'=>'siemens-2027-q2-results','symbol'=>'XETR:SIE','date'=>'2027-05-13','type'=>'earnings','source'=>'Siemens AG Investor Relations financial calendar','url'=>'https://www.siemens.com/de-de/company/investor-relations/financial-calendar/','titles'=>['en'=>'Siemens Q2 FY2027 results','fr'=>'Résultats du T2 de l’exercice 2027 de Siemens','de'=>'Siemens-Ergebnisse für Q2 des Geschäftsjahres 2027','nl'=>'Siemens-resultaten tweede kwartaal boekjaar 2027']],
            ['key'=>'siemens-2027-q3-results','symbol'=>'XETR:SIE','date'=>'2027-08-05','type'=>'earnings','source'=>'Siemens AG Investor Relations financial calendar','url'=>'https://www.siemens.com/de-de/company/investor-relations/financial-calendar/','titles'=>['en'=>'Siemens Q3 FY2027 results','fr'=>'Résultats du T3 de l’exercice 2027 de Siemens','de'=>'Siemens-Ergebnisse für Q3 des Geschäftsjahres 2027','nl'=>'Siemens-resultaten derde kwartaal boekjaar 2027']],
            ['key'=>'siemens-2027-q4-results','symbol'=>'XETR:SIE','date'=>'2027-11-11','type'=>'earnings','source'=>'Siemens AG Investor Relations financial calendar','url'=>'https://www.siemens.com/de-de/company/investor-relations/financial-calendar/','titles'=>['en'=>'Siemens Q4 FY2027 results','fr'=>'Résultats du T4 de l’exercice 2027 de Siemens','de'=>'Siemens-Ergebnisse für Q4 des Geschäftsjahres 2027','nl'=>'Siemens-resultaten vierde kwartaal boekjaar 2027']],
        ];
        $descriptions=[
            'en'=>'Scheduled issuer event. Primary source checked '.self::CHECKED.'. Dates can change; confirm with the linked issuer announcement before acting.',
            'fr'=>'Événement programmé par l’émetteur. Source primaire vérifiée le '.self::CHECKED.'. Les dates peuvent changer ; vérifiez l’annonce liée avant toute décision.',
            'de'=>'Vom Emittenten angekündigter Termin. Primärquelle geprüft am '.self::CHECKED.'. Termine können sich ändern; vor Entscheidungen die verlinkte Mitteilung prüfen.',
            'nl'=>'Door de uitgevende instelling geplande gebeurtenis. Primaire bron gecontroleerd op '.self::CHECKED.'. Datums kunnen wijzigen; controleer de gekoppelde aankondiging voordat u handelt.',
        ];
        $insert=$db->prepare('INSERT IGNORE INTO admin_records(section,record_key,sort_order,enabled,payload) VALUES (?,?,?,?,?)');
        $translation=$db->prepare('INSERT IGNORE INTO admin_record_translations(record_id,locale,payload) VALUES (?,?,?)');
        foreach($events as $i=>$event){
            $payload=['symbol'=>$event['symbol'],'event_type'=>$event['type'],'event_date'=>$event['date'],'source_name'=>$event['source'],'source_url'=>$event['url']];
            $insert->execute(['events',$event['key'],100+$i,1,json_encode($payload,JSON_THROW_ON_ERROR)]);
            $id=(int)$db->lastInsertId();
            if($id===0){$find=$db->prepare('SELECT id FROM admin_records WHERE section=? AND record_key=?');$find->execute(['events',$event['key']]);$id=(int)$find->fetchColumn();}
            if($id===0){throw new \RuntimeException('Unable to resolve seeded issuer event.');}
            foreach(['en','fr','de','nl'] as $locale){
                $copy=['title'=>$event['titles'][$locale],'description'=>$descriptions[$locale]];
                $translation->execute([$id,$locale,json_encode($copy,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
            }
        }
        $done=$db->prepare('INSERT INTO settings(setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
        $done->execute(['content.european_issuer_calendar_seed_v1','1']);
    }
}
