<?php
declare(strict_types=1);
namespace Quint\Content;
use PDO;

final class Strings
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    public function get(string $locale, string $key): ?string
    {
        $q = $this->db->prepare('SELECT value FROM localized_strings WHERE locale=? AND string_key=?');
        $q->execute([$locale,$key]);
        $value = $q->fetchColumn();
        return $value === false ? null : (string) $value;
    }
}
