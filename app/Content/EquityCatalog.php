<?php
declare(strict_types=1);

namespace Quint\Content;

final class EquityCatalog
{
    private const REQUIRED = [
        'isin', 'ticker', 'issuer', 'exchange_mic', 'exchange_name',
        'country', 'currency', 'instrument_type', 'status',
        'source_name', 'source_url', 'verified_at',
    ];

    public static function isValidIsin(string $isin): bool
    {
        $isin = strtoupper(trim($isin));
        if (!preg_match('/^[A-Z]{2}[A-Z0-9]{9}[0-9]$/D', $isin)) {
            return false;
        }

        $expanded = '';
        foreach (str_split($isin) as $character) {
            $expanded .= ctype_alpha($character)
                ? (string) (ord($character) - 55)
                : $character;
        }

        $sum = 0;
        $double = false;
        for ($i = strlen($expanded) - 1; $i >= 0; $i--) {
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

    public static function validateInstrument(array $instrument): void
    {
        foreach (self::REQUIRED as $field) {
            if (!isset($instrument[$field]) || !is_string($instrument[$field]) || trim($instrument[$field]) === '') {
                throw new \InvalidArgumentException('Missing required equity field: ' . $field);
            }
        }

        if (!self::isValidIsin($instrument['isin'])) {
            throw new \InvalidArgumentException('Invalid ISIN checksum or format.');
        }
        if (!preg_match('/^[A-Z0-9.\-]{1,24}$/D', strtoupper($instrument['ticker']))) {
            throw new \InvalidArgumentException('Invalid exchange ticker.');
        }
        if (!preg_match('/^[A-Z0-9]{4}$/D', strtoupper($instrument['exchange_mic']))) {
            throw new \InvalidArgumentException('Invalid ISO 10383 market identifier code.');
        }
        if (!preg_match('/^[A-Z]{2}$/D', strtoupper($instrument['country']))) {
            throw new \InvalidArgumentException('Invalid ISO country code.');
        }
        if (!preg_match('/^[A-Z]{3}$/D', strtoupper($instrument['currency']))) {
            throw new \InvalidArgumentException('Invalid ISO 4217 currency code.');
        }
        if (!in_array($instrument['instrument_type'], ['common_share', 'preferred_share', 'depositary_receipt'], true)) {
            throw new \InvalidArgumentException('Non-equity instrument type is not allowed.');
        }
        if (!in_array($instrument['status'], ['active', 'inactive'], true)) {
            throw new \InvalidArgumentException('Invalid listing status.');
        }
        if (!str_starts_with($instrument['source_url'], 'https://')) {
            throw new \InvalidArgumentException('Equity source URL must use HTTPS.');
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $instrument['verified_at']);
        if (!$date || $date->format('Y-m-d') !== $instrument['verified_at']) {
            throw new \InvalidArgumentException('Invalid source verification date.');
        }
    }

    public static function validateDataset(array $dataset): void
    {
        if (($dataset['schema_version'] ?? null) !== 1
            || !isset($dataset['instruments'], $dataset['sources'])
            || !is_array($dataset['instruments'])
            || !is_array($dataset['sources'])) {
            throw new \InvalidArgumentException('Invalid equity catalogue document.');
        }

        $listings = [];
        foreach ($dataset['instruments'] as $instrument) {
            if (!is_array($instrument)) {
                throw new \InvalidArgumentException('Equity instrument must be an object.');
            }
            self::validateInstrument($instrument);
            $key = strtoupper($instrument['isin']) . '|' . strtoupper($instrument['exchange_mic']) . '|' . strtoupper($instrument['ticker']);
            if (isset($listings[$key])) {
                throw new \InvalidArgumentException('Duplicate exchange listing: ' . $key);
            }
            $listings[$key] = true;
        }
    }

    public static function load(string $path): array
    {
        $json = file_get_contents($path);
        if ($json === false) {
            throw new \RuntimeException('Equity catalogue cannot be read.');
        }
        $dataset = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($dataset)) {
            throw new \InvalidArgumentException('Equity catalogue root must be an object.');
        }
        self::validateDataset($dataset);
        return $dataset;
    }

    public static function search(array $instruments, string $query): array
    {
        $query = mb_strtolower(trim($query), 'UTF-8');
        if ($query === '') {
            return $instruments;
        }

        return array_values(array_filter($instruments, static function (array $instrument) use ($query): bool {
            foreach (['isin', 'ticker', 'issuer', 'exchange_mic', 'exchange_name', 'country'] as $field) {
                if (mb_strpos(mb_strtolower((string) ($instrument[$field] ?? ''), 'UTF-8'), $query, 0, 'UTF-8') !== false) {
                    return true;
                }
            }
            return false;
        }));
    }
}
