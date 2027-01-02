<?php
declare(strict_types=1);
namespace Quint\Automation;

use PDO;
use Quint\Content\EuropeanMarkets;

/**
 * Read-only enrichment from GLEIF's public CC0 Level 1 LEI data.
 * A listing is associated only when its catalogue legal name has one exact,
 * case-insensitive match with an ACTIVE entity and an ISSUED LEI registration.
 */
final class GleifIssuerDirectoryJob
{
    public const SEARCH_URL = 'https://api.gleif.org/api/v1/lei-records';
    public const RECORD_URL = 'https://api.gleif.org/api/v1/lei-records/';

    public static function ensureSchedule(PDO $db): void
    {
        $q = $db->prepare('INSERT INTO scheduled_jobs(job_key,interval_seconds,enabled,next_run) VALUES (?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE next_run=CASE WHEN VALUES(enabled)=1 AND (enabled=0 OR interval_seconds<>VALUES(interval_seconds)) THEN UTC_TIMESTAMP() ELSE next_run END,interval_seconds=VALUES(interval_seconds),enabled=VALUES(enabled)');
        $q->execute(['gleif.issuers',60,1]);
    }

    public static function ensureSchema(PDO $db): void
    {
        $db->exec("CREATE TABLE IF NOT EXISTS issuer_legal_entities (
            symbol VARCHAR(40) PRIMARY KEY,
            match_status VARCHAR(20) NOT NULL,
            lei CHAR(20) NULL,
            legal_name VARCHAR(255) NULL,
            registration_authority_id VARCHAR(32) NULL,
            registration_authority_name VARCHAR(255) NULL,
            registration_id VARCHAR(100) NULL,
            legal_form_code VARCHAR(16) NULL,
            legal_form_name VARCHAR(128) NULL,
            legal_jurisdiction CHAR(2) NULL,
            legal_country CHAR(2) NULL,
            legal_address VARCHAR(1200) NULL,
            headquarters_address VARCHAR(1200) NULL,
            entity_status VARCHAR(24) NULL,
            registration_status VARCHAR(24) NULL,
            entity_created DATE NULL,
            registration_started DATE NULL,
            record_updated DATE NULL,
            last_checked_at DATETIME NOT NULL,
            source_url VARCHAR(512) NULL,
            result_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            INDEX idx_issuer_legal_status_checked (match_status,last_checked_at),
            INDEX idx_issuer_legal_lei (lei)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public static function searchUrl(string $legalName): string
    {
        $query = http_build_query([
            'filter[entity.legalName]' => trim($legalName),
            'page[number]' => 1,
            'page[size]' => 50,
        ], '', '&', PHP_QUERY_RFC3986);
        return self::SEARCH_URL . '?' . $query;
    }

    private static function validLei(string $lei): bool
    {
        $lei = strtoupper(trim($lei));
        if (!preg_match('/^[A-Z0-9]{18}[0-9]{2}$/D', $lei)) {
            return false;
        }
        $expanded = '';
        foreach (str_split($lei) as $character) {
            $expanded .= ctype_alpha($character) ? (string)(ord($character) - 55) : $character;
        }
        $remainder = 0;
        foreach (str_split($expanded) as $digit) {
            $remainder = ($remainder * 10 + (int)$digit) % 97;
        }
        return $remainder === 1;
    }

    private static function comparableName(string $name): string
    {
        $name = mb_strtoupper(trim($name), 'UTF-8');
        return preg_replace('/\s+/u', ' ', $name) ?? $name;
    }

    private static function dateOnly($value): ?string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}/D', $value)) {
            return null;
        }
        $date = substr($value, 0, 10);
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, new \DateTimeZone('UTC'));
        return $parsed && $parsed->format('Y-m-d') === $date ? $date : null;
    }

    private static function address(array $address): string
    {
        $parts = [];
        $lines = $address['addressLines'] ?? [];
        if (is_array($lines)) {
            foreach ($lines as $line) {
                if (is_string($line) && trim($line) !== '') {
                    $parts[] = trim($line);
                }
            }
        }
        // GLEIF API v1 exposes CDF address lines as line1 through line4.
        foreach (['line1','line2','line3','line4'] as $field) {
            $value = $address[$field] ?? '';
            if (is_string($value) && trim($value) !== '') {
                $parts[] = trim($value);
            }
        }
        foreach (['addressNumber','addressNumberWithinBuilding','mailRouting','city','region','postalCode','country'] as $field) {
            $value = $address[$field] ?? '';
            if (is_string($value) && trim($value) !== '') {
                $parts[] = trim($value);
            }
        }
        return mb_substr(implode(', ', array_values(array_unique($parts))), 0, 1200, 'UTF-8');
    }

    private static function normalizedRecord(array $attributes, array $row): ?array
    {
        $entity = $attributes['entity'] ?? [];
        $registration = $attributes['registration'] ?? [];
        if (!is_array($entity) || !is_array($registration)) {
            return null;
        }
        $lei = strtoupper((string)($attributes['lei'] ?? $row['id'] ?? ''));
        $legalName = trim((string)($entity['legalName']['name'] ?? ''));
        if (!self::validLei($lei) || $legalName === '') {
            return null;
        }
        $registeredAt = is_array($entity['registeredAt'] ?? null) ? $entity['registeredAt'] : [];
        $legalForm = is_array($entity['legalForm'] ?? null) ? $entity['legalForm'] : [];
        $jurisdiction = is_array($entity['legalJurisdiction'] ?? null)
            ? (string)($entity['legalJurisdiction']['id'] ?? '')
            : (is_array($entity['jurisdiction'] ?? null)
                ? (string)($entity['jurisdiction']['id'] ?? '')
                : (string)($entity['jurisdiction'] ?? ''));
        $legalAddress = is_array($entity['legalAddress'] ?? null) ? $entity['legalAddress'] : [];
        $headquarters = is_array($entity['headquartersAddress'] ?? null) ? $entity['headquartersAddress'] : [];
        return [
            'lei' => $lei,
            'legal_name' => mb_substr($legalName, 0, 255, 'UTF-8'),
            'registration_authority_id' => mb_substr((string)($registeredAt['id'] ?? ''), 0, 32, 'UTF-8') ?: null,
            'registration_authority_name' => mb_substr((string)($registeredAt['other'] ?? ''), 0, 255, 'UTF-8') ?: null,
            'registration_id' => mb_substr((string)($entity['registeredAs'] ?? ''), 0, 100, 'UTF-8') ?: null,
            'legal_form_code' => mb_substr((string)($legalForm['id'] ?? ''), 0, 16, 'UTF-8') ?: null,
            'legal_form_name' => mb_substr((string)($legalForm['other'] ?? ''), 0, 128, 'UTF-8') ?: null,
            'legal_jurisdiction' => strtoupper(mb_substr($jurisdiction, 0, 2, 'UTF-8')) ?: null,
            'legal_country' => strtoupper(mb_substr((string)($legalAddress['country'] ?? ''), 0, 2, 'UTF-8')) ?: null,
            'legal_address' => self::address($legalAddress) ?: null,
            'headquarters_address' => self::address($headquarters) ?: null,
            'entity_status' => strtoupper((string)($entity['status'] ?? '')) ?: null,
            'registration_status' => strtoupper((string)($registration['status'] ?? '')) ?: null,
            'entity_created' => self::dateOnly($entity['creationDate'] ?? null),
            'registration_started' => self::dateOnly($registration['initialRegistrationDate'] ?? null),
            'record_updated' => self::dateOnly($registration['lastUpdateDate'] ?? null),
            'source_url' => self::RECORD_URL . $lei,
        ];
    }

    /**
     * Returns matched, not_found, not_current or ambiguous. Similar names are
     * never accepted; ambiguous exact-name results are not displayed.
     */
    public static function parseSearchResponse(string $json, string $expectedName): array
    {
        if (strlen($json) > 2097152 || trim($expectedName) === '') {
            throw new \InvalidArgumentException('gleif_response_invalid');
        }
        $document = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($document) || !is_array($document['data'] ?? null)) {
            throw new \RuntimeException('gleif_response_invalid');
        }
        $exact = [];
        $inactive = 0;
        foreach ($document['data'] as $row) {
            if (!is_array($row) || !is_array($row['attributes'] ?? null)) {
                continue;
            }
            $attributes = $row['attributes'];
            $actualName = (string)($attributes['entity']['legalName']['name'] ?? '');
            if (self::comparableName($actualName) !== self::comparableName($expectedName)) {
                continue;
            }
            $record = self::normalizedRecord($attributes, $row);
            if ($record === null) {
                continue;
            }
            if ($record['entity_status'] !== 'ACTIVE' || $record['registration_status'] !== 'ISSUED') {
                $inactive++;
                continue;
            }
            $exact[$record['lei']] = $record;
        }
        if (count($exact) > 1) {
            return ['status'=>'ambiguous','record'=>null,'count'=>count($exact)];
        }
        if (count($exact) === 1) {
            return ['status'=>'matched','record'=>array_values($exact)[0],'count'=>1];
        }
        return ['status'=>$inactive > 0 ? 'not_current' : 'not_found','record'=>null,'count'=>$inactive];
    }

    private static function dueListings(PDO $db): array
    {
        $catalog = EuropeanMarkets::researchCatalog();
        $existing = [];
        foreach ($db->query('SELECT symbol,match_status,last_checked_at FROM issuer_legal_entities')->fetchAll() as $row) {
            $existing[$row['symbol']] = $row;
        }
        $now = time();
        $due = [];
        foreach ($catalog as $symbol => $name) {
            $row = $existing[$symbol] ?? null;
            if ($row === null) {
                $due[$symbol] = $name;
                continue;
            }
            $checked = strtotime((string)$row['last_checked_at'] . ' UTC') ?: 0;
            $age = max(0, $now - $checked);
            $retryAfter = $row['match_status'] === 'failed' ? 900 : 7776000;
            if ($age >= $retryAfter) {
                $due[$symbol] = $name;
            }
        }
        return $due;
    }

    public static function isDue(PDO $db): bool
    {
        self::ensureSchema($db);
        if (!self::dueListings($db)) {
            return false;
        }
        $due = $db->query("SELECT 1 FROM scheduled_jobs WHERE job_key='gleif.issuers' AND enabled=1 AND next_run<=UTC_TIMESTAMP()");
        return (bool)$due->fetchColumn();
    }

    private static function store(PDO $db, string $symbol, array $result): void
    {
        $r = $result['record'] ?? null;
        $fields = [
            'lei','legal_name','registration_authority_id','registration_authority_name','registration_id',
            'legal_form_code','legal_form_name','legal_jurisdiction','legal_country','legal_address',
            'headquarters_address','entity_status','registration_status','entity_created',
            'registration_started','record_updated','source_url'
        ];
        $values = [$symbol, $result['status']];
        foreach ($fields as $field) {
            $values[] = is_array($r) ? ($r[$field] ?? null) : null;
        }
        $values[] = (int)($result['count'] ?? 0);
        $sql = "INSERT INTO issuer_legal_entities
            (symbol,match_status,lei,legal_name,registration_authority_id,registration_authority_name,
             registration_id,legal_form_code,legal_form_name,legal_jurisdiction,legal_country,
             legal_address,headquarters_address,entity_status,registration_status,entity_created,
             registration_started,record_updated,source_url,result_count,last_checked_at)
            VALUES (".implode(',', array_fill(0, count($values), '?')).",UTC_TIMESTAMP())
            ON DUPLICATE KEY UPDATE
             match_status=VALUES(match_status),lei=VALUES(lei),legal_name=VALUES(legal_name),
             registration_authority_id=VALUES(registration_authority_id),
             registration_authority_name=VALUES(registration_authority_name),registration_id=VALUES(registration_id),
             legal_form_code=VALUES(legal_form_code),legal_form_name=VALUES(legal_form_name),
             legal_jurisdiction=VALUES(legal_jurisdiction),legal_country=VALUES(legal_country),
             legal_address=VALUES(legal_address),headquarters_address=VALUES(headquarters_address),
             entity_status=VALUES(entity_status),registration_status=VALUES(registration_status),
             entity_created=VALUES(entity_created),registration_started=VALUES(registration_started),
             record_updated=VALUES(record_updated),source_url=VALUES(source_url),
             result_count=VALUES(result_count),last_checked_at=UTC_TIMESTAMP()";
        $q = $db->prepare($sql);
        $q->execute($values);
    }

    public static function run(PDO $db, ?Transport $transport = null, int $limit = 1, ?string $prioritySymbol = null): string
    {
        self::ensureSchema($db);
        $pending = self::dueListings($db);
        if ($prioritySymbol !== null && isset($pending[$prioritySymbol])) {
            $priority = [$prioritySymbol => $pending[$prioritySymbol]];
            unset($pending[$prioritySymbol]);
            $pending = $priority + $pending;
        }
        $due = array_slice($pending, 0, max(1, min(10, $limit)), true);
        if (!$due) {
            return 'success';
        }
        $http = $transport ?? new HttpClient();
        foreach ($due as $symbol => $legalName) {
            try {
                $json = $http->request(
                    self::searchUrl($legalName),
                    ['Accept: application/vnd.api+json','User-Agent: QuintPrivate public issuer directory'],
                    null,
                    2097152
                );
                self::store($db, $symbol, self::parseSearchResponse($json, $legalName));
            } catch (\Throwable $error) {
                Events::log($db, 'gleif-issuers', $error instanceof HttpFailure && $error->status === 429 ? 'rate_limited' : 'lookup_failed');
                // Keep a previously verified record visible and retry after scheduler backoff.
                return 'time_limit';
            }
        }
        return self::dueListings($db) ? 'continuing' : 'success';
    }
}
