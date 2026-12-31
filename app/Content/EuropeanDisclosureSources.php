<?php
declare(strict_types=1);
namespace Quint\Content;

/**
 * Free public issuer-information discovery links for the four core markets.
 *
 * These links help a reader reach the official filing, capital, issuer-news
 * and company-information source. They do not grant a licence to scrape,
 * bulk-download, transform or republish the source material.
 */
final class EuropeanDisclosureSources
{
    private const VENUES = [
        'Amsterdam' => ['country'=>'NL','country_name'=>'Netherlands','mic'=>'XAMS','exchange'=>'Euronext Amsterdam','currency'=>'EUR'],
        'Brussels' => ['country'=>'BE','country_name'=>'Belgium','mic'=>'XBRU','exchange'=>'Euronext Brussels','currency'=>'EUR'],
        'Xetra' => ['country'=>'DE','country_name'=>'Germany','mic'=>'XETR','exchange'=>'Deutsche Börse Xetra','currency'=>'EUR'],
        'Wien' => ['country'=>'AT','country_name'=>'Austria','mic'=>'XWBO','exchange'=>'Wiener Börse','currency'=>'EUR'],
        'Vienna' => ['country'=>'AT','country_name'=>'Austria','mic'=>'XWBO','exchange'=>'Wiener Börse','currency'=>'EUR'],
    ];

    private const SOURCES = [
        'NL' => [
            ['key'=>'afm-financial-reports','section'=>'filings','name'=>'AFM — Register of financial reporting','url'=>'https://www.afm.nl/en/sector/registers/meldingenregisters/financiele-verslaggeving','access'=>'Public register; annual and semi-annual reports','reuse'=>'Link to the original filing; no bulk republication assumed','note'=>'Dutch home-state issuers file annual and half-year financial reports. The public register provides issuer-name search and CSV/XML export.'],
            ['key'=>'afm-issued-capital','section'=>'capital','name'=>'AFM — Issued capital notifications','url'=>'https://www.afm.nl/en/sector/registers/meldingenregisters/geplaatst-kapitaal','access'=>'Public register information','reuse'=>'Link to the original register; verify each notice and effective date','note'=>'Dutch issuers must notify changes in issued capital. The register is the primary route for reported capital changes; it is not a live share-count feed.'],
            ['key'=>'afm-shareholdings','section'=>'capital','name'=>'AFM — Substantial holdings and gross short positions','url'=>'https://www.afm.nl/en/sector/registers/meldingenregisters/substantiele-deelnemingen','access'=>'Public register with search and CSV/XML export','reuse'=>'Link to the original notice; do not infer current ownership from an old notification','note'=>'Shows reportable holdings and gross short positions, with the notification date and issuer.'],
            ['key'=>'afm-inside-information','section'=>'news','name'=>'AFM — Publication of inside information','url'=>'https://www.afm.nl/en/sector/registers/meldingenregisters/openbaarmaking-voorwetenschap','access'=>'Public register; updated several times daily','reuse'=>'Link to the original announcement; no article republication assumed','note'=>'Archive of price-sensitive issuer press releases disclosed under the Market Abuse Regulation.'],
            ['key'=>'euronext-company-news','section'=>'news','name'=>'Euronext — Company press releases (Amsterdam and Brussels filters)','url'=>'https://live.euronext.com/en/products/equities/company-news','access'=>'Public search page','reuse'=>'Use the original announcement link; redistribution rights are not implied','note'=>'Filter the trading location to Amsterdam and search the issuer name shown above.']
        ],
        'DE' => [
            ['key'=>'unternehmensregister','section'=>'filings','name'=>'Unternehmensregister — Company Register','url'=>'https://www.unternehmensregister.de/en','access'=>'Public company search; some filing retrieval may require payment or registration','reuse'=>'Link to original register documents; API bulk redistribution is prohibited by its terms','note'=>'Search the legal company name shown above. Not every deposited annual statement is available for free download; do not automate paid retrieval or access controls.'],
            ['key'=>'unternehmensregister-capital','section'=>'capital','name'=>'Unternehmensregister — Annual accounts and share capital','url'=>'https://www.unternehmensregister.de/en','access'=>'Public company search; some filed accounts may require payment or registration','reuse'=>'Link to original filings; no API bulk redistribution','note'=>'Search the company legal name for financial statements, equity and capital disclosures. Not every deposited statement is freely downloadable; do not automate paid retrieval or access controls.'],
            ['key'=>'bundesanzeiger-publications','section'=>'news','name'=>'Bundesanzeiger — Company publications and announcements','url'=>'https://www.bundesanzeiger.de/pub/en/search?0','access'=>'Public search for publications and legally relevant company news without registration','reuse'=>'Link to original publication; no bulk republication assumed','note'=>'Search the issuer legal name. This is an official publication search, not a real-time exchange-news feed.']
        ],
        'BE' => [
            ['key'=>'fsma-stori','section'=>'filings','name'=>'FSMA — STORI regulated information storage','url'=>'https://www.fsma.be/en/storage-regulated-information-stori','access'=>'Public central storage mechanism','reuse'=>'Link to the issuer filing as published; no bulk reuse assumed','note'=>'Contains regulated periodic and certain ongoing information filed by Belgian home-state issuers and Euronext Growth issuers.'],
            ['key'=>'fsma-company-links','section'=>'company','name'=>'FSMA — Listed issuer investor-relations directory','url'=>'https://www.fsma.be/en/links-websites-listed-companies','access'=>'Public directory of issuer-submitted website links','reuse'=>'Open the issuer website and follow its own terms','note'=>'Official FSMA directory linking to investor-relations or regulated-information pages supplied by listed issuers. Search the company name shown above.'],
            ['key'=>'nbb-consult','section'=>'filings','name'=>'National Bank of Belgium — Consult annual accounts','url'=>'https://www.nbb.be/en/central-balance-sheet-office/consultation/consult?language=en','access'=>'Free individual consultation; PDF, XBRL and CSV where available','reuse'=>'Not a systematic or mass-download permission; link to the original account','note'=>'Search the company legal name or enterprise number. NBB Consult provides filed annual accounts and legal-entity information free for individual consultation; the terms do not grant systematic or mass download rights.'],
            ['key'=>'nbb-capital-accounts','section'=>'capital','name'=>'National Bank of Belgium — Filed balance sheets and equity','url'=>'https://www.nbb.be/en/central-balance-sheet-office/consultation/consult?language=en','access'=>'Free individual consultation; XBRL and CSV where available','reuse'=>'Not a systematic or mass-download permission; link to the original filing','note'=>'Annual accounts contain the filed balance-sheet and equity information needed to assess capital structure. Search by legal name or Belgian enterprise number.'],
            ['key'=>'euronext-company-news','section'=>'news','name'=>'Euronext — Company press releases (Brussels and Amsterdam filters)','url'=>'https://live.euronext.com/en/products/equities/company-news','access'=>'Public search page','reuse'=>'Use the original announcement link; redistribution rights are not implied','note'=>'Filter the trading location to Brussels and search the issuer name shown above.']
        ],
        'AT' => [
            ['key'=>'oekb-oam-issuer-info','section'=>'filings','name'=>'OeKB — OAM Issuer Info','url'=>'https://issuerinfo.oekb.at/','access'=>'Free public access; no login required; original issuer documents downloadable','reuse'=>'Link to the original document; automated republication requires separate terms review','note'=>'Central Austrian issuer platform for annual and half-year reports, ad-hoc disclosures and other mandatory or optional issuer information. Search by issuer, ISIN or document details.'],
            ['key'=>'oekb-capital-voting-rights','section'=>'capital','name'=>'OeKB — Capital, voting rights and major holdings disclosures','url'=>'https://issuerinfo.oekb.at/','access'=>'Free public access; no login required','reuse'=>'Link to the original issuer notice; do not calculate a current denominator from stale notices','note'=>'OAM includes issuer disclosures on total voting rights, capital changes, major holdings and transactions in own shares.'],
            ['key'=>'wiener-borse-company-profile','section'=>'company','name'=>'Wiener Börse — Listed share and company information','url'=>'https://www.wienerborse.at/en/market-data/shares/','access'=>'Public exchange information; coverage varies by issuer','reuse'=>'Use the exchange page as a discovery link; issuer content rights remain with the source','note'=>'Use the issuer search to find the share profile, reports, corporate actions and issuer-provided company information.'],
            ['key'=>'oekb-issuer-news','section'=>'news','name'=>'OeKB — Issuer announcements and ad-hoc information','url'=>'https://issuerinfo.oekb.at/','access'=>'Free public access; no login required','reuse'=>'Link to original announcements; no bulk republication assumed','note'=>'Search the issuer name or ISIN and sort by publication date for the latest official disclosures.']
        ],
        'EU' => [
            ['key'=>'esma-esef','section'=>'filings','name'=>'ESMA — ESEF corporate reporting guidance','url'=>'https://www.esma.europa.eu/issuer-disclosure/enforcement-corporate-reporting','access'=>'Public guidance','reuse'=>'Guidance only; it is not an issuer filing feed','note'=>'Use the issuer website or the national Officially Appointed Mechanism to locate the original ESEF annual report.']
        ]
    ];

