<?php
declare(strict_types=1);
namespace Quint\Core;

final class Storage
{
    public static function directory(): string
    {
        $dir = getenv('QUINT_STORAGE_DIR') ?: dirname(__DIR__, 2) . '/storage';
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new \RuntimeException('Storage unavailable');
        }
        return $dir;
    }

    public static function path(string $name): string
    {
        if (!preg_match('/^[a-zA-Z0-9._-]+$/D', $name)) {
            throw new \InvalidArgumentException('Invalid storage path');
        }
        return self::directory() . '/' . $name;
    }

    public static function writeExclusive(string $name, string $content): void
    {
        $target = self::path($name);
        $tmp = tempnam(self::directory(), 'private-');
        if ($tmp === false) {
            throw new \RuntimeException('Storage write failed');
        }
        try {
            chmod($tmp, 0600);
            if (file_put_contents($tmp, $content, LOCK_EX) !== strlen($content) || !link($tmp, $target)) {
                throw new \RuntimeException('Storage write failed');
            }
        } finally {
            unlink($tmp);
        }
    }

    public static function installed(): bool
    {
        $dir=getenv('QUINT_STORAGE_DIR') ?: dirname(__DIR__,2).'/storage';
        return is_file($dir.'/config.json');
    }

    public static function config(): array
    {
        return json_decode((string) file_get_contents(self::path('config.json')), true, 512, JSON_THROW_ON_ERROR);
    }
}
