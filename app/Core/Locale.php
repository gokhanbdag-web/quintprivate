<?php
declare(strict_types=1);
namespace Quint\Core;

final class Locale
{
    public const ALL = ['en', 'fr', 'de', 'nl'];
    public const HTML = ['en'=>'en', 'fr'=>'fr', 'de'=>'de', 'nl'=>'nl-BE'];

    public static function resolve(string $path): array
    {
        $path = trim($path, '/');
        $parts = $path === '' ? [] : explode('/', $path);
        $locale = 'en';
        if (isset($parts[0]) && in_array($parts[0], self::ALL, true)) {
            $locale = array_shift($parts);
        }
        if(count($parts)===2&&$parts[0]==='news'&&preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$parts[1])){return [$locale,'news/'.$parts[1]];}
        if (count($parts) > 1 || (isset($parts[0]) && !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $parts[0]))) {
            return [$locale, null];
        }
        return [$locale, $parts[0] ?? ''];
    }

    public static function url(string $locale, string $slug = ''): string
    {
        if (!in_array($locale, self::ALL, true) || ($slug !== '' && !preg_match('#^(?:news/)?[a-z0-9]+(?:-[a-z0-9]+)*$#D', $slug))) {
            throw new \InvalidArgumentException('Invalid locale or slug');
        }
        return '/' . ($locale === 'en' ? '' : $locale . '/') . $slug;
    }
}
