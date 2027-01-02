<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
use Quint\Core\Database;use Quint\Core\Storage;use Quint\Core\Locale;use Quint\Content\FeaturePages;use Quint\Content\SiteData;use Quint\Admin\Records;
function invCheck(bool $ok,string $m):void{if(!$ok)throw new RuntimeException($m);}
function invReject(callable $fn,string $m):void{try{$fn();}catch(InvalidArgumentException $e){return;}throw new RuntimeException($m);}
$db=Database::connect(Storage::config());FeaturePages::ensure($db);
invCheck(\Quint\Content\TradingViewWidgets::locale('en')==='en','TradingView English widget locale');
invCheck(\Quint\Content\TradingViewWidgets::locale('fr')==='fr','TradingView French widget locale');
invCheck(\Quint\Content\TradingViewWidgets::locale('de')==='de_DE','TradingView German widget locale');
invCheck(\Quint\Content\TradingViewWidgets::locale('nl')==='nl_NL','TradingView Dutch widget locale');
invCheck(\Quint\Content\TradingViewWidgets::marketDataLevel('XETR:SAP')==='end_of_day','Xetra widget data level');
invCheck(\Quint\Content\TradingViewWidgets::marketDataLevel('MIL:ENEL')==='end_of_day','Milan widget data level');
invCheck(\Quint\Content\TradingViewWidgets::marketDataLevel('SIX:NESN')==='end_of_day','SIX widget data level');
invCheck(\Quint\Content\TradingViewWidgets::marketDataLevel('VIE:VIG')==='delayed','Vienna widget data level');
invCheck(\Quint\Content\TradingViewWidgets::marketDataLevel('BME:SAN')==='delayed','Madrid widget data level');
invCheck(\Quint\Content\TradingViewWidgets::marketDataLevel('EURONEXT:AD')==='not_listed','Euronext widget availability remains explicitly unverified');
$tvCatalogue=\Quint\Content\EuropeanMarkets::researchCatalog();
invCheck(count($tvCatalogue)===796,'TradingView coverage classification applies to the full 796-share catalogue');
foreach(array_keys($tvCatalogue) as $tvSymbol){
    invCheck(\Quint\Content\TradingViewWidgets::marketDataLevel($tvSymbol)!=='unknown','TradingView widget coverage mapping missing for '.$tvSymbol);
}
$stockNews=\Quint\Content\StockAnalysisData::relatedNews([
 ['id'=>1,'text'=>['title'=>'AALB announces new results','body'=>'Issuer update'],'data'=>['issuer_symbol'=>'EURONEXT:AALB','source_url'=>'https://issuer.example/a','published_at'=>'2026-12-28 09:00:00']],
 ['id'=>2,'text'=>['title'=>'Unrelated market story','body'=>'No issuer or ticker reference'],'data'=>['published_at'=>'2026-12-28 10:00:00']],
 ['id'=>3,'text'=>['title'=>'Industry update','body'=>'Aalberts N.V. reported a new development'],'data'=>['published_at'=>'2026-12-27 09:00:00']],
 ['id'=>4,'text'=>['title'=>'Same ticker appears in generic text','body'=>'AALB is mentioned without issuer confirmation'],'data'=>['published_at'=>'2026-12-29 09:00:00']],
 ['id'=>5,'text'=>['title'=>'Verified issuer update','body'=>'Exact listing association'],'data'=>['issuer_symbol'=>'EURONEXT:AALB','source_url'=>'https://issuer.example/a','published_at'=>'2026-12-30 09:00:00']],
 ['id'=>6,'text'=>['title'=>'Other exchange same ticker','body'=>'Ticker collision'],'data'=>['issuer_symbol'=>'XETR:AALB','published_at'=>'2026-12-31 09:00:00']]
], 'EURONEXT:AALB', 'Aalberts N.V.');
invCheck(count($stockNews)===1,'Only explicitly issuer-associated news is displayed and duplicate URLs are removed');
invCheck($stockNews[0]['text']['title']==='Verified issuer update','Verified issuer news remains newest-first after deduplication');
invCheck(\Quint\Content\StockAnalysisData::relatedNews([
 ['text'=>['title'=>'AALB ticker text only'],'data'=>['published_at'=>'2026-12-30 09:00:00']]
], 'EURONEXT:AALB', 'Aalberts N.V.')===[],'Ticker text alone must not associate market-wide news');
$sampleQuote=['series_json'=>json_encode([
 ['time'=>strtotime('2026-12-26 10:00:00 UTC'),'value'=>100.0],
 ['time'=>strtotime('2026-12-27 10:00:00 UTC'),'value'=>102.0],
 ['time'=>strtotime('2026-12-28 10:00:00 UTC'),'value'=>105.0]
],JSON_THROW_ON_ERROR)];
$ratios=\Quint\Content\StockAnalysisData::derivedRatios([
 'revenue'=>['value'=>1000,'unit'=>'EUR','period_start'=>'2026-01-01','period_end'=>'2026-12-31'],
 'net_income'=>['value'=>120,'unit'=>'EUR','period_start'=>'2026-01-01','period_end'=>'2026-12-31'],
 'total_assets'=>['value'=>2000,'unit'=>'EUR','period_end'=>'2026-12-31'],
 'free_cash_flow'=>['value'=>80,'unit'=>'EUR','period_start'=>'2026-01-01','period_end'=>'2026-12-31']
]);
invCheck(abs($ratios['net_margin']-12.0)<0.0001&&abs($ratios['return_on_assets']-6.0)<0.0001&&abs($ratios['free_cash_flow_margin']-8.0)<0.0001,'Derived ratios use period- and currency-matched sourced facts');
$unsafeRatios=\Quint\Content\StockAnalysisData::derivedRatios([
 'revenue'=>['value'=>1000,'unit'=>'EUR','period_start'=>'2026-01-01','period_end'=>'2026-12-31'],
 'net_income'=>['value'=>120,'unit'=>'USD','period_start'=>'2026-01-01','period_end'=>'2026-12-31']
]);
invCheck($unsafeRatios===[],'Ratios reject mixed currencies');
$performance=\Quint\Content\StockAnalysisData::performance($sampleQuote);
invCheck(isset($performance['1D'])&&abs($performance['1D']-((105/102-1)*100))<0.0001,'One-day performance is calculated from observed series data');
invCheck(count(\Quint\Content\StockAnalysisData::chartPoints($sampleQuote))===3,'Chart coordinates derive from observed quote series');
invCheck(\Quint\Content\StockAnalysisData::performance(['series_json'=>'[]'])===[],'Missing price history does not produce invented performance');

