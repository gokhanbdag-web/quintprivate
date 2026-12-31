<?php
declare(strict_types=1);
namespace Quint\Content;

final class StockAnalysisData
{
    public static function relatedNews(array $articles, string $symbol, string $issuer, int $limit = 8): array
    {
        // Issuer news is opt-in by an explicit, exchange-qualified catalogue identity.
        // Ticker/name substring matching is unsafe: common words and short tickers
        // otherwise leak the same market-wide article onto unrelated issuer pages.
        $symbol = strtoupper(trim($symbol));
        if ($symbol === '' || !isset(EuropeanMarkets::researchCatalog()[$symbol])) { return []; }
        $ordered = $articles;
        usort($ordered, static fn(array $a, array $b): int =>
            strcmp((string)($b['data']['published_at'] ?? ''), (string)($a['data']['published_at'] ?? ''))
        );
        $matches = [];
        $seen = [];
        foreach ($ordered as $article) {
            $articleSymbol = strtoupper(trim((string)($article['data']['issuer_symbol'] ?? '')));
            if ($articleSymbol !== $symbol) { continue; }
            $url = trim((string)($article['data']['source_url'] ?? ''));
            $identity = $url !== '' ? strtolower($url) : (string)($article['id'] ?? '');
            if ($identity !== '' && isset($seen[$identity])) { continue; }
            if ($identity !== '') { $seen[$identity] = true; }
            $matches[] = $article;
        }
        return array_slice($matches, 0, max(1, min(20, $limit)));
    }

    public static function derivedRatios(array $facts): array
    {
        $revenue = $facts['revenue'] ?? null;
        $income = $facts['net_income'] ?? null;
        $assets = $facts['total_assets'] ?? null;
        $cashFlow = $facts['free_cash_flow'] ?? null;
        $valid = static function ($fact): bool {
            return is_array($fact) && isset($fact['value'], $fact['unit'], $fact['period_end'])
                && is_numeric($fact['value']) && is_finite((float)$fact['value']);
        };
        $out = [];
        if ($valid($revenue) && $valid($income) && (float)$revenue['value'] > 0
            && $revenue['unit'] === $income['unit'] && $revenue['period_end'] === $income['period_end']
            && ($revenue['period_start'] ?? null) === ($income['period_start'] ?? null)) {
            $out['net_margin'] = ((float)$income['value'] / (float)$revenue['value']) * 100;
        }
        if ($valid($assets) && $valid($income) && (float)$assets['value'] > 0
            && $assets['unit'] === $income['unit'] && $assets['period_end'] === $income['period_end']) {
            $out['return_on_assets'] = ((float)$income['value'] / (float)$assets['value']) * 100;
        }
        if ($valid($cashFlow) && $valid($revenue) && (float)$revenue['value'] > 0
            && $cashFlow['unit'] === $revenue['unit'] && $cashFlow['period_end'] === $revenue['period_end']
            && ($cashFlow['period_start'] ?? null) === ($revenue['period_start'] ?? null)) {
            $out['free_cash_flow_margin'] = ((float)$cashFlow['value'] / (float)$revenue['value']) * 100;
        }
        return $out;
    }

    public static function performance(array $quote): array
    {
        $series = json_decode((string)($quote['series_json'] ?? ''), true);
        if (!is_array($series) || count($series) < 2) { return []; }
        $points = [];
        foreach ($series as $point) {
            if (!is_array($point) || !isset($point['time'], $point['value']) ||
                !is_numeric($point['time']) || !is_numeric($point['value']) ||
                (float)$point['value'] <= 0) { return []; }
            $points[] = ['time'=>(int)$point['time'], 'value'=>(float)$point['value']];
        }
        usort($points, static fn(array $a,array $b):int=>$a['time']<=>$b['time']);
        $last = $points[count($points)-1];
        $out = [];
        foreach ([['1D',86400],['1W',604800],['1M',2592000]] as [$label,$seconds]) {
            $base = null;
            foreach ($points as $point) {
                if ($point['time'] <= $last['time'] - $seconds) { $base = $point; }
                else { break; }
            }
            if ($base !== null && $base['value'] > 0) {
                $out[$label] = (($last['value'] / $base['value']) - 1) * 100;
            }
        }
        return $out;
    }

    public static function chartPoints(array $quote): array
    {
        $series = json_decode((string)($quote['series_json'] ?? ''), true);
        if (!is_array($series) || count($series) < 2 || count($series) > 1000) { return []; }
        $values = [];
        foreach ($series as $point) {
            if (!is_array($point) || !isset($point['time'], $point['value']) ||
                !is_int($point['time']) || !is_numeric($point['value']) ||
                !is_finite((float)$point['value']) || (float)$point['value'] <= 0) { return []; }
            $values[] = (float)$point['value'];
        }
        $min = min($values); $max = max($values); $range = $max - $min;
        $last = count($values) - 1; $coords = [];
        foreach ($values as $i => $value) {
            $x = 8 + ($i / max(1, $last)) * 304;
            $y = $range > 0 ? 104 - (($value - $min) / $range) * 88 : 60;
            $coords[] = round($x, 2) . ',' . round($y, 2);
        }
        return $coords;
    }
}