    public static function identity(string $symbol, ?string $venue = null): array
    {
        $venue = trim((string) $venue);
        // The share catalogue stores the trading-location label (for example,
        // "Amsterdam") separately from its provider prefix ("EURONEXT").
        // Resolve both canonical labels and human-readable exchange names so
        // the listing identity is never downgraded to a generic EU fallback.
        $venueKey = match (strtolower($venue)) {
            'amsterdam', 'euronext amsterdam', 'euronext: amsterdam', 'xams' => 'Amsterdam',
            'brussels', 'euronext brussels', 'euronext: brussels', 'xbru' => 'Brussels',
            'xetra', 'deutsche börse xetra', 'deutsche boerse xetra', 'xetr' => 'Xetra',
            'wien', 'vienna', 'wiener börse', 'wiener borse', 'xwbo' => 'Wien',
            default => $venue,
        };
        $identity = self::VENUES[$venueKey] ?? null;
        if ($identity === null) {
            $mic = strtoupper(trim(explode(':', $symbol, 2)[0] ?? ''));
            $identity = match ($mic) {
                'XAMS' => self::VENUES['Amsterdam'],
                'XBRU' => self::VENUES['Brussels'],
                'XETR' => self::VENUES['Xetra'],
                'XWBO', 'VIE', 'WIENERBORSE' => self::VENUES['Wien'],
                default => ['country'=>'EU','country_name'=>'Europe','mic'=>$mic,'exchange'=>'European listing','currency'=>'']
            };
        }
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
        if (!preg_match('/^(?:[A-Z0-9]{4}|VIE|EURONEXT|WIENERBORSE):[A-Z0-9][A-Z0-9. -]{0,24}$/D', strtoupper(trim($symbol)))) {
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
        return ['NL','DE','BE','AT','EU'];
    }
}
