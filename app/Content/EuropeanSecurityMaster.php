<?php
declare(strict_types=1);
namespace Quint\Content;

/**
 * Normalized security-master boundary for European equity listings.
 *
 * The legacy catalogue is intentionally exposed with missing ISINs marked as
 * unverified. Authoritative source feeds can be imported through importCsv().
 */
final class EuropeanSecurityMaster
{
    private const EXCHANGES = [
        'Amsterdam' => ['mic'=>'XAMS','name'=>'Euronext Amsterdam','country'=>'NL'],
        'Brussels' => ['mic'=>'XBRU','name'=>'Euronext Brussels','country'=>'BE'],
        'Paris' => ['mic'=>'XPAR','name'=>'Euronext Paris','country'=>'FR'],
        'Lisboa' => ['mic'=>'XLIS','name'=>'Euronext Lisbon','country'=>'PT'],
        'Dublin' => ['mic'=>'XDUB','name'=>'Euronext Dublin','country'=>'IE'],
        'Xetra' => ['mic'=>'XETR','name'=>'Deutsche Börse Xetra','country'=>'DE'],
        'Milano' => ['mic'=>'XMIL','name'=>'Borsa Italiana Euronext Milan','country'=>'IT'],
        'Madrid' => ['mic'=>'XMAD','name'=>'BME Spanish Exchanges','country'=>'ES'],
        'Wien' => ['mic'=>'XWBO','name'=>'Wiener Börse','country'=>'AT'],
        'Zürich' => ['mic'=>'XSWX','name'=>'SIX Swiss Exchange','country'=>'CH'],
    ];

    private const CSV_HEADERS = [
        'isin','issuer','symbol','mic','exchange_name','country','currency',
        'security_type','source_name','source_url','source_as_of'
    ];

    public static function legacyListings(?string $path = null): array
    {
        $path = $path ?? dirname(__DIR__, 2) . '/database/european-shares.json';
        $groups = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($groups)) {
            throw new \RuntimeException('security_catalog_invalid');
        }
        $listings = [];
        foreach ($groups as $groupName => $group) {
            if (!isset(self::EXCHANGES[$groupName]) || !is_array($group['stocks'] ?? null)) {
                throw new \RuntimeException('security_catalog_exchange_unknown');
            }
            $exchange = self::EXCHANGES[$groupName];
            foreach ($group['stocks'] as $symbol => $issuer) {
                $symbol = strtoupper(trim((string) $symbol));
                $issuer = trim((string) $issuer);
                if ($symbol === '' || $issuer === '') {
                    throw new \RuntimeException('security_catalog_listing_invalid');
                }
                $listings[] = [
                    'isin' => null,
                    'issuer' => $issuer,
                    'symbol' => $symbol,
                    'mic' => $exchange['mic'],
                    'exchange_name' => $exchange['name'],
                    'country' => $exchange['country'],
                    'currency' => null,
                    'security_type' => null,
                    'source_name' => 'QuintPrivate legacy catalogue',
                    'source_url' => null,
                    'source_as_of' => null,
                    'identity_status' => 'isin_unverified',
                ];
            }
        }
        self::assertUniqueListings($listings);
        return $listings;
    }

    public static function isValidIsin(string $isin): bool
    {
        $isin = strtoupper(trim($isin));
        if (!preg_match('/^[A-Z]{2}[A-Z0-9]{9}[0-9]$/D', $isin)) {
            return false;
        }
        $expanded = '';
        foreach (str_split($isin) as $char) {
            $expanded .= ctype_alpha($char) ? (string) (ord($char) - 55) : $char;
        }
        $sum = 0;
        $double = false;
        for ($i = strlen($expanded) - 1; $i >= 0; --$i) {
            $digit = (int) $expanded[$i];
            if ($double) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            $sum += $digit;
            $double = !$double;
        }
        return $sum % 10 === 0;
    }

    /**
     * Import a UTF-8 CSV only when every row carries an ISIN, listing identity,
     * source URL and source date. The caller remains responsible for ensuring
     * that the source licence permits the intended use and redistribution.
     */
    public static function importCsv(string $csv): array
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new \RuntimeException('security_feed_unavailable');
        }
        fwrite($stream, $csv);
        rewind($stream);
        $headers = fgetcsv($stream);
        if (!is_array($headers) || array_map('trim', $headers) !== self::CSV_HEADERS) {
            fclose($stream);
            throw new \InvalidArgumentException('security_feed_headers_invalid');
        }
        $rows = [];
        $line = 1;
        while (($values = fgetcsv($stream)) !== false) {
            ++$line;
            if ($values === [null] || $values === []) {
                continue;
            }
            if (count($values) !== count(self::CSV_HEADERS)) {
                fclose($stream);
                throw new \InvalidArgumentException('security_feed_columns_invalid:' . $line);
            }
            $row = array_combine(self::CSV_HEADERS, array_map('trim', $values));
            if (!self::isValidIsin($row['isin'])) {
                fclose($stream);
                throw new \InvalidArgumentException('security_feed_isin_invalid:' . $line);
            }
            if ($row['issuer'] === '' || !preg_match('/^[A-Z0-9. -]{1,24}$/D', strtoupper($row['symbol']))) {
                fclose($stream);
                throw new \InvalidArgumentException('security_feed_listing_invalid:' . $line);
            }
            if (!preg_match('/^[A-Z0-9]{4}$/D', strtoupper($row['mic']))
                || !preg_match('/^[A-Z]{2}$/D', strtoupper($row['country']))
                || !preg_match('/^[A-Z]{3}$/D', strtoupper($row['currency']))
                || $row['security_type'] === '' || $row['source_name'] === '') {
                fclose($stream);
                throw new \InvalidArgumentException('security_feed_reference_invalid:' . $line);
            }
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $row['source_as_of'], new \DateTimeZone('UTC'));
            if (!$date || $date->format('Y-m-d') !== $row['source_as_of']) {
                fclose($stream);
                throw new \InvalidArgumentException('security_feed_date_invalid:' . $line);
            }
            $url = filter_var($row['source_url'], FILTER_VALIDATE_URL);
            if (!$url || strtolower((string) parse_url($row['source_url'], PHP_URL_SCHEME)) !== 'https') {
                fclose($stream);
                throw new \InvalidArgumentException('security_feed_source_invalid:' . $line);
            }
            $rows[] = [
                'isin' => strtoupper($row['isin']),
                'issuer' => $row['issuer'],
                'symbol' => strtoupper($row['symbol']),
                'mic' => strtoupper($row['mic']),
                'exchange_name' => $row['exchange_name'],
                'country' => strtoupper($row['country']),
                'currency' => strtoupper($row['currency']),
                'security_type' => $row['security_type'],
                'source_name' => $row['source_name'],
                'source_url' => $row['source_url'],
                'source_as_of' => $row['source_as_of'],
                'identity_status' => 'verified_source',
            ];
        }
        fclose($stream);
        if ($rows === []) {
            throw new \InvalidArgumentException('security_feed_empty');
        }
        self::assertUniqueListings($rows);
        return $rows;
    }

    private static function assertUniqueListings(array $rows): void
    {
        $seen = [];
        foreach ($rows as $row) {
            $key = strtoupper($row['mic'] . ':' . $row['symbol']);
            if (isset($seen[$key])) {
                throw new \InvalidArgumentException('security_feed_duplicate_listing:' . $key);
            }
            $seen[$key] = true;
        }
    }
}
