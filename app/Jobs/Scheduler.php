<?php
declare(strict_types=1);
namespace Quint\Jobs;
use PDO;

final class Scheduler
{
    private PDO $db;
    private array $handlers;
    public function __construct(PDO $db,array $handlers){$this->db=$db;$this->handlers=$handlers;}

    public function run():int
    {
        $jobs=$this->db->query('SELECT job_key FROM scheduled_jobs WHERE enabled=1 AND next_run<=UTC_TIMESTAMP()')->fetchAll();
        $failures=0;
        foreach($jobs as $row){
            if($this->runOne($row['job_key'])==='failed'){$failures++;}
        }
        return $failures;
    }
    // All execution paths acquire the same nonblocking per-database, per-job lock.
    public function runOne(string $key,bool $manual=false):string
    {
        if(!isset($this->handlers[$key])){return 'failed';}
        $name='quint-job-'.substr(hash('sha256',$this->db->query('SELECT DATABASE()')->fetchColumn().':'.$key),0,40);
        $q=$this->db->prepare('SELECT GET_LOCK(?,0)');$q->execute([$name]);
        if((int)$q->fetchColumn()!==1){return 'busy';}
        try{
            $q=$this->db->prepare('SELECT interval_seconds,enabled,next_run<=UTC_TIMESTAMP() AS due FROM scheduled_jobs WHERE job_key=?');$q->execute([$key]);$job=$q->fetch();
            if(!$job||!$job['enabled']){return 'disabled';}
            if(!$manual&&!$job['due']){return 'not_due';}
            if($manual&&$key!=='rss.import'){
                $q=$this->db->prepare('SELECT status,TIMESTAMPDIFF(SECOND,COALESCE(finished_at,started_at),UTC_TIMESTAMP()) AS age FROM job_runs WHERE job_key=? ORDER BY id DESC LIMIT 1');$q->execute([$key]);$last=$q->fetch();
                if($last&&(int)$last['age']<($last['status']==='success'?60:300)){return 'cooldown';}
            }
            $this->db->beginTransaction();
            try{
                $q=$this->db->prepare("UPDATE job_runs SET status='interrupted',finished_at=UTC_TIMESTAMP() WHERE job_key=? AND status='running'");$q->execute([$key]);
                $q=$this->db->prepare("INSERT INTO job_runs(job_key,started_at,status) VALUES (?,UTC_TIMESTAMP(),'running')");$q->execute([$key]);$id=(int)$this->db->lastInsertId();
                // Durable retry gate even if a worker is terminated during an external request.
                $q=$this->db->prepare("UPDATE scheduled_jobs SET next_run=UTC_TIMESTAMP()+INTERVAL 300 SECOND,last_status='running' WHERE job_key=?");$q->execute([$key]);
                $this->db->commit();
            }catch(\Throwable $e){$this->db->rollBack();throw $e;}
            $status='success';
            try{
                $result=($this->handlers[$key])();
                if(in_array($key,['rss.import','equities.refresh','gleif.issuers'],true)&&in_array($result,['continuing','time_limit','partial','quota'],true)){$status=$result;}
            }catch(\Throwable $e){$status='failed';}
            $delay=match($status){
                'success','quota'=>max(60,(int)$job['interval_seconds']),
                'continuing'=>60,
                default=>300,
            };
            $this->db->beginTransaction();
            try{
                $q=$this->db->prepare('UPDATE job_runs SET finished_at=UTC_TIMESTAMP(),status=? WHERE id=?');$q->execute([$status,$id]);
                $q=$this->db->prepare('UPDATE scheduled_jobs SET next_run=?,last_status=? WHERE job_key=?');$q->execute([gmdate('Y-m-d H:i:s',time()+$delay),$status,$key]);
                $this->db->commit();
            }catch(\Throwable $e){$this->db->rollBack();throw $e;}
            return $status;
        }finally{
            $q=$this->db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$name]);
        }
    }
}
