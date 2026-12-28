<?php
declare(strict_types=1);
namespace Quint\Content;

final class StockAnalysisData
{
    public static function relatedNews(array $articles, string $symbol, string $issuer, int $limit = 8): array
    {
        $ticker = strtoupper((string)substr(strrchr($symbol, ':' ) ?: '', 1));
        if ($ticker === '' || trim($issuer) === '') { return []; }
        $matches = [];
        foreach ($articles as $article) {
            $title = (string)($article['text']['title'] ?? '');
            $body = (string)($article['text']['body'] ?? '');
            $source = (string)($article['data']['source'] ?? '');
            $haystack = $title . ' ' . $body . ' ' . $source;
            $tickerMatch = preg_match('/(?<![A-Z0-9])' . preg_quote($ticker, '/') . '(?![A-Z0-9])/i', $haystack) === 1;
            $issuerMatch = mb_stripos($haystack, trim($issuer), 0, 'UTF-8') !== false;
            if (!$tickerMatch && !$issuerMatch) { continue; }
            $matches[] = $article;
        }
        usort($matches, static fn(array $a, array $b): int =>
            strcmp((string)($b['data']['published_at'] ?? ''), (string)($a['data']['published_at'] ?? ''))
        );
        return array_slice($matches, 0, max(1, min(20, $limit)));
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
