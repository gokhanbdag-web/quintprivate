<?php
declare(strict_types=1);
namespace Quint\Install;
use Quint\Core\Database;
use Quint\Core\Storage;
use Quint\Core\Locale;
use PDO;

final class Installer
{
    public static function tokenValid(string $token): bool
    {
        $file = Storage::path('install.token');
        return is_file($file) && strlen($token) === 64 && hash_equals(trim((string) file_get_contents($file)), hash('sha256', $token));
    }

    public function install(array $db, string $email, string $password, string $token): void
    {
        $lock = fopen(Storage::path('install.lock'), 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            throw new \RuntimeException('Installation locked');
        }
        try {
            if (Storage::installed() || !self::tokenValid($token)) {
                throw new \RuntimeException('Installation not authorized');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254 || strlen($password) < 12 || strlen($password) > 72 || strpos($password, "\0") !== false) {
                throw new \InvalidArgumentException('Invalid administrator credentials');
            }
            $pdo = Database::connect($db);
            $lockName = 'quint-install-' . substr(hash('sha256', (string) $db['name']), 0, 32);
            $stmt = $pdo->prepare('SELECT GET_LOCK(?, 0)');
            $stmt->execute([$lockName]);
            if ((int) $stmt->fetchColumn() !== 1) {
                throw new \RuntimeException('Database installation locked');
            }
            try {
                foreach (explode(';', (string) file_get_contents(dirname(__DIR__, 2) . '/database/schema.sql')) as $sql) {
                    if (trim($sql) !== '') { $pdo->exec($sql); }
                }
                $pdo->beginTransaction();
                try {
                    if ((int) $pdo->query('SELECT COUNT(*) FROM administrators')->fetchColumn() !== 0) {
                        throw new \RuntimeException('Database is already initialized');
                    }
                    $pdo->exec("INSERT IGNORE INTO roles (name) VALUES ('administrator'), ('editor')");
                    $id = (int) $pdo->query("SELECT id FROM roles WHERE name='administrator'")->fetchColumn();
                    $q = $pdo->prepare('INSERT IGNORE INTO role_permissions (role_id, permission) VALUES (?, ?)');
                    foreach (['admin.access', 'content.manage', 'users.manage', 'settings.manage', 'inquiries.manage', 'audit.view'] as $permission) {
                        $q->execute([$id, $permission]);
                    }
                    $editor = (int) $pdo->query("SELECT id FROM roles WHERE name='editor'")->fetchColumn();
                    foreach (['admin.access', 'content.manage'] as $permission) { $q->execute([$editor, $permission]); }
                    $q = $pdo->prepare('INSERT INTO administrators (role_id, email, password_hash) VALUES (?, ?, ?)');
                    $q->execute([$id, strtolower(trim($email)), password_hash($password, PASSWORD_DEFAULT)]);
                    $pdo->exec("INSERT IGNORE INTO pages (page_key,published) VALUES ('home',0)");
                    $home = (int) $pdo->query("SELECT id FROM pages WHERE page_key='home'")->fetchColumn();
                    $q = $pdo->prepare('INSERT IGNORE INTO page_translations (page_id,locale,slug,title,body) VALUES (?, ?, ?, ?, ?)');
                    foreach (Locale::ALL as $locale) { $q->execute([$home, $locale, '', '', '']); }
                    $pdo->exec("INSERT IGNORE INTO scheduled_jobs (job_key,interval_seconds,next_run) VALUES ('maintenance.cleanup',86400,UTC_TIMESTAMP())");
                    $pdo->commit();
                } catch (\Throwable $e) {
                    if ($pdo->inTransaction()) { $pdo->rollBack(); }
                    throw $e;
                }
                Storage::writeExclusive('config.json', json_encode($db, JSON_THROW_ON_ERROR));
                unlink(Storage::path('install.token'));
            } finally {
                $stmt = $pdo->prepare('SELECT RELEASE_LOCK(?)');
                $stmt->execute([$lockName]);
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
