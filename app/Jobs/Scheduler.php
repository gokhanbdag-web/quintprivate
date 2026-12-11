<?php
declare(strict_types=1);
namespace Quint\Jobs;
use PDO;

final class Scheduler
{
    private PDO $db;
    private array $handlers;
    public function __construct(PDO $db, array $handlers) { $this->db = $db; $this->handlers = $handlers; }

    public function run(): int
    {
        $jobs = $this->db->query('SELECT job_key FROM scheduled_jobs WHERE enabled=1 AND next_run<=UTC_TIMESTAMP()')->fetchAll();
        $failures = 0;
        foreach ($jobs as $row) {
            $key = $row['job_key'];
            if (!isset($this->handlers[$key])) { $failures++; continue; }
            $name = 'quint-job-' . substr(hash('sha256', $this->db->query('SELECT DATABASE()')->fetchColumn() . ':' . $key), 0, 40);
            $q = $this->db->prepare('SELECT GET_LOCK(?,0)');
            $q->execute([$name]);
            if ((int) $q->fetchColumn() !== 1) { continue; }
            try {
                $q = $this->db->prepare('SELECT interval_seconds FROM scheduled_jobs WHERE job_key=? AND enabled=1 AND next_run<=UTC_TIMESTAMP()');
                $q->execute([$key]);
                $interval = $q->fetchColumn();
                if ($interval === false) { continue; }
                $q = $this->db->prepare("UPDATE job_runs SET status='interrupted',finished_at=UTC_TIMESTAMP() WHERE job_key=? AND status='running'");
                $q->execute([$key]);
                $q = $this->db->prepare("INSERT INTO job_runs(job_key,started_at,status) VALUES (?,UTC_TIMESTAMP(),'running')");
                $q->execute([$key]);
                $id = (int) $this->db->lastInsertId();
                $status = 'success';
                try { ($this->handlers[$key])(); } catch (\Throwable $e) { $status = 'failed'; $failures++; }
                $delay = $status === 'success' ? max(60, (int)$interval) : 300;
                $this->db->beginTransaction();
                try {
                    $q = $this->db->prepare('UPDATE job_runs SET finished_at=UTC_TIMESTAMP(),status=? WHERE id=?');
                    $q->execute([$status,$id]);
                    $q = $this->db->prepare('UPDATE scheduled_jobs SET next_run=?,last_status=? WHERE job_key=?');
                    $q->execute([gmdate('Y-m-d H:i:s', time()+$delay),$status,$key]);
                    $this->db->commit();
                } catch (\Throwable $e) { $this->db->rollBack(); throw $e; }
            } finally {
                $q = $this->db->prepare('SELECT RELEASE_LOCK(?)');
                $q->execute([$name]);
            }
        }
        return $failures;
    }
}
