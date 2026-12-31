<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

use Quint\Content\EuropeanDisclosureSources;

function disclosureAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

disclosureAssert(EuropeanDisclosureSources::countryForSymbol('EURONEXT:ASML', 'Amsterdam') === 'NL', 'Amsterdam listings resolve to Netherlands sources');
disclosureAssert(EuropeanDisclosureSources::identity('EURONEXT:ASML', 'Euronext Amsterdam')['mic'] === 'XAMS', 'Full Amsterdam exchange label resolves to XAMS');
disclosureAssert(EuropeanDisclosureSources::identity('EURONEXT:ABI', 'Euronext Brussels')['mic'] === 'XBRU', 'Full Brussels exchange label resolves to XBRU');
disclosureAssert(EuropeanDisclosureSources::identity('XETR:SAP', 'Deutsche Börse Xetra')['mic'] === 'XETR', 'Full Xetra exchange label resolves to XETR');
disclosureAssert(EuropeanDisclosureSources::identity('VIE:VIG', 'Wiener Börse')['mic'] === 'XWBO', 'Full Vienna exchange label resolves to XWBO');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('XETR:SAP', 'Xetra') === 'DE', 'Xetra listings resolve to Germany sources');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('EURONEXT:ABI', 'Brussels') === 'BE', 'Brussels listings resolve to Belgium sources');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('WIENERBORSE:VIG', 'Wien') === 'AT', 'Wiener Börse listings resolve to Austria sources');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('XWBO:VIG') === 'AT', 'Vienna Stock Exchange MIC resolves to Austria sources');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('VIE:VIG') === 'AT', 'Catalogue Vienna prefix resolves to Austria sources');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('XPAR:OR') === 'EU', 'Other European venues use the EU fallback');

$nl = EuropeanDisclosureSources::forSymbol('EURONEXT:ASML', 'Amsterdam', 'ASML Holding N.V.');
$de = EuropeanDisclosureSources::forSymbol('XETR:SAP', 'Xetra', 'SAP SE');
$be = EuropeanDisclosureSources::forSymbol('EURONEXT:ABI', 'Brussels', 'Anheuser-Busch InBev SA/NV');
$at = EuropeanDisclosureSources::forSymbol('VIE:VIG', 'Wien', 'Vienna Insurance Group');
$eu = EuropeanDisclosureSources::forSymbol('XPAR:OR', 'Paris', 'L’Oréal');

$nlKeys = array_column($nl, 'key');
$deKeys = array_column($de, 'key');
$beKeys = array_column($be, 'key');
$atKeys = array_column($at, 'key');

disclosureAssert(in_array('afm-financial-reports', $nlKeys, true), 'Dutch AFM financial reports are available');
disclosureAssert(in_array('afm-issued-capital', $nlKeys, true), 'Dutch issued-capital register is available');
disclosureAssert(in_array('afm-shareholdings', $nlKeys, true), 'Dutch substantial-holdings register is available');
disclosureAssert(in_array('afm-inside-information', $nlKeys, true), 'Dutch issuer news register is available');
disclosureAssert(in_array('euronext-company-news', $nlKeys, true), 'Amsterdam issuer announcements are discoverable');

disclosureAssert(in_array('unternehmensregister', $deKeys, true), 'German Company Register is available');
disclosureAssert(in_array('unternehmensregister-capital', $deKeys, true), 'German annual accounts are available as a capital-information source');
disclosureAssert(in_array('bundesanzeiger-publications', $deKeys, true), 'German company publications and news search is available');

disclosureAssert(in_array('fsma-stori', $beKeys, true), 'Belgian FSMA STORI is available');
disclosureAssert(in_array('fsma-company-links', $beKeys, true), 'Belgian issuer investor-relations directory is available');
disclosureAssert(in_array('nbb-consult', $beKeys, true), 'Belgian NBB Consult annual accounts are available');
disclosureAssert(in_array('nbb-capital-accounts', $beKeys, true), 'Belgian annual accounts are also available in the capital section');
disclosureAssert(in_array('euronext-company-news', $beKeys, true), 'Brussels issuer announcements are discoverable');

disclosureAssert(in_array('oekb-oam-issuer-info', $atKeys, true), 'Austrian OeKB OAM is available');
disclosureAssert(in_array('oekb-capital-voting-rights', $atKeys, true), 'Austrian capital and voting-rights disclosures are available');
disclosureAssert(in_array('wiener-borse-company-profile', $atKeys, true), 'Wiener Börse company profiles are available');
disclosureAssert(in_array('oekb-issuer-news', $atKeys, true), 'Austrian issuer announcements are discoverable');

disclosureAssert(($nl[0]['search_hint'] ?? '') === 'ASML Holding N.V. · EURONEXT:ASML', 'Issuer name and exact listing are supplied as the search hint');
disclosureAssert(EuropeanDisclosureSources::identity('EURONEXT:ASML', 'Amsterdam')['mic'] === 'XAMS', 'Amsterdam identity includes the XAMS MIC');
disclosureAssert(EuropeanDisclosureSources::identity('XETR:SAP', 'Xetra')['mic'] === 'XETR', 'Xetra identity includes the XETR MIC');
disclosureAssert(EuropeanDisclosureSources::identity('EURONEXT:ABI', 'Brussels')['mic'] === 'XBRU', 'Brussels identity includes the XBRU MIC');
disclosureAssert(EuropeanDisclosureSources::identity('VIE:VIG', 'Wien')['mic'] === 'XWBO', 'Vienna identity includes the XWBO MIC');
disclosureAssert(EuropeanDisclosureSources::identity('EURONEXT:ASML', 'Amsterdam')['isin_status'] === 'not_verified_in_legacy_catalogue', 'Legacy ISIN identity is never presented as verified');
disclosureAssert($eu[0]['key'] === 'esma-esef', 'Other European markets have an ESMA ESEF reporting reference');
disclosureAssert(EuropeanDisclosureSources::forSymbol('not-a-listing') === [], 'Invalid listing key returns no sources');

foreach ([$nl, $de, $be, $at, $eu] as $sources) {
    foreach ($sources as $source) {
        disclosureAssert(preg_match('/^https:\/\//D', $source['url']) === 1, 'All official source links use HTTPS');
        disclosureAssert(in_array($source['section'], ['filings','capital','news','company'], true), 'Every link belongs to a visible issuer-page section');
        disclosureAssert(isset($source['access'], $source['reuse'], $source['note'], $source['search_hint']), 'Every source exposes access, reuse, provenance and issuer search context');
    }
}

echo "European disclosure source acceptance passed\n";
