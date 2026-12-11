<?php
declare(strict_types=1);
namespace Quint\Admin;
use PDO;

final class Audit
{
    public static function log(PDO $db, string $action, string $resource, string $id): void
    {
        $q = $db->prepare('INSERT INTO audit_log(actor_id,action,resource,resource_id) VALUES (?,?,?,?)');
        $q->execute([$_SESSION['uid'] ?? null,$action,$resource,$id]);
    }
}
