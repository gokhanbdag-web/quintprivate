<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

use Quint\\Content\\EuropeanDisclosureSources;

function disclosureAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$venues = [
    ['NL','EURONEXT:ACOMO','Amsterdam','XAMS','EUR','afm-financial-reports'],
    ['BE','EURONEXT:ABI','Brussels','XBRU','EUR','fsma-stori'],
    ['FR','EURONEXT:OR','Paris','XPAR','EUR','amf-bdif'],
    ['DE','XETR:SAP','Xetra','XETR','EUR','unternehmensregister'],
    ['IT','MIL:UCG','Milano','XMIL','EUR','consob-listed-company-data'],
    ['ES','BME:ITX','Madrid','XMAD','EUR','cnmv-companies-search'],
    ['AT','VIE:EBS','Wien','XWBO','EUR','oekb-oam-issuer-info'],
    ['CH','SIX:RO','Zürich','XSWX','CHF','six-equity-issuers'],
    ['PT','EURONEXT:EDP','Lisboa','XLIS','EUR','cmvm-issuer-information'],
    ['IE','EURONEXT:RYA','Dublin','XDUB','EUR','euronext-dublin-company-news'],
];

foreach ($venues as [$country,$symbol,$venue,$mic,$currency,$expectedSource]) {
    $identity = EuropeanDisclosureSources::identity($symbol, $venue);
    disclosureAssert($identity['country'] === $country, $venue . ' resolves to the correct country');
    disclosureAssert($identity['mic'] === $mic, $venue . ' resolves to the correct MIC');
    disclosureAssert($identity['currency'] === $currency, $venue . ' resolves to the correct trading currency');
    disclosureAssert(EuropeanDisclosureSources::countryForSymbol($symbol, $venue) === $country, $venue . ' country lookup is consistent');

    $sources = EuropeanDisclosureSources::forSymbol($symbol, $venue, 'Issuer Example S.A.');
    disclosureAssert($sources !== [], $venue . ' exposes official issuer information sources');
    $keys = array_column($sources, 'key');
    disclosureAssert(in_array($expectedSource, $keys, true), $venue . ' exposes its expected national/exchange source');
    disclosureAssert(($sources[0]['search_hint'] ?? '') === 'Issuer Example S.A. · ' . $symbol, $venue . ' has an exact issuer/listing search hint');

    $sections = array_unique(array_column($sources, 'section'));
    disclosureAssert(in_array('filings', $sections, true), $venue . ' has a financial filings discovery source');
    foreach ($sources as $source) {
        disclosureAssert(preg_match('/^https:\\/\\//D', $source['url']) === 1, $venue . ' source links use HTTPS');
        disclosureAssert(in_array($source['section'], ['filings','capital','news','company'], true), 'Every source has a supported section');
        disclosureAssert(isset($source['access'], $source['reuse'], $source['note'], $source['search_hint']), 'Every source carries access, reuse and search context');
    }
}

disclosureAssert(EuropeanDisclosureSources::countryForSymbol('EURONEXT:ACOMO', 'Euronext Amsterdam') === 'NL', 'Full Amsterdam exchange label resolves to the Netherlands');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('EURONEXT:ABI', 'Euronext Brussels') === 'BE', 'Full Brussels exchange label resolves to Belgium');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('EURONEXT:OR', 'Euronext Paris') === 'FR', 'Full Paris exchange label resolves to France');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('XETR:SAP', 'Deutsche Börse Xetra') === 'DE', 'Full Xetra exchange label resolves to Germany');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('MIL:UCG', 'Borsa Italiana') === 'IT', 'Borsa Italiana alias resolves to Italy');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('BME:ITX', 'BME Spanish Exchanges') === 'ES', 'BME alias resolves to Spain');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('VIE:EBS', 'Wiener Börse') === 'AT', 'Wiener Börse alias resolves to Austria');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('SIX:RO', 'SIX Swiss Exchange') === 'CH', 'SIX alias resolves to Switzerland');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('EURONEXT:EDP', 'Euronext Lisbon') === 'PT', 'Euronext Lisbon alias resolves to Portugal');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('EURONEXT:RYA', 'Euronext Dublin') === 'IE', 'Euronext Dublin alias resolves to Ireland');

disclosureAssert(EuropeanDisclosureSources::countryForSymbol('XPAR:OR') === 'FR', 'Paris MIC resolves to France without a venue label');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('MIL:UCG') === 'IT', 'Milan legacy prefix resolves to Italy');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('BME:ITX') === 'ES', 'Madrid legacy prefix resolves to Spain');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('SIX:RO') === 'CH', 'Swiss legacy prefix resolves to Switzerland');
disclosureAssert(EuropeanDisclosureSources::identity('EURONEXT:ACOMO', 'Amsterdam')['isin_status'] === 'not_verified_in_legacy_catalogue', 'Legacy ISIN identity is never presented as verified');
disclosureAssert(EuropeanDisclosureSources::countryForSymbol('ZZZZ:ABC') === 'EU', 'Unknown listing prefixes retain a generic EU fallback');
disclosureAssert(EuropeanDisclosureSources::forSymbol('not-a-listing') === [], 'Invalid listing keys return no sources');

echo "European disclosure source acceptance passed: all ten venues, MICs, currencies, issuer search hints and official source links.\\n";
