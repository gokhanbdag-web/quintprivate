<?php
declare(strict_types=1);
namespace Quint\Content;

final class TradingViewWidgets
{
    public static function locale(string $locale): string
    {
        return [
            'en' => 'en',
            'fr' => 'fr',
            'de' => 'de_DE',
            'nl' => 'nl_NL',
        ][$locale] ?? 'en';
    }

    /**
     * Widget data levels published by TradingView for its European markets.
     * Euronext symbols remain valid TradingView website symbols, but Euronext
     * is not listed in the current public widget-market coverage table.
     */
    public static function marketDataLevel(string $symbol): string
    {
        if (!preg_match('/^([A-Z0-9]+):[A-Z0-9._-]+$/D', strtoupper(trim($symbol)), $match)) {
            return 'unknown';
        }

        return match ($match[1]) {
            'XETR', 'MIL', 'SIX' => 'end_of_day',
            'VIE', 'BME' => 'delayed',
            'EURONEXT' => 'not_listed',
            default => 'unknown',
        };
    }
}
