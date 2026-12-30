<?php
declare(strict_types=1);
namespace Quint\Content;

/**
 * Official European issuer-disclosure starting points.
 *
 * These are discovery links, not a blanket permission to bulk-download,
 * transform or republish documents. Automated ingestion remains disabled
 * until the specific source terms and technical access rules are reviewed.
 */
final class EuropeanDisclosureSources
{
    private const SOURCES = [
        'NL' => [
            ['key'=>'afm-financial-reports','name'=>'AFM — Register of financial reporting','url'=>'https://www.afm.nl/en/sector/registers/meldingenregisters/financiele-verslaggeving','kind'=>'regulated_reports','access'=>'public_register','reuse'=>'manual_review','note'=>'Public annual and half-year reports filed by Dutch home-state issuers; CSV/XML exports are offered. Review source terms before automated reuse.'],
            ['key'=>'afm-shareholdings','name'=>'AFM — Substantial shareholdings and short positions','url'=>'https://www.afm.nl/en/sector/registers/meldingenregisters/substantiele-deelnemingen','kind'=>'ownership_disclosures','access'=>'public_register','reuse'=>'manual_review','note'=>'Public notifications of substantial holdings and short positions; verify each filing and its date.'],
            ['key'=>'issuer-ir','name'=>'Issuer investor-relations website','url'=>'','kind'=>'issuer_primary','access'=>'public_issuer_site','reuse'=>'issuer_terms_review','note'=>'Use the issuer-published annual report, interim report, results release and presentation as primary evidence.']
        ],
        'DE' => [
            ['key'=>'unternehmensregister','name'=>'Unternehmensregister — Company Register','url'=>'https://www.unternehmensregister.de/en','kind'=>'company_disclosures','access'=>'free_search_limited_documents','reuse'=>'manual_review','note'=>'Company searches and many publications are free. Retrieval of deposited annual financial statements can cost EUR 1.00 plus VAT; some retrievals require a security query. Do not automate CAPTCHA or paid retrieval.'],
            ['key'=>'issuer-ir','name'=>'Issuer investor-relations website','url'=>'','kind'=>'issuer_primary','access'=>'public_issuer_site','reuse'=>'issuer_terms_review','note'=>'Use issuer-published annual and half-year reports, results releases and presentations; retain the original document link.']
        ],
        'BE' => [
            ['key'=>'fsma-stori','name'=>'FSMA — STORI regulated information storage','url'=>'https://www.fsma.be/en/storage-regulated-information-stori','kind'=>'regulated_reports','access'=>'public_register','reuse'=>'manual_review','note'=>'Belgian central storage mechanism for regulated issuer information, including periodic and certain ongoing disclosures.'],
            ['key'=>'nbb-consult','name'=>'National Bank of Belgium — Consult annual accounts','url'=>'https://www.nbb.be/en/central-balance-sheet-office/consultation-data/consult','kind'=>'annual_accounts','access'=>'free_individual_consultation','reuse'=>'no_mass_download','note'=>'Annual accounts can be consulted free in PDF, XBRL and CSV formats where available. NBB terms say Consult is not intended for systematic or mass consultation/download.'],
            ['key'=>'issuer-ir','name'=>'Issuer investor-relations website','url'=>'','kind'=>'issuer_primary','access'=>'public_issuer_site','reuse'=>'issuer_terms_review','note'=>'Use issuer-published annual reports, interim reports, results releases and presentations as primary evidence.']
        ],
        'AT' => [
            ['key'=>'oekb-oam-issuer-info','name'=>'OeKB — OAM Issuer Info','url'=>'https://issuerinfo.oekb.at/','kind'=>'regulated_reports','access'=>'free_public_no_login','reuse'=>'original_documents_source_review','note'=>'Austria\'s central OAM provides free public access without login to original regulated issuer information, including annual and half-year financial reports, ad-hoc disclosures, total voting rights and capital, major holdings and own-share transactions. Link to original documents; review terms before automated republication.'],
            ['key'=>'wiener-borse-company-profile','name'=>'Wiener Börse — Company Profile','url'=>'https://www.wienerborse.at/en/knowledge/definitions-and-formulas/company-profile/','kind'=>'issuer_profile_and_reports','access'=>'public_exchange_issuer_information','reuse'=>'issuer_provided_content_review','note'=>'Issuer-provided profiles may include ISIN, listed nominal capital, share count, company descriptions, corporate calendar, annual and quarterly reports, corporate actions and voting-right changes. Availability varies by issuer and segment.'],
            ['key'=>'issuer-ir','name'=>'Issuer investor-relations website','url'=>'','kind'=>'issuer_primary','access'=>'public_issuer_site','reuse'=>'issuer_terms_review','note'=>'Use issuer-published annual reports, interim reports, results releases and presentations as primary evidence.']
        ],
        'EU' => [
            ['key'=>'esma-esef','name'=>'ESMA — ESEF corporate reporting requirements','url'=>'https://www.esma.europa.eu/issuer-disclosure/enforcement-corporate-reporting','kind'=>'reporting_standard','access'=>'public_guidance','reuse'=>'not_a_filing_feed','note'=>'Explains ESEF annual-report requirements. Find the actual filing through the issuer or its national Officially Appointed Mechanism (OAM).'],
            ['key'=>'issuer-ir','name'=>'Issuer investor-relations website','url'=>'','kind'=>'issuer_primary','access'=>'public_issuer_site','reuse'=>'issuer_terms_review','note'=>'Use the issuer-published annual report, interim report, results release and presentation as primary evidence.']
        ]
    ];

    public static function countryForSymbol(string $symbol, ?string $venue = null): string
    {
        $venue = strtolower(trim((string) $venue));
        if ($venue !== '') {
            return match ($venue) {
                'amsterdam' => 'NL',
                'xetra' => 'DE',
                'brussels' => 'BE',
                'wien', 'vienna' => 'AT',
                default => 'EU'
            };
        }
        $mic = strtoupper(trim(explode(':', $symbol, 2)[0] ?? ''));
        return match ($mic) {
            'XAMS' => 'NL',
            'VIE' => 'AT',
            'XETR' => 'DE',
            'XBRU' => 'BE',
            'XWBO' => 'AT',
            default => 'EU'
        };
    }

    public static function forSymbol(string $symbol, ?string $venue = null): array
    {
        if (!preg_match('/^(?:[A-Z0-9]{4}|VIE|EURONEXT|WIENERBORSE):[A-Z0-9][A-Z0-9. -]{0,24}$/D', strtoupper(trim($symbol)))) {
            return [];
        }
        $country = self::countryForSymbol($symbol, $venue);
        return self::SOURCES[$country];
    }

    public static function countryPriority(): array
    {
        return ['NL','DE','BE','AT','EU'];
    }
}
