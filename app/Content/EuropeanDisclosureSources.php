<?php
declare(strict_types=1);
namespace Quint\Content;

/**
 * Public issuer-information discovery links for every venue in the European
 * share catalogue. These links are discovery points, not a licence to scrape,
 * bulk-download, transform or republish the linked material.
 */
final class EuropeanDisclosureSources
{
    private const VENUES = [
        'Amsterdam' => ['country'=>'NL','country_name'=>'Netherlands','mic'=>'XAMS','exchange'=>'Euronext Amsterdam','currency'=>'EUR'],
        'Brussels' => ['country'=>'BE','country_name'=>'Belgium','mic'=>'XBRU','exchange'=>'Euronext Brussels','currency'=>'EUR'],
        'Paris' => ['country'=>'FR','country_name'=>'France','mic'=>'XPAR','exchange'=>'Euronext Paris','currency'=>'EUR'],
        'Xetra' => ['country'=>'DE','country_name'=>'Germany','mic'=>'XETR','exchange'=>'Deutsche Börse Xetra','currency'=>'EUR'],
        'Milano' => ['country'=>'IT','country_name'=>'Italy','mic'=>'XMIL','exchange'=>'Euronext Milan / Borsa Italiana','currency'=>'EUR'],
        'Madrid' => ['country'=>'ES','country_name'=>'Spain','mic'=>'XMAD','exchange'=>'BME Spanish Exchanges','currency'=>'EUR'],
        'Wien' => ['country'=>'AT','country_name'=>'Austria','mic'=>'XWBO','exchange'=>'Wiener Börse','currency'=>'EUR'],
        'Zürich' => ['country'=>'CH','country_name'=>'Switzerland','mic'=>'XSWX','exchange'=>'SIX Swiss Exchange','currency'=>'CHF'],
        'Lisboa' => ['country'=>'PT','country_name'=>'Portugal','mic'=>'XLIS','exchange'=>'Euronext Lisbon','currency'=>'EUR'],
        'Dublin' => ['country'=>'IE','country_name'=>'Ireland','mic'=>'XDUB','exchange'=>'Euronext Dublin','currency'=>'EUR'],
    ];

    private const SYMBOL_PREFIXES = [
        'XAMS'=>'Amsterdam','XBRU'=>'Brussels','XPAR'=>'Paris','XETR'=>'Xetra',
        'XMIL'=>'Milano','MIL'=>'Milano','XMAD'=>'Madrid','BME'=>'Madrid',
        'XWBO'=>'Wien','VIE'=>'Wien','WIENERBORSE'=>'Wien',
        'XSWX'=>'Zürich','SIX'=>'Zürich','XLIS'=>'Lisboa','LIS'=>'Lisboa',
        'XDUB'=>'Dublin','DUB'=>'Dublin',
    ];