// Isolate the seed acceptance from prior public-request upgrade execution in the same integration run.
$db->exec("DELETE FROM admin_records WHERE section='events' AND record_key LIKE 'euronext-%'");
$db->exec("DELETE FROM settings WHERE setting_key IN ('content.euronext_calendar_seed_v1','content.european_issuer_calendar_seed_v1')");
$db->exec("DELETE FROM admin_records WHERE section='events' AND (record_key LIKE 'asml-%' OR record_key LIKE 'sap-%' OR record_key LIKE 'siemens-%')");
\Quint\Content\InvestorCalendarSeed::run($db);
\Quint\Content\EuropeanIssuerCalendarSeed::run($db);
$calendar=new \Quint\Admin\Records($db);$seeded=0;foreach(['euronext-2027-egm','euronext-2026-full-year-results','euronext-2027-q1-results','euronext-2027-agm','euronext-2027-q2-results','euronext-2027-q3-results'] as $key){$event=$calendar->byKey('events',$key);invCheck($event!==null&&(int)$event['enabled']===1,'Missing verified Euronext event '.$key);invCheck(str_starts_with($event['payload']['source_url'],'https://www.euronext.com/'),'Event source is not Euronext primary source');invCheck(count($event['translations'])===4,'Event missing four-language content '.$key);$seeded++;}invCheck($seeded===6,'Verified Euronext calendar seed count');
$issuerKeys=["asml-2026-q4-results","asml-2026-annual-report","asml-2027-q1-results","asml-2027-agm","asml-2027-capital-markets-day","sap-2026-q4-results","sap-2026-integrated-report","sap-2027-q1-results","sap-2027-agm","sap-2027-ex-dividend","sap-2027-dividend-payment","sap-2027-q2-results","sap-2027-q3-results","siemens-2027-q1-results","siemens-2027-q2-results","siemens-2027-q3-results","siemens-2027-q4-results"];
foreach($issuerKeys as $key){$event=$calendar->byKey('events',$key);invCheck($event!==null&&(int)$event['enabled']===1,'Missing verified issuer event '.$key);invCheck(str_starts_with($event['payload']['source_url'],'https://'),'Issuer event source must use HTTPS '.$key);invCheck(count($event['translations'])===4,'Issuer event missing four-language content '.$key);}
invCheck(count($issuerKeys)===17,'Verified ASML, SAP and Siemens issuer calendar seed count');
foreach(['research','screener','portfolio','events','reports','stock-analysis'] as $key){$q=$db->prepare('SELECT id,published FROM pages WHERE page_key=?');$q->execute([$key]);$row=$q->fetch();invCheck($row!==false&&(int)$row['published']===1,'Missing investor page '.$key);$q=$db->prepare('SELECT COUNT(*) FROM page_translations WHERE page_id=? AND title<>""');$q->execute([(int)$row['id']]);invCheck((int)$q->fetchColumn()===4,'Missing localized page '.$key);}
$repo=new Records($db);invCheck(count(Quint\Content\EuropeanMarkets::researchCatalog())===796,'Full 796-share European research catalogue');$symbol=(string)array_key_first(Quint\Content\EuropeanMarkets::researchCatalog());$t=[];foreach(Locale::ALL as $l)$t[$l]=['title'=>'CI research '.$l,'summary'=>'Sourced summary '.$l,'thesis'=>'Evidence-based thesis '.$l,'risks'=>'Risk disclosure '.$l,'conflicts'=>'No conflicts declared for CI fixture '.$l,'catalysts'=>''];
$input=['record_key'=>'ci-investor-research','sort_order'=>'1','enabled'=>'1','data'=>['symbol'=>$symbol,'stance'=>'neutral','horizon'=>'3-6m','risk'=>'medium','target_price'=>'','currency'=>'EUR','analysis_date'=>gmdate('Y-m-d'),'source_name'=>'CI source','source_url'=>'https://example.com/research'],'t'=>$t];
invReject(function()use($repo,$input){$x=$input;$x['data']['source_url']='http://example.com/research';$repo->save('research',0,$x);},'HTTP source accepted');
$missingConflict=$input;$missingConflict['record_key']='ci-investor-research-no-conflict';foreach(Locale::ALL as $l)$missingConflict['t'][$l]['conflicts']='';invReject(function()use($repo,$missingConflict){$repo->save('research',0,$missingConflict);},'Published research without conflict disclosures accepted');
$id=$repo->save('research',0,$input);$row=$repo->get('research',$id);invCheck($row!==null&&$row['payload']['symbol']===$symbol,'Research CRUD');invCheck(count((new SiteData($db,'en'))->records('research'))===1,'Public research read');
$ft=[];foreach(Locale::ALL as $l)$ft[$l]=['title'=>'CI metrics '.$l,'summary'=>'Sourced metrics '.$l];
$f=['record_key'=>'ci-investor-fundamentals','sort_order'=>'1','enabled'=>'1','data'=>['symbol'=>$symbol,'sector'=>'Technology','currency'=>'EUR','market_cap'=>'1000','pe_ratio'=>'20.5','dividend_yield'=>'2.1','debt_equity'=>'0.4','revenue_growth'=>'5.2','free_cash_flow'=>'120','as_of'=>gmdate('Y-m-d'),'source_name'=>'CI source','source_url'=>'https://example.com/metrics'],'t'=>$ft];$repo->save('fundamentals',0,$f);
$bad=$f;$bad['record_key']='ci-investor-fundamentals-bad';$bad['data']['pe_ratio']='not-numeric';invReject(function()use($repo,$bad){$repo->save('fundamentals',0,$bad);},'Invalid metric accepted');
$et=[];foreach(Locale::ALL as $l)$et[$l]=['title'=>'CI event '.$l,'description'=>'Sourced event detail '.$l];
$repo->save('events',0,['record_key'=>'ci-investor-event','sort_order'=>'1','enabled'=>'1','data'=>['symbol'=>$symbol,'event_type'=>'earnings','event_date'=>gmdate('Y-m-d'),'source_name'=>'CI source','source_url'=>'https://example.com/event'],'t'=>$et]);
$rt=[];foreach(Locale::ALL as $l)$rt[$l]=['title'=>'CI report '.$l,'summary'=>'Sourced report summary '.$l,'body'=>'Sourced report body '.$l];
$repo->save('reports',0,['record_key'=>'ci-investor-report','sort_order'=>'1','enabled'=>'1','data'=>['period'=>'CI week','published_at'=>gmdate('Y-m-d H:i:s'),'source_name'=>'CI source','source_url'=>'https://example.com/report'],'t'=>$rt]);
$projectTranslations=[];foreach(Locale::ALL as $l){$projectTranslations[$l]=['title'=>'CI issuer project '.$l,'body'=>'Source-backed project summary '.$l];}
$projectId=$repo->save('issuer-projects',0,['record_key'=>'ci-investor-project','sort_order'=>'1','enabled'=>'1','data'=>['symbol'=>$symbol,'status'=>'in-progress','announced_on'=>gmdate('Y-m-d'),'source_name'=>'Issuer project release','source_url'=>'https://issuer.example.test/projects/one'],'t'=>$projectTranslations]);
invCheck($repo->get('issuer-projects',$projectId)!==null,'Sourced issuer project CRUD');
$badProject=['record_key'=>'ci-investor-project-bad','sort_order'=>'1','enabled'=>'1','data'=>['symbol'=>$symbol,'status'=>'in-progress','announced_on'=>gmdate('Y-m-d'),'source_name'=>'Issuer project release','source_url'=>'http://issuer.example.test/projects/one'],'t'=>$projectTranslations];
invReject(function()use($repo,$badProject){$repo->save('issuer-projects',0,$badProject);},'Issuer project with non-HTTPS source accepted');
$profileTranslations=[];foreach(Locale::ALL as $l){$profileTranslations[$l]=['title'=>'CI issuer profile '.$l,'body'=>'Public company description '.$l];}
$profile=['record_key'=>'ci-investor-company-profile','sort_order'=>'1','enabled'=>'1','data'=>['symbol'=>$symbol,'legal_name'=>'Example Issuer N.V.','share_class'=>'Ordinary shares','industry'=>'Technology','headquarters'=>'Amsterdam','country'=>'Netherlands','website'=>'https://issuer.example.test/','founded_year'=>'1984','employees'=>'1200','share_capital'=>'EUR 1,000,000','shares_outstanding'=>'1000000','fiscal_year_end'=>'2026-12-31','as_of'=>gmdate('Y-m-d'),'source_name'=>'Issuer annual report','source_title'=>'Annual report 2026','source_date'=>gmdate('Y-m-d'),'source_url'=>'https://issuer.example.test/investors/annual-report.pdf'],'t'=>$profileTranslations];
$profileId=$repo->save('company-profiles',0,$profile);$profileRow=$repo->get('company-profiles',$profileId);invCheck($profileRow!==null&&$profileRow['payload']['symbol']===$symbol&&$profileRow['payload']['legal_name']==='Example Issuer N.V.'&&$profileRow['payload']['share_class']==='Ordinary shares','Company profile CRUD, legal name, share class and listing association');invCheck(count((new SiteData($db,'en'))->records('company-profiles'))===1,'Public company profile read');invCheck(isset(\Quint\Admin\Registry::records()['company-profiles']),'Company profile administration registry');
foreach(['research','fundamentals','events','reports','issuer-projects','company-profiles'] as $s){$q=$db->prepare('DELETE FROM admin_records WHERE section=? AND record_key LIKE ?');$q->execute([$s,'ci-investor-%']);}
echo "Investor platform acceptance passed: additive localized pages, sourced research, numeric metrics, events, weekly reports and HTTPS provenance.\n";
