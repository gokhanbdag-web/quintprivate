<?php
declare(strict_types=1);
namespace Quint\Security;
use Quint\Core\Http;

final class Session
{
    public static function start(): void
    {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('quint_session');
        session_set_cookie_params(['lifetime'=>0, 'path'=>'/', 'secure'=>Http::secure(), 'httponly'=>true, 'samesite'=>'Lax']);
        session_start();
        if (isset($_SESSION['uid']) && (time() - (int) ($_SESSION['last_activity'] ?? 0) > 1800 || time() - (int) ($_SESSION['login_at'] ?? 0) > 28800)) {
            self::clear();
        }
        if (isset($_SESSION['uid'])) {
            $_SESSION['last_activity'] = time();
        }
    }

    public static function token(): string
    {
        if (!isset($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function valid(string $token): bool
    {
        return $token !== '' && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }

    public static function login(int $id, string $fingerprint): void
    {
        session_regenerate_id(true);
        $_SESSION = ['uid'=>$id,'fingerprint'=>$fingerprint,'login_at'=>time(),'last_activity'=>time()];
    }

    public static function clear(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}
