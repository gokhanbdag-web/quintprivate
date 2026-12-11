<?php
declare(strict_types=1);
namespace Quint\Core;
use PDO;

final class Database
{
    public static function connect(array $config): PDO
    {
        $host = $config['host'] ?? '';
        $name = $config['name'] ?? '';
        $port = filter_var($config['port'] ?? 3306, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
        if (!is_string($host) || !preg_match('/^[a-zA-Z0-9.:-]+$/D', $host)
            || !is_string($name) || !preg_match('/^[a-zA-Z0-9_]+$/D', $name) || $port === false) {
            throw new \InvalidArgumentException('Invalid database settings');
        }
        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
            (string) ($config['user'] ?? ''), (string) ($config['password'] ?? ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
            ]);
        $pdo->exec("SET time_zone = '+00:00'");
        return $pdo;
    }
}
