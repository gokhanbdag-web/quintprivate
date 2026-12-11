<?php
declare(strict_types=1);
namespace Quint\Http;
use Quint\Core\Http;
use Quint\Core\Locale;
use Quint\Security\Session;

final class View
{
    public static function render(string $template, array $data = [], string $locale = 'en'): void
    {
        $e = [Http::class, 'escape'];
        $title = (string) ($data['title'] ?? '');
        $language = Locale::HTML[$locale];
        $csrf = Session::token();
        header('Content-Type: text/html; charset=utf-8');
        require dirname(__DIR__, 2) . '/app/Views/layout.php';
    }
}
