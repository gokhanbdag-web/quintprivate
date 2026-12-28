<?php
declare(strict_types=1);
namespace Quint\Security;

final class FormCaptcha
{
    private const TTL = 1200;
    private const LIMIT = 24;

    public static function issue(string $kind, string $locale): array
    {
        $now = time();
        $active = array_filter($_SESSION['form_captchas'] ?? [], static function (array $item) use ($now): bool {
            return $item['expires'] > $now;
        });
        $id = bin2hex(random_bytes(16));
        $a = random_int(3, 12);
        $b = random_int(1, 9);
        $add = random_int(0, 1) === 1;
        $answer = $add ? $a + $b : abs($a - $b);
        $question = $add ? "$a + $b" : max($a, $b).' − '.min($a, $b);
        $active[$id] = ['kind'=>$kind, 'locale'=>$locale, 'expires'=>$now + self::TTL, 'answer'=>(string)$answer];
        $_SESSION['form_captchas'] = array_slice($active, -self::LIMIT, null, true);
        return [$id, $question];
    }

    public static function verify(string $kind, string $locale, string $id, string $answer): bool
    {
        $item = $_SESSION['form_captchas'][$id] ?? null;
        unset($_SESSION['form_captchas'][$id]);
        return $item !== null && $item['expires'] > time()
            && $item['kind'] === $kind && $item['locale'] === $locale
            && $item['answer'] === trim($answer);
    }
}
