<?php
declare(strict_types=1);
namespace Quint\Content;
use PDO;
final class FeaturePages
{
    private const PAGES=[
      'research'=>['en'=>['research','QuintPrivate Research','Published equity research with dated evidence, clear assumptions and explicit risk notes.'],'fr'=>['recherche','Recherche QuintPrivate','Analyses boursières publiées avec sources datées, hypothèses claires et risques explicites.'],'de'=>['aktienresearch','QuintPrivate Aktienresearch','Veröffentlichte Aktienanalysen mit datierten Quellen, klaren Annahmen und ausgewiesenen Risiken.'],'nl'=>['aandelenonderzoek','QuintPrivate aandelenonderzoek','Gepubliceerd aandelenonderzoek met gedateerde bronnen, duidelijke aannames en expliciete risico’s.']],
      'screener'=>['en'=>['stock-screener','European stock screener','Explore European shares using published research and sourced company metrics.'],'fr'=>['filtre-actions','Filtreur d’actions européennes','Explorez les actions européennes selon les analyses publiées et les indicateurs sourcés.'],'de'=>['aktienfilter','Europäischer Aktienfilter','Durchsuchen Sie europäische Aktien anhand veröffentlichter Analysen und belegter Kennzahlen.'],'nl'=>['aandelenscreener','Europese aandelenscreener','Doorzoek Europese aandelen met gepubliceerde analyses en onderbouwde bedrijfsgegevens.']],
      'portfolio'=>['en'=>['portfolio','Virtual portfolio','Track a private watchlist and hypothetical positions stored only in this browser.'],'fr'=>['portefeuille','Portefeuille virtuel','Suivez une liste privée et des positions hypothétiques, conservées uniquement dans ce navigateur.'],'de'=>['portfolio','Virtuelles Portfolio','Verfolgen Sie eine private Merkliste und hypothetische Positionen, die nur in diesem Browser gespeichert sind.'],'nl'=>['portefeuille','Virtuele portefeuille','Volg een privélijst en hypothetische posities die uitsluitend in deze browser worden bewaard.']],
      'events'=>['en'=>['earnings-calendar','Earnings and corporate events','A sourced calendar of company results, dividends, shareholder meetings and corporate events.'],'fr'=>['calendrier-financier','Résultats et événements d’entreprise','Un calendrier sourcé des résultats, dividendes, assemblées et autres événements.'],'de'=>['finanzkalender','Ergebnisse und Unternehmensereignisse','Ein quellenbasierter Kalender für Geschäftszahlen, Dividenden und Unternehmensereignisse.'],'nl'=>['financiele-kalender','Resultaten en bedrijfsevenementen','Een onderbouwde kalender met resultaten, dividenden en bedrijfsevenementen.']],
      'reports'=>['en'=>['weekly-outlook','Weekly market outlook','Dated weekly market and sector reports with their underlying sources.'],'fr'=>['perspectives-hebdomadaires','Perspectives hebdomadaires','Rapports hebdomadaires datés sur les marchés et les secteurs, avec leurs sources.'],'de'=>['wochenausblick','Wöchentlicher Marktausblick','Datierte Wochenberichte zu Märkten und Sektoren mit Quellen.'],'nl'=>['weekoverzicht','Wekelijkse marktvooruitblik','Gedateerde weekrapporten over markten en sectoren met hun bronnen.']],
      'stock-analysis'=>['en'=>['stock-analysis','Company research','Company-level research, sourced metrics, valuation context and risk disclosures.'],'fr'=>['analyse-actions','Analyse d’entreprise','Analyses par entreprise, indicateurs sourcés, contexte de valorisation et risques.'],'de'=>['aktienanalyse','Unternehmensanalyse','Unternehmensanalysen, belegte Kennzahlen, Bewertungskontext und Risikohinweise.'],'nl'=>['aandelenanalyse','Bedrijfsanalyse','Bedrijfsanalyses, onderbouwde cijfers, waarderingscontext en risico’s.']]
    ];
    public static function ensure(PDO $db):void{
      InvestorCalendarSeed::run($db);EuropeanIssuerCalendarSeed::run($db);
      $q=$db->prepare('SELECT setting_value FROM settings WHERE setting_key=?');$q->execute(['content.investor_pages_v1']);if($q->fetchColumn()==='1')return;
      foreach(self::PAGES as $key=>$translations){
        $q=$db->prepare('INSERT IGNORE INTO pages(page_key,published) VALUES (?,1)');$q->execute([$key]);
        $q=$db->prepare('SELECT id FROM pages WHERE page_key=?');$q->execute([$key]);$id=(int)$q->fetchColumn();
        foreach($translations as $locale=>$copy){
          [$slug,$title,$body]=$copy;
          $q=$db->prepare('INSERT IGNORE INTO page_translations(page_id,locale,slug,title,body,seo_title,seo_description) VALUES (?,?,?,?,?,?,?)');
          $q->execute([$id,$locale,$slug,$title,$body,$title.' | QuintPrivate',$body]);
        }
      }
      $q=$db->prepare('INSERT IGNORE INTO settings(setting_key,setting_value) VALUES (?,?)');$q->execute(['content.investor_pages_v1','1']);
    }
}