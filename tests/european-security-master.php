<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';
use Quint\Content\EuropeanSecurityMaster;

function securityAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

securityAssert(EuropeanSecurityMaster::isValidIsin('US0378331005'), 'Known valid ISIN accepted');
securityAssert(EuropeanSecurityMaster::isValidIsin('AT0000730007'), 'Austrian ISIN accepted');
securityAssert(!EuropeanSecurityMaster::isValidIsin('US0378331004'), 'Invalid check digit rejected');
securityAssert(!EuropeanSecurityMaster::isValidIsin('US037833100'), 'Short ISIN rejected');
securityAssert(!EuropeanSecurityMaster::isValidIsin('XX0378331005'), 'Malformed country prefix rejected');

$listings = EuropeanSecurityMaster::legacyListings();
securityAssert(count($listings) === 796, 'All existing legacy listings represented');
securityAssert(count(Quint\\Content\\EuropeanMarkets::researchListings()) === 796, 'Normalized listings exposed through EuropeanMarkets');
$byMic = [];
foreach ($listings as $listing) {
    $byMic[$listing['mic']] = ($byMic[$listing['mic']] ?? 0) + 1;
    securityAssert($listing['isin'] === null && $listing['identity_status'] === 'isin_unverified', 'Legacy data must not fabricate ISINs');
}
securityAssert(($byMic['XWBO'] ?? 0) === 59, 'Wiener Börse legacy listings mapped to XWBO');
securityAssert(($byMic['XAMS'] ?? 0) === 91, 'Amsterdam legacy listings mapped to XAMS');
securityAssert(($byMic['XETR'] ?? 0) === 100, 'Xetra legacy listings mapped to XETR');

$header = 'isin,issuer,symbol,mic,exchange_name,country,currency,security_type,source_name,source_url,source_as_of';
$row = 'FR0000120404,Accor SA,AC,XPAR,Euronext Paris,FR,EUR,Ordinary Shares,Test Source,https://example.com/listings,2026-12-28';
$imported = EuropeanSecurityMaster::importCsv($header . "\n" . $row . "\n");
securityAssert(count($imported) === 1 && $imported[0]['isin'] === 'FR0000120404', 'Valid source row imported');
securityAssert($imported[0]['identity_status'] === 'verified_source', 'Imported row marked as source verified');

$invalid = false;
try {
    EuropeanSecurityMaster::importCsv($header . "\n" . str_replace('FR0000120404', 'FR0000120405', $row));
} catch (InvalidArgumentException $e) {
    $invalid = true;
}
securityAssert($invalid, 'Invalid ISIN import rejected');

$invalid = false;
try {
    EuropeanSecurityMaster::importCsv($header . "\n" . $row . "\n" . $row);
} catch (InvalidArgumentException $e) {
    $invalid = true;
}
securityAssert($invalid, 'Duplicate exchange listing rejected');

$invalid = false;
try {
    EuropeanSecurityMaster::importCsv($header . "\n" . str_replace('https://example.com', 'http://example.com', $row));
} catch (InvalidArgumentException $e) {
    $invalid = true;
}
securityAssert($invalid, 'Non-HTTPS source rejected');

echo "European security master acceptance passed\n";