    private const SOURCES = [
        'NL' => [
            ['key'=>'afm-financial-reports','section'=>'filings','name'=>'AFM — Register of financial reporting','url'=>'https://www.afm.nl/en/sector/registers/meldingenregisters/financiele-verslaggeving','access'=>'Public register; annual and semi-annual reports','reuse'=>'Link to the original filing; no bulk republication assumed','note'=>'Search the Dutch issuer name for annual and half-year financial reporting.'],
            ['key'=>'afm-issued-capital','section'=>'capital','name'=>'AFM — Issued capital notifications','url'=>'https://www.afm.nl/en/sector/registers/meldingenregisters/geplaatst-kapitaal','access'=>'Public register information','reuse'=>'Link to the original notice; verify its effective date','note'=>'Reported issued-capital changes; this is not a live share-count feed.'],
            ['key'=>'afm-shareholdings','section'=>'capital','name'=>'AFM — Substantial holdings and gross short positions','url'=>'https://www.afm.nl/en/sector/registers/meldingenregisters/substantiele-deelnemingen','access'=>'Public register with search and CSV/XML export','reuse'=>'Link to the original notice; do not infer current ownership from an old notice','note'=>'Contains reportable holdings and gross short-position notifications.'],
            ['key'=>'afm-inside-information','section'=>'news','name'=>'AFM — Publication of inside information','url'=>'https://www.afm.nl/en/sector/registers/meldingenregisters/openbaarmaking-voorwetenschap','access'=>'Public register','reuse'=>'Link to the original announcement; no article republication assumed','note'=>'Official archive of price-sensitive information disclosed by issuers.'],
            ['key'=>'euronext-company-news','section'=>'news','name'=>'Euronext — Company press releases','url'=>'https://live.euronext.com/en/markets/amsterdam/company-news-archive','access'=>'Public exchange announcement archive','reuse'=>'Open the original announcement; redistribution rights are not implied','note'=>'Filter/search Amsterdam issuer announcements by company name.'],
        ],
        'BE' => [
            ['key'=>'fsma-stori','section'=>'filings','name'=>'FSMA — STORI regulated information storage','url'=>'https://www.fsma.be/en/storage-regulated-information-stori','access'=>'Public central storage mechanism','reuse'=>'Link to the issuer filing; no bulk reuse assumed','note'=>'Regulated periodic and ongoing information filed by Belgian home-state issuers.'],
            ['key'=>'fsma-company-links','section'=>'company','name'=>'FSMA — Listed issuer investor-relations directory','url'=>'https://www.fsma.be/en/links-websites-listed-companies','access'=>'Public issuer-submitted directory','reuse'=>'Open the issuer website and follow its terms','note'=>'Official directory of investor-relations and regulated-information websites supplied by listed companies.'],
            ['key'=>'nbb-consult','section'=>'filings','name'=>'National Bank of Belgium — Consult annual accounts','url'=>'https://www.nbb.be/en/central-balance-sheet-office/consultation/consult?language=en','access'=>'Free individual consultation; PDF, XBRL and CSV where available','reuse'=>'Individual access does not grant systematic or mass-download rights','note'=>'Search by legal name or Belgian enterprise number for filed annual accounts.'],
            ['key'=>'nbb-capital-accounts','section'=>'capital','name'=>'National Bank of Belgium — Filed balance sheets and equity','url'=>'https://www.nbb.be/en/central-balance-sheet-office/consultation/consult?language=en','access'=>'Free individual consultation','reuse'=>'Link to the original account; no mass republication assumed','note'=>'Filed annual accounts contain balance-sheet and equity information.'],
            ['key'=>'euronext-company-news','section'=>'news','name'=>'Euronext — Company press releases','url'=>'https://live.euronext.com/en/markets/brussels/company-news-archive','access'=>'Public exchange announcement archive','reuse'=>'Open the original announcement; redistribution rights are not implied','note'=>'Search Euronext Brussels issuer announcements by company name.'],
        ],
        'FR' => [
            ['key'=>'amf-bdif','section'=>'filings','name'=>'AMF — BDIF financial disclosures database','url'=>'https://bdif.amf-france.org/','access'=>'Public search and document consultation/download','reuse'=>'Link to the original issuer disclosure; no bulk republication assumed','note'=>'Search listed issuers, financial disclosures, prospectuses, director declarations and threshold-crossing notices.'],
            ['key'=>'amf-listed-company-guidance','section'=>'company','name'=>'AMF — Where to find information about listed companies','url'=>'https://www.amf-france.org/en','access'=>'Public regulator guidance','reuse'=>'Guidance and discovery link; issuer documents remain with their publishers','note'=>'AMF directs investors to BDIF and the listed company’s own website for company documents.'],
            ['key'=>'euronext-company-news','section'=>'news','name'=>'Euronext — Company press releases','url'=>'https://live.euronext.com/en/markets/paris/company-news-archive','access'=>'Public exchange announcement archive','reuse'=>'Open the original announcement; redistribution rights are not implied','note'=>'Search Euronext Paris issuer announcements by company name.'],
        ],
        'DE' => [
            ['key'=>'unternehmensregister','section'=>'filings','name'=>'Unternehmensregister — Company Register','url'=>'https://www.unternehmensregister.de/en','access'=>'Public company search; some document retrieval may require payment or registration','reuse'=>'Link to original documents; no paid retrieval or bulk republication','note'=>'Search the exact legal company name. Do not automate paid document retrieval or access controls.'],
            ['key'=>'unternehmensregister-capital','section'=>'capital','name'=>'Unternehmensregister — Annual accounts and share capital','url'=>'https://www.unternehmensregister.de/en','access'=>'Public search; some filings may not be freely downloadable','reuse'=>'Link to original filings; no bulk republication assumed','note'=>'Search annual accounts, equity and capital disclosures by legal name.'],
            ['key'=>'bundesanzeiger-publications','section'=>'news','name'=>'Bundesanzeiger — Company publications and announcements','url'=>'https://www.bundesanzeiger.de/pub/en/search?0','access'=>'Public publication search','reuse'=>'Link to original publication; no bulk republication assumed','note'=>'Search the issuer legal name for legally relevant company publications.'],
        ],
        'IT' => [
            ['key'=>'consob-listed-company-data','section'=>'capital','name'=>'CONSOB — Listed companies: shareholdings, share capital and voting rights','url'=>'https://www.consob.it/web/area-pubblica/export-quotate','access'=>'Public register; downloadable current and historical datasets','reuse'=>'Use the official download/register; verify date and issuer before citing; no republication rights inferred','note'=>'CONSOB provides current and historical listed-company data for significant shareholders, share capital and voting rights.'],
            ['key'=>'consob-issuers','section'=>'filings','name'=>'CONSOB — Issuers and regulated information','url'=>'https://www.consob.it/en/web/consob/emittenti1','access'=>'Public regulator information and issuer disclosure guidance','reuse'=>'Link to the original filing or authorised storage mechanism','note'=>'Official issuer rules, regulated information, financial and non-financial disclosure references.'],
            ['key'=>'borsa-italiana-documents','section'=>'company','name'=>'Borsa Italiana — Company documents and SDIR announcements','url'=>'https://www.borsaitaliana.it/azioni/documenti/documenti/documenti-comunicati-sdir-info.en.htm','access'=>'Public source directory','reuse'=>'For regulated-market issuers follow authorised storage systems and issuer websites; do not copy third-party content','note'=>'Borsa Italiana explains where issuer announcements and documents are published; Euronext Growth Milan documents may also appear on issuer profiles.'],
        ],
        'ES' => [
            ['key'=>'cnmv-companies-search','section'=>'filings','name'=>'CNMV — Companies Search and official registers','url'=>'https://www.cnmv.es/portal/consultas/busquedaporentidad?lang=en','access'=>'Public official company-register search','reuse'=>'Link to the original filed information; no bulk republication assumed','note'=>'Search official registers for information filed about a company by legal name.'],
            ['key'=>'cnmv-issuer-information','section'=>'company','name'=>'CNMV — Issuer information and disclosure framework','url'=>'https://www.cnmv.es/portal/home.aspx?lang=en','access'=>'Public regulator website and registers','reuse'=>'Use original issuer/regulator documents; source terms apply','note'=>'Official supervisor for securities-market disclosure and listed-issuer information in Spain.'],
        ],
        'AT' => [
            ['key'=>'oekb-oam-issuer-info','section'=>'filings','name'=>'OeKB — OAM Issuer Info','url'=>'https://issuerinfo.oekb.at/','access'=>'Free public access; no login required; original issuer documents downloadable','reuse'=>'Link to the original document; automated republication requires separate terms review','note'=>'Central Austrian issuer platform for annual and half-year reports, ad-hoc disclosures and other issuer information.'],
            ['key'=>'oekb-capital-voting-rights','section'=>'capital','name'=>'OeKB — Capital, voting rights and major holdings disclosures','url'=>'https://issuerinfo.oekb.at/','access'=>'Free public access; no login required','reuse'=>'Link to the original issuer notice; do not calculate current figures from stale notices','note'=>'Search issuer disclosures on total voting rights, capital changes, major holdings and treasury shares.'],
            ['key'=>'wiener-borse-company-profile','section'=>'company','name'=>'Wiener Börse — Listed share and company information','url'=>'https://www.wienerborse.at/en/market-data/shares/','access'=>'Public exchange information; coverage varies by issuer','reuse'=>'Use as a discovery link; issuer content rights remain with the source','note'=>'Search issuer profiles for company information, reports, corporate calendars and actions.'],
            ['key'=>'oekb-issuer-news','section'=>'news','name'=>'OeKB — Issuer announcements and ad-hoc information','url'=>'https://issuerinfo.oekb.at/','access'=>'Free public access; no login required','reuse'=>'Link to original announcements; no bulk republication assumed','note'=>'Search by issuer name or ISIN and sort by publication date.'],
        ],
        'CH' => [
            ['key'=>'six-equity-issuers','section'=>'company','name'=>'SIX — List of Equity Issuers','url'=>'https://www.six-group.com/en/market-data/shares/companies.html','access'=>'Public issuer directory','reuse'=>'Use as an exchange discovery page; no bulk republication rights inferred','note'=>'Search company and symbol; the directory lists country, trading currency, share class and regulatory standard.'],
            ['key'=>'six-share-explorer','section'=>'company','name'=>'SIX — Share Explorer','url'=>'https://www.six-group.com/en/market-data/shares/share-explorer.html','access'=>'Public share search','reuse'=>'Use the original exchange page; no automated republishing assumed','note'=>'Search by company, symbol or ISIN and compare listed shares.'],
            ['key'=>'six-annual-interim-reports','section'=>'filings','name'=>'SIX — Annual and interim reporting requirements','url'=>'https://handbooks.six-group.com/en/investor-relations/ir-massnahmen/geschaefts-und-zwischenberichte','access'=>'Public exchange handbook and issuer reporting rules','reuse'=>'Guidance only; retrieve the report from the issuer’s own publication page','note'=>'SIX listing rules require annual and semi-annual reports for listed equity issuers; this is guidance, not a report archive.'],
            ['key'=>'six-significant-shareholdings','section'=>'capital','name'=>'SIX Exchange Regulation — Significant shareholders','url'=>'https://www.ser-ag.com/en/resources/notifications-market-participants/significant-shareholders.html','access'=>'Public notices','reuse'=>'Link to the original disclosure; verify the notice date and threshold','note'=>'Published notifications of significant shareholdings in Swiss listed companies.'],
        ],
        'PT' => [
            ['key'=>'cmvm-issuer-information','section'=>'filings','name'=>'CMVM — Issuer and regulated information','url'=>'https://www.cmvm.pt/','access'=>'Public regulator website; issuer information search available through the portal','reuse'=>'Link to the original issuer document; no bulk republication assumed','note'=>'Search the issuer name for regulated information and filed financial reports.'],
            ['key'=>'euronext-lisbon-company-news','section'=>'news','name'=>'Euronext Lisbon — Company press releases','url'=>'https://live.euronext.com/en/markets/lisbon/company-news-archive','access'=>'Public exchange announcement archive','reuse'=>'Open the original announcement; redistribution rights are not implied','note'=>'Search Lisbon issuer announcements, including periodic financial statements and corporate disclosures.'],
            ['key'=>'euronext-lisbon-market','section'=>'company','name'=>'Euronext Lisbon — Market and issuer information','url'=>'https://www.euronext.com/en/markets/lisbon','access'=>'Public exchange information','reuse'=>'Use as a discovery link; issuer content rights remain with the source','note'=>'Official Lisbon market information and links to local issuer/disclosure services.'],
        ],
        'IE' => [
            ['key'=>'euronext-dublin-company-news','section'=>'news','name'=>'Euronext Dublin — Company press releases','url'=>'https://live.euronext.com/en/products/equities/company-news-archive','access'=>'Public exchange announcement archive','reuse'=>'Open the original announcement; redistribution rights are not implied','note'=>'Choose Dublin as the trading location. Euronext Dublin operates Ireland’s regulated market and its central storage mechanism for regulated information.'],
            ['key'=>'central-bank-ireland-regulated-markets','section'=>'filings','name'=>'Central Bank of Ireland — Regulated markets and issuer transparency','url'=>'https://www.centralbank.ie/regulation/industry-market-sectors/investment-firms/regulated-markets','access'=>'Public regulator guidance','reuse'=>'Guidance and discovery link; issuer documents remain in the OAM/source archive','note'=>'The Central Bank identifies Euronext Dublin as Ireland’s regulated market and explains the regulatory framework.'],
        ],
        'EU' => [
            ['key'=>'esma-esef','section'=>'filings','name'=>'ESMA — ESEF corporate reporting guidance','url'=>'https://www.esma.europa.eu/issuer-disclosure/enforcement-corporate-reporting','access'=>'Public guidance','reuse'=>'Guidance only; link to the issuer or national OAM filing','note'=>'Use issuer websites or the national Officially Appointed Mechanism to locate original ESEF reports.'],
        ],
    ];

