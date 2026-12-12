<?php
declare(strict_types=1);
namespace Quint\Core;

final class Http
{
    public static function headers(bool $equityFrames=false): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header("Content-Security-Policy: default-src 'self'; style-src 'self' https://cdn.jsdelivr.net; script-src 'self'; img-src 'self' data:; font-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'; frame-src 'self'".($equityFrames?' https://www.tradingview-widget.com':''));
        header('Cache-Control: no-store');
        if (self::secure()) {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }

    public static function secure(): bool
    {
        return !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    }

    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function post(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    public static function redirect(string $path): void
    {
        header('Location: ' . $path, true, 303);
    }

    public static function fail(int $status): void
    {
        http_response_code($status);
        header('Content-Type: text/plain; charset=utf-8');
        echo ['400'=>'Bad Request','403'=>'Forbidden','404'=>'Not Found','405'=>'Method Not Allowed','429'=>'Too Many Requests','500'=>'Internal Server Error','503'=>'Service Unavailable'][(string)$status] ?? 'Request failed';
    }
}
