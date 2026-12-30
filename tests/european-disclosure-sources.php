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
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('XETR:SAP', 'Xetra') === 'DE', 'Xetra listings resolve to Germany sources');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('EURONEXT:ABI', 'Brussels') === 'BE', 'Brussels listings resolve to Belgium sources');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('WIENERBORSE:VIG', 'Wien') === 'AT', 'Wiener Börse listings resolve to Austria sources');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('XWBO:VIG') === 'AT', 'Vienna Stock Exchange MIC resolves to Austria sources');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('VIE:VIG') === 'AT', 'Catalogue Vienna prefix resolves to Austria sources');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('XPAR:OR') === 'EU', 'Other European venues use the EU fallback');

$nl = EuropeanDisclosureSources::forSymbol('EURONEXT:ASML', 'Amsterdam');
$de = EuropeanDisclosureSources::forSymbol('XETR:SAP', 'Xetra');
$be = EuropeanDisclosureSources::forSymbol('EURONEXT:ABI', 'Brussels');
$at = EuropeanDisclosureSources::forSymbol('VIE:VIG', 'Wien');
$eu = EuropeanDisclosureSources::forSymbol('XPAR:OR');

disclosureAssert(count($nl) === 3 && $nl[0]['key'] === 'afm-financial-reports', 'Dutch AFM financial reporting register is the first Dutch source');
disclosureAssert($nl[1]['key'] === 'afm-shareholdings', 'Dutch substantial holdings register is available');
disclosureAssert($de[0]['key'] === 'unternehmensregister', 'German Company Register is the first German source');
disclosureAssert(str_contains($de[0]['note'], 'EUR 1.00'), 'German deposited annual statement retrieval fee is disclosed');
disclosureAssert($be[0]['key'] === 'fsma-stori' && $be[1]['key'] === 'nbb-consult', 'Belgian FSMA STORI and NBB Consult are included');
disclosureAssert(str_contains($be[1]['note'], 'mass'), 'Belgian NBB restriction on systematic or mass retrieval is disclosed');
disclosureAssert($at[0]['key'] === 'oekb-oam-issuer-info' && $at[1]['key'] === 'wiener-borse-company-profile', 'Austria includes OeKB OAM and Wiener Börse issuer information');
disclosureAssert(str_contains($at[0]['note'], 'free public access without login'), 'Austrian OeKB public no-login access is described');
disclosureAssert($eu[0]['key'] === 'esma-esef', 'Other European markets have an ESMA ESEF reporting reference');
disclosureAssert(EuropeanDisclosureSources::forSymbol('not-a-listing') === [], 'Invalid listing key returns no sources');

foreach ([$nl, $de, $be, $at, $eu] as $sources) {
    foreach ($sources as $source) {
        if ($source['url'] !== '') {
            disclosureAssert(str_starts_with($source['url'], 'https://'), 'All official source links use HTTPS');
        }
        disclosureAssert(isset($source['access'], $source['reuse'], $source['note']), 'Every source exposes access and reuse constraints');
    }
}

echo "European disclosure source acceptance passed\n";
