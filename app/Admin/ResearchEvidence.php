<?php
declare(strict_types=1);
namespace Quint\\Admin;

use Quint\\Content\\EuropeanMarkets;

final class ResearchEvidence
{
    private const OFFICIAL_PORTALS = [
        'EURONEXT:ASML' => 'https://www.asml.com/en/investors',
        'XETR:SAP' => 'https://www.sap.com/integrated-reports/en.html',
        'XETR:SIE' => 'https://www.siemens.com/global/en/company/investor-relations.html',
    ];

    public static function suggestion(string $symbol): ?array
    {
        if ($symbol === '') { return null; }
        $catalog = EuropeanMarkets::researchCatalog();
        if (!isset($catalog[$symbol])) {
            throw new \\InvalidArgumentException('Choose a share from the validated European equity catalogue.');
        }
        $issuer = $catalog[$symbol];
        $query = $issuer.' investor relations annual report financial results official';
        return [
            'symbol' => $symbol,
            'issuer' => $issuer,
            'publisher' => $issuer.' — Investor Relations',
            'portal' => self::OFFICIAL_PORTALS[$symbol] ?? null,
            'search_url' => 'https://www.google.com/search?'.http_build_query(['q'=>$query]),
            'query' => $query,
            'curated' => isset(self::OFFICIAL_PORTALS[$symbol]),
        ];
    }

    public static function officialPortals(): array
    {
        return self::OFFICIAL_PORTALS;
    }

    public static function isOfficialPortal(string $symbol, string $url): bool
    {
        return isset(self::OFFICIAL_PORTALS[$symbol]) && hash_equals(self::OFFICIAL_PORTALS[$symbol], $url);
    }
}
