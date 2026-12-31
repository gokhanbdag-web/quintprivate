<?php
declare(strict_types=1);
namespace Quint\Admin;

// Stable technical field names are contracts for sessions 3 and 4, not public copy.
final class Registry
{
    public static function records(): array
    {
        $text=['Title','text'];
        $body=['Content','textarea'];
        $link=['Link','link'];
        return [
            'blocks'=>['Homepage blocks','content.manage',
                ['region'=>['Section','select',['hero'=>'Hero','markets'=>'Market strip','services'=>'Insights and principles','home-headings'=>'Homepage headings','calendar'=>'Economic calendar sources','information'=>'Corporate and legal information','overview'=>'Market overview','news'=>'News','callback'=>'Callback','custom'=>'Custom']]],
                ['title'=>$text,'subtitle'=>['Subtitle','text'],'body'=>$body,'button'=>['Button label','text'],'url'=>$link]],
            'menus'=>['Navigation menus','content.manage',
                ['location'=>['Location','select',['header'=>'Header','utility'=>'Utility','footer'=>'Footer']],'parent'=>['Parent record key (blank for top level)','text']],
                ['title'=>['Label','text'],'url'=>$link]],
            'header'=>['Header content','content.manage',[],['title'=>$text,'body'=>$body,'button'=>['Button label','text'],'url'=>$link]],
            'footer'=>['Footer content','content.manage',[],['title'=>$text,'body'=>$body,'url'=>$link]],
            'categories'=>['News categories','content.manage',[],['title'=>$text,'body'=>$body]],
            'news'=>['News articles','content.manage',
                ['issuer_symbol'=>['Verified issuer listing (blank for market-wide)','select',array_merge([''=>'Market-wide / unassigned'],\Quint\Content\EuropeanMarkets::researchCatalog())],'category'=>['Category key','text'],'source'=>['Source name','text'],'source_url'=>['Original source URL','url'],'published_at'=>['Publication date (UTC YYYY-MM-DD HH:MM:SS)','text']],
                ['title'=>$text,'slug'=>['Localized slug','text'],'body'=>['Permitted summary','textarea'],'seo_title'=>['SEO title','text'],'seo_description'=>['SEO description','textarea']]],
            'rss'=>['RSS sources','settings.manage',
                ['issuer_symbol'=>['Verified issuer listing (blank for market-wide feed)','select',array_merge([''=>'Market-wide / unassigned'],\Quint\Content\EuropeanMarkets::researchCatalog())],'url'=>['HTTPS feed URL','url'],'language'=>['Source language','select',['en'=>'English','fr'=>'French','de'=>'German','nl'=>'Flemish']],'category'=>['Category key','text'],'rights'=>['Permitted reuse confirmed','bool'],'article_rights'=>['Allow public article excerpt fetching (reuse and translation confirmed)','bool'],'article_scope'=>['Explicit approved HTTPS article origin or directory (e.g. https://publisher.example/news/)','url'],'license_url'=>['License or permission reference URL','url'],'license_notes'=>['Private permission evidence, restrictions and review date','textarea'],'excerpt_chars'=>['Maximum source excerpt characters (hard ceiling 600)','number',1,600,600],'excerpt_words'=>['Maximum source excerpt words (0 = no extra limit)','number',0,600,0],'excerpt_percent'=>['Maximum percentage of observed source characters (0 = no percentage limit)','number',0,100,0]],['title'=>$text,'license_notice'=>['Optional publisher-specific public notice','textarea']]],
            'markets'=>['Market instruments','settings.manage',
                ['symbol'=>['Provider symbol','text'],'kind'=>['Asset class','select',['index'=>'Index','equity'=>'Equity','currency'=>'Currency','commodity'=>'Commodity','crypto'=>'Crypto']],'region'=>['Placement','select',['hero'=>'Hero','ticker'=>'Ticker','overview'=>'Overview','detail'=>'Detail']]],['title'=>$text,'body'=>$body]],
            'research'=>['Equity research','content.manage',
                ['symbol'=>['Exchange-qualified stock','select',\Quint\Content\EuropeanMarkets::researchCatalog()],'stance'=>['Research stance','select',['positive'=>'Positive','neutral'=>'Neutral','negative'=>'Negative','watch'=>'Watch']],'horizon'=>['Research horizon','select',['1-3m'=>'1–3 months','3-6m'=>'3–6 months','6-12m'=>'6–12 months','12m+'=>'12 months or more']],'risk'=>['Risk level','select',['low'=>'Low','medium'=>'Medium','high'=>'High']],'target_price'=>['Indicative target price (optional)','text'],'currency'=>['Target currency (ISO code)','text'],'analysis_date'=>['Analysis date (UTC YYYY-MM-DD)','text'],'source_name'=>['Evidence publisher / source','text'],'source_title'=>['Evidence document title','text'],'source_date'=>['Evidence publication date (UTC YYYY-MM-DD)','text'],'source_url'=>['Evidence URL (HTTPS)','url']],
                ['title'=>$text,'summary'=>$body,'thesis'=>['Investment thesis and assumptions','textarea'],'risks'=>['Key risks and invalidation conditions','textarea'],'conflicts'=>['Conflict of interest and remuneration disclosures','textarea'],'catalysts'=>['Potential catalysts','textarea']]],
            'fundamentals'=>['Company fundamentals','content.manage',
                ['symbol'=>['Exchange-qualified stock','select',\Quint\Content\EuropeanMarkets::researchCatalog()],'sector'=>['Sector','text'],'currency'=>['Reporting currency (ISO code)','text'],'market_cap'=>['Market capitalisation (numeric)','text'],'pe_ratio'=>['P/E ratio (numeric)','text'],'dividend_yield'=>['Dividend yield percent (numeric)','text'],'debt_equity'=>['Debt / equity (numeric)','text'],'revenue_growth'=>['Revenue growth percent (numeric)','text'],'free_cash_flow'=>['Free cash flow (numeric)','text'],'as_of'=>['Observation date (UTC YYYY-MM-DD)','text'],'source_name'=>['Evidence publisher / source','text'],'source_title'=>['Evidence document title','text'],'source_date'=>['Evidence publication date (UTC YYYY-MM-DD)','text'],'source_url'=>['Evidence URL (HTTPS)','url']],
                ['title'=>$text,'summary'=>$body]],
            'issuer-projects'=>['Issuer investments and projects','content.manage',
                ['symbol'=>['Exchange-qualified issuer listing','select',\Quint\Content\EuropeanMarkets::researchCatalog()],'status'=>['Reported project status','select',['announced'=>'Announced','planned'=>'Planned','in-progress'=>'In progress','completed'=>'Completed','paused'=>'Paused','cancelled'=>'Cancelled']],'announced_on'=>['Announcement date (UTC YYYY-MM-DD)','text'],'source_name'=>['Primary source publisher','text'],'source_url'=>['Primary source URL (HTTPS)','url']],
                ['title'=>$text,'body'=>$body]],
            'company-profiles'=>['Company profiles','content.manage',
                ['symbol'=>['Exchange-qualified stock','select',\Quint\Content\EuropeanMarkets::researchCatalog()],'legal_name'=>['Registered legal company name','text'],'industry'=>['Industry / sector','text'],'headquarters'=>['Headquarters','text'],'country'=>['Country','text'],'website'=>['Official company website (HTTPS)','url'],'founded_year'=>['Founded year','number',1600,2100,2000],'employees'=>['Employees (reported number)','number',0,100000000,0],'share_capital'=>['Issued share capital (reported amount)','text'],'shares_outstanding'=>['Shares outstanding (reported number)','text'],'share_class'=>['Listed share class / type','text'],'fiscal_year_end'=>['Fiscal year end (YYYY-MM-DD)','text'],'as_of'=>['Profile observation date (UTC YYYY-MM-DD)','text'],'source_name'=>['Primary source publisher','text'],'source_title'=>['Source document title','text'],'source_date'=>['Source publication date (UTC YYYY-MM-DD)','text'],'source_url'=>['Primary source URL (HTTPS)','url']],
                ['title'=>$text,'body'=>$body]],
            'sec-issuers'=>['SEC issuer mappings','settings.manage',
                ['symbol'=>['Validated European listing (MIC:TICKER)','select',\Quint\Content\EuropeanMarkets::researchCatalog()],'cik'=>['SEC Central Index Key (10 digits)','text'],'issuer_name'=>['Exact SEC Company Facts issuer name','text'],'mapping_source_url'=>['Evidence URL confirming this listing-to-issuer mapping (HTTPS)','url']],
                ['title'=>$text]],
            'events'=>['Earnings and corporate events','content.manage',
                ['symbol'=>['Related share (blank for market-wide)','select',array_merge([''=>'Market-wide / macro event'],\Quint\Content\EuropeanMarkets::researchCatalog())],'event_type'=>['Event type','select',['earnings'=>'Earnings','dividend'=>'Dividend','ex-date'=>'Ex-dividend date','agm'=>'Shareholder meeting','guidance'=>'Company guidance','macro'=>'Macro event','other'=>'Other']],'event_date'=>['Event date (UTC YYYY-MM-DD)','text'],'source_name'=>['Evidence publisher / source','text'],'source_title'=>['Evidence document title','text'],'source_date'=>['Evidence publication date (UTC YYYY-MM-DD)','text'],'source_url'=>['Evidence URL (HTTPS)','url']],
                ['title'=>$text,'description'=>$body]],
            'reports'=>['Weekly market reports','content.manage',
                ['period'=>['Report period','text'],'published_at'=>['Publication date (UTC YYYY-MM-DD HH:MM:SS)','text'],'source_name'=>['Evidence publisher / source','text'],'source_title'=>['Evidence document title','text'],'source_date'=>['Evidence publication date (UTC YYYY-MM-DD)','text'],'source_url'=>['Evidence URL (HTTPS)','url']],
                ['title'=>$text,'summary'=>$body,'body'=>['Full report','textarea']]],
            'templates'=>['Email templates','settings.manage',[],['title'=>['Subject','text'],'body'=>['Message body','textarea']]],
            'stock-ticker'=>['Stock ticker','settings.manage',['symbol'=>['Exchange-qualified stock','select',\Quint\Content\EuropeanMarkets::stockCatalog()]],['title'=>$text]],
            'exchange-logos'=>['Exchange logos','content.manage',['image'=>['Approved local asset /assets/exchanges/filename.svg or image','link'],'rights'=>['Logo display permission confirmed','bool']],['title'=>$text]],
            'legal'=>['Legal & company content','content.manage',[],['title'=>$text,'body'=>$body,'url'=>$link]],
            'offices'=>['Contact offices','content.manage',
                ['address'=>['Street address (plain text)','textarea'],'phone'=>['International telephone (e.g. +44 20 1234 5678)','text']],['title'=>['Country / office name','text']]],
            'office-phones'=>['Additional contact telephones','content.manage',
                ['phones'=>['International telephone numbers (one per line)','textarea'],'standalone'=>['Show as a telephone-only country when no office exists','bool']],['title'=>['Country / contact name','text']]],
            'form-labels'=>['Form labels & messages','content.manage',[],['title'=>$text,'body'=>$body]],
            'strings'=>['Site interface strings','content.manage',[],['title'=>['Value','text'],'body'=>['Long value','textarea']]],
        ];
    }
    public static function settings(): array
    {
        return [
            'identity'=>['Company identity','settings.manage',[
                'brand'=>['Brand name','text'],'logo'=>['Logo local asset path','link'],'favicon'=>['Favicon local asset path','link'],'email'=>['Contact email','email'],'phone'=>['Contact telephone','text'],'website'=>['Canonical website URL','url'],
            ]],
            'appearance'=>['Appearance','settings.manage',[
                'navy'=>['Primary color','color','#101D30'],'steel'=>['Secondary color','color','#20364D'],'gold'=>['Accent color','color','#B39A64'],'paper'=>['Background color','color','#F3F5F7'],'white'=>['Surface color','color','#FFFFFF'],'heading_font'=>['Heading font','select',['serif'=>'Georgia / serif','sans'=>'System sans']],'body_font'=>['Body font','select',['sans'=>'System sans','serif'=>'Georgia / serif']],
            ]],
            'forms'=>['Form configuration','settings.manage',[
                'privacy_confirmed'=>['Identity, privacy notice and data controller details verified','bool',0],'callback_enabled'=>['Callback enabled','bool',0],'contact_enabled'=>['Contact enabled','bool',0],'notify_email'=>['Notification recipient','email'],'retention_days'=>['Retention days','number',1,3650,90],'callback_consent'=>['Require consent','bool',1],'contact_consent'=>['Require consent','bool',1],'callback_email'=>['Show callback email field','bool',1],'callback_country'=>['Show callback country field','bool',1],'contact_phone'=>['Show contact phone field','bool',1],
            ]],
            'translation'=>['Translation settings','settings.manage',[
                'enabled'=>['Automatic translation enabled','bool',0],'provider'=>['Translation provider','select',['azure'=>'Azure Translator F0','mymemory'=>'MyMemory (free)']],'mymemory_email'=>['MyMemory contact email (optional; raises free quota)','email'],'resource_id'=>['Azure F0 resource ID','text'],'region'=>['Azure region','text'],'api_key'=>['API key','secret'],'monthly_limit'=>['Azure monthly character limit','number',1,2000000,2000000],
            ]],
            'news-settings'=>['News automation settings','settings.manage',[
                'enabled'=>['Automatic news enabled','bool',0],'visitor_scheduler'=>['Automatic news import on site visits (no cron required)','bool',0],'interval'=>['Fetch interval in minutes','number',15,1440,60],'auto_publish'=>['Publish completed translations automatically','bool',0],
            ]],
            'market-settings'=>['Financial data settings','settings.manage',[
                'enabled'=>['Market data enabled','bool',0],'provider'=>['Free data source','select',['ecb'=>'ECB reference rates']],'refresh_minutes'=>['Refresh interval in minutes','number',1,1440,60],
            ]],
            'european-markets'=>['European equity markets','settings.manage',[
                'enabled'=>['Enable free TradingView display widgets','bool',0],
                'symbol_one'=>['Hero / first equity index','select',\Quint\Content\EuropeanMarkets::catalog()],
                'symbol_two'=>['Second equity index','select',array_merge(['CBOEEU:BDE40G'=>'Cboe Germany 40 (gross return)'],\Quint\Content\EuropeanMarkets::catalog())],
                'symbol_three'=>['Third equity index','select',array_merge(['CBOEEU:BFR40P'=>'Cboe France 40'],\Quint\Content\EuropeanMarkets::catalog())],
                'symbol_four'=>['Fourth equity index','select',array_merge(['CBOEEU:BUK100P'=>'Cboe UK 100'],\Quint\Content\EuropeanMarkets::catalog())],
            ]],
            'privacy-preferences'=>['Privacy preferences','settings.manage',['version'=>['Policy version (increment after a material change)','number',1,100000,1]]],
            'smtp'=>['SMTP settings','settings.manage',[
                'enabled'=>['Notifications enabled','bool',0],'host'=>['SMTP host','text'],'port'=>['SMTP port','number',1,65535,587],'security'=>['TLS mode','select',['starttls'=>'STARTTLS','tls'=>'Implicit TLS']],'username'=>['SMTP username','text'],'password'=>['SMTP password','secret'],'from_email'=>['From email','email'],'from_name'=>['From name','text'],
            ]],
            'seo'=>['Global SEO settings','settings.manage',[
                'indexable'=>['Allow search indexing','bool',0],'canonical'=>['Canonical base URL','url'],'default_image'=>['Default social image URL','link'],
            ]],
        ];
    }
    public static function defaultValue(array $field)
    {
        if ($field[1]==='number') { return $field[4]??$field[2]; }
        if ($field[1]==='select') { return (string) array_key_first($field[2]); }
        return $field[2]??'';
    }
}