    public static function identity(string $symbol, ?string $venue = null): array
    {
        $venue = trim((string)$venue);
        $venueKey = match (mb_strtolower($venue, 'UTF-8')) {
            'amsterdam', 'euronext amsterdam', 'xams' => 'Amsterdam',
            'brussels', 'euronext brussels', 'xbru' => 'Brussels',
            'paris', 'euronext paris', 'xpar' => 'Paris',
            'xetra', 'deutsche börse xetra', 'deutsche boerse xetra', 'xetr' => 'Xetra',
            'milano', 'milan', 'borsa italiana', 'euronext milan', 'xmil' => 'Milano',
            'madrid', 'bme', 'bme spanish exchanges', 'xmad' => 'Madrid',
            'wien', 'vienna', 'wiener börse', 'wiener borse', 'xwbo', 'vie' => 'Wien',
            'zürich', 'zurich', 'six', 'six swiss exchange', 'xswx' => 'Zürich',
            'lisboa', 'lisbon', 'euronext lisbon', 'xlis' => 'Lisboa',
            'dublin', 'euronext dublin', 'xdub' => 'Dublin',
            default => '',
        };
        if ($venueKey === '') {
            $prefix = strtoupper(trim(explode(':', $symbol, 2)[0] ?? ''));
            $venueKey = self::SYMBOL_PREFIXES[$prefix] ?? '';
        }
        $identity = self::VENUES[$venueKey] ?? [
            'country'=>'EU','country_name'=>'Europe','mic'=>'','exchange'=>'European listing','currency'=>''
        ];
        $parts = explode(':', strtoupper(trim($symbol)), 2);
        $identity['symbol'] = strtoupper(trim($symbol));
        $identity['ticker'] = $parts[1] ?? '';
        $identity['isin_status'] = 'not_verified_in_legacy_catalogue';
        return $identity;
    }

    public static function countryForSymbol(string $symbol, ?string $venue = null): string
    {
        return self::identity($symbol, $venue)['country'];
    }

    public static function forSymbol(string $symbol, ?string $venue = null, string $issuerName = ''): array
    {
        if (!preg_match('/^[A-Z0-9]{2,12}:[A-Z0-9][A-Z0-9. -]{0,24}$/D', strtoupper(trim($symbol)))) {
            return [];
        }
        $country = self::countryForSymbol($symbol, $venue);
        $sources = self::SOURCES[$country] ?? self::SOURCES['EU'];
        $hint = trim($issuerName);
        $hint = $hint === '' ? strtoupper(trim($symbol)) : $hint . ' · ' . strtoupper(trim($symbol));
        foreach ($sources as &$source) {
            $source['search_hint'] = $hint;
        }
        unset($source);
        return $sources;
    }

    public static function countryPriority(): array
    {
        return ['NL','BE','FR','DE','IT','ES','AT','CH','PT','IE','EU'];
    }
}
