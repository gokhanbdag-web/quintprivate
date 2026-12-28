<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

use Quint\Content\EquityCatalog;

function equityCatalogCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}
function equityCatalogReject(callable $callback, string $message): void
{
    try {
        $callback();
    } catch (InvalidArgumentException $exception) {
        return;
    }
    throw new RuntimeException($message);
}

equityCatalogCheck(EquityCatalog::isValidIsin('NL0010273215'), 'Valid Dutch ISIN accepted');
equityCatalogCheck(EquityCatalog::isValidIsin('DE000BAY0017'), 'Valid German ISIN accepted');
equityCatalogCheck(!EquityCatalog::isValidIsin('NL0010273214'), 'Invalid ISIN checksum rejected');
equityCatalogCheck(!EquityCatalog::isValidIsin('NL001027321'), 'Invalid ISIN length rejected');

$asml = [
    'isin' => 'NL0010273215',
    'ticker' => 'ASML',
    'issuer' => 'ASML Holding N.V.',
    'exchange_mic' => 'XAMS',
    'exchange_name' => 'Euronext Amsterdam',
    'country' => 'NL',
    'currency' => 'EUR',
    'instrument_type' => 'common_share',
    'status' => 'active',
    'source_name' => 'CI fixture',
    'source_url' => 'https://example.com/reference-data',
    'verified_at' => '2026-12-28',
];
EquityCatalog::validateInstrument($asml);
$otherVenue = $asml;
$otherVenue['exchange_mic'] = 'XETR';
$otherVenue['exchange_name'] = 'Xetra';
EquityCatalog::validateDataset([
    'schema_version' => 1,
    'sources' => [],
    'instruments' => [$asml, $otherVenue],
]);
equityCatalogReject(static function () use ($asml): void {
    $bad = $asml;
    $bad['isin'] = 'NL0010273214';
    EquityCatalog::validateInstrument($bad);
}, 'Bad ISIN accepted');
equityCatalogReject(static function () use ($asml): void {
    $bad = $asml;
    $bad['currency'] = 'EURO';
    EquityCatalog::validateInstrument($bad);
}, 'Invalid currency accepted');
equityCatalogReject(static function () use ($asml): void {
    $bad = $asml;
    $bad['instrument_type'] = 'etf';
    EquityCatalog::validateInstrument($bad);
}, 'ETF entered into equity-only catalogue');
equityCatalogReject(static function () use ($asml): void {
    $bad = $asml;
    $bad['source_url'] = 'http://example.com/reference-data';
    EquityCatalog::validateInstrument($bad);
}, 'Insecure source URL accepted');
equityCatalogReject(static function () use ($asml): void {
    EquityCatalog::validateDataset([
        'schema_version' => 1,
        'sources' => [],
        'instruments' => [$asml, $asml],
    ]);
}, 'Duplicate listing accepted');

$matches = EquityCatalog::search([$asml], 'NL0010273215');
equityCatalogCheck(count($matches) === 1 && $matches[0]['ticker'] === 'ASML', 'ISIN search');
equityCatalogCheck(count(EquityCatalog::search([$asml], 'amsterdam')) === 1, 'Exchange name search');
equityCatalogCheck(count(EquityCatalog::search([$asml], 'no-match')) === 0, 'Unknown query returns no matches');

$catalogPath = dirname(__DIR__) . '/database/equity-instruments.json';
$catalog = EquityCatalog::load($catalogPath);
equityCatalogCheck($catalog['schema_version'] === 1 && $catalog['instruments'] === [], 'Empty catalogue baseline is explicit and valid');
echo "Equity catalogue acceptance passed: ISIN checksum, listing identity, ISO fields, equity-only scope, provenance and search.\n";
