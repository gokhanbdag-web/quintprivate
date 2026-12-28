<?php
declare(strict_types=1);
namespace Quint\Admin;

use Quint\Content\EuropeanMarkets;

final class ResearchEvidence
{
    private const OFFICIAL_PORTALS = [
        'EURONEXT:ASML' => 'https://www.investor.asml.com/',
        'XETR:SAP' => 'https://www.sap.com/investors/en/reports.html',
        'XETR:SIE' => 'https://www.siemens.com/en-us/company/investor-relations/',
    ];

    public static function suggestion(string $symbol): ?array
    {
        if ($symbol === '') { return null; }
        $catalog = EuropeanMarkets::researchCatalog();
        if (!isset($catalog[$symbol])) {
            throw new \InvalidArgumentException('Choose a share from the validated European equity catalogue.');
        }
        $issuer = $catalog[$symbol];
        $query = $issuer.' investor relations annual report financial results official';
        return [
            'symbol' => $symbol,
            'issuer' => $issuer,
            'publisher' => $issuer,
            'portal' => self::OFFICIAL_PORTALS[$symbol] ?? null,
            'search_url' => 'https://www.google.com/search?'.http_build_query(['q'=>$query]),
            'query' => $query,
            'curated' => isset(self::OFFICIAL_PORTALS[$symbol]),
        ];
    }

    public static function findDocuments(string $symbol, ?\Quint\Automation\Transport $transport = null): array
    {
        $suggestion = self::suggestion($symbol);
        if ($suggestion === null || $suggestion['portal'] === null || !class_exists(\DOMDocument::class)) { return []; }
        $transport = $transport ?? new \Quint\Automation\HttpClient(microtime(true) + 8.0);
        try {
            $html = $transport->request($suggestion['portal'], ['Accept: text/html,application/xhtml+xml'], null, 1048576);
        } catch (\Throwable $error) {
            return [];
        }
        if (!preg_match('//u', $html)) { return []; }
        $host = strtolower((string)parse_url($suggestion['portal'], PHP_URL_HOST));
        $basePath = rtrim(dirname((string)parse_url($suggestion['portal'], PHP_URL_PATH)), '/.');
        $previous = libxml_use_internal_errors(true);
        $document = new \DOMDocument();
        try {
            if (!$document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) { return []; }
            $links = $document->getElementsByTagName('a');
            $results = [];
            $seen = [];
            foreach ($links as $link) {
                $href = trim((string)$link->getAttribute('href'));
                if ($href === '' || preg_match('#^(?:javascript:|data:|mailto:|tel:|//)#i', $href)) { continue; }
                if (preg_match('#^https://#i', $href)) { $url = $href; }
                elseif (strpos($href, '/') === 0) { $url = 'https://'.$host.$href; }
                else { $url = 'https://'.$host.($basePath===''?'':$basePath).'/'.ltrim($href,'/'); }
                $parts = parse_url($url);
                if (!is_array($parts) || strtolower((string)($parts['scheme'] ?? '')) !== 'https' || strtolower((string)($parts['host'] ?? '')) !== $host || isset($parts['user']) || isset($parts['pass']) || isset($parts['port']) && $parts['port'] !== 443) { continue; }
                unset($parts['fragment']);
                $url = (string)($parts['scheme']).'://'.$host.($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
                if ($url === $suggestion['portal'] || isset($seen[$url])) { continue; }
                $title = trim(preg_replace('/\s+/u', ' ', $link->textContent) ?? '');
                if ($title === '') { $title = basename((string)($parts['path'] ?? '')); }
                $haystack = strtolower($title.' '.(string)($parts['path'] ?? ''));
                if (!preg_match('/annual report|financial report|financial results|quarterly results|half.year report|interim report|earnings release|investor presentation|results presentation|financial statements|capital markets day|dividend announcement/i', $haystack)) { continue; }
                if (strlen($title) > 180 || filter_var($url, FILTER_VALIDATE_URL) === false) { continue; }
                $sourceDate = '';
                if (preg_match('/(?<![0-9])(20[0-9]{2})[-_](0[1-9]|1[0-2])[-_]([0-2][0-9]|3[01])(?![0-9])/', $title.' '.$url, $dateMatch)) {
                    $candidateDate = $dateMatch[1].'-'.$dateMatch[2].'-'.$dateMatch[3];
                    $parsedDate = \\DateTimeImmutable::createFromFormat('!Y-m-d', $candidateDate, new \\DateTimeZone('UTC'));
                    if ($parsedDate && $parsedDate->format('Y-m-d') === $candidateDate) { $sourceDate = $candidateDate; }
                }
                $seen[$url] = true;
                $results[] = ['title'=>$title,'url'=>$url,'publisher'=>$suggestion['publisher'],'date'=>$sourceDate];
                if (count($results) >= 12) { break; }
            }
            return $results;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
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
