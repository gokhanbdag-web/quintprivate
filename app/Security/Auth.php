<?php
declare(strict_types=1);
namespace Quint\Security;
use PDO;

final class Auth
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    public function consume(string $scope, string $identity, int $limit): bool
    {
        $key = hash('sha256', $scope . ':' . $identity);
        $window = intdiv(time(), 900);
        $q = $this->db->prepare('INSERT INTO login_attempts (bucket, window_id, attempts) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE attempts = attempts + 1');
        $q->execute([$key, $window]);
        $q = $this->db->prepare('SELECT attempts FROM login_attempts WHERE bucket = ? AND window_id = ?');
        $q->execute([$key, $window]);
        return (int) $q->fetchColumn() <= $limit;
    }

    public function login(string $email, string $password, string $ip): string
    {
        $email = strtolower(trim($email));
        if (!$this->consume('ip', $ip, 30) || !$this->consume('email', $email, 8)) {
            return 'limited';
        }
        $q = $this->db->prepare('SELECT id, password_hash, active, role_id, email FROM administrators WHERE email = ?');
        $q->execute([$email]);
        $user = $q->fetch();
        $hash = $user ? $user['password_hash'] : '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
        if (strlen($password) > 72 || strpos($password, "\0") !== false || !password_verify($password, $hash) || !$user || !(int) $user['active']) {
            return 'invalid';
        }
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $q = $this->db->prepare('UPDATE administrators SET password_hash = ? WHERE id = ? AND password_hash = ?');
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $q->execute([$newHash, $user['id'], $hash]);
            if (!$q->rowCount()) { return 'invalid'; }
            $user['password_hash'] = $newHash;
        }
        Session::login((int) $user['id'], self::fingerprint($user));
        return 'ok';
    }

    public static function fingerprint(array $user): string
    {
        return hash('sha256', $user['password_hash'] . ':' . $user['role_id'] . ':' . $user['email']);
    }

    public function can(string $permission): bool
    {
        if (!isset($_SESSION['uid'], $_SESSION['fingerprint'])) {
            return false;
        }
        $q = $this->db->prepare('SELECT a.password_hash,a.role_id,a.email FROM administrators a JOIN role_permissions p ON p.role_id = a.role_id WHERE a.id = ? AND a.active = 1 AND p.permission = ?');
        $q->execute([(int) $_SESSION['uid'], $permission]);
        $user = $q->fetch();
        return $user && hash_equals(self::fingerprint($user), (string) $_SESSION['fingerprint']);
    }
}
