<?php
declare(strict_types=1);
namespace Quint\Admin;
use PDO;

final class Inquiries
{
    private PDO $db;
    public function __construct(PDO $db){$this->db=$db;}
    public function all(string $kind,int $offset=0): array
    {
        $q=$this->db->prepare('SELECT id,name,status,locale,created_at FROM inquiries WHERE kind=? ORDER BY created_at DESC,id DESC LIMIT 50 OFFSET '.max(0,$offset));$q->execute([$kind]);return $q->fetchAll();
    }
    public function count(string $kind): int
    {
        $q=$this->db->prepare('SELECT COUNT(*) FROM inquiries WHERE kind=?');$q->execute([$kind]);return (int)$q->fetchColumn();
    }
    public function get(string $kind,int $id): ?array
    {
        $q=$this->db->prepare('SELECT * FROM inquiries WHERE kind=? AND id=?');$q->execute([$kind,$id]);return $q->fetch()?:null;
    }
    public function change(string $kind,int $id,string $action,string $status): void
    {
        if(!in_array($action,['save','delete'],true)||($action==='save'&&!in_array($status,['new','in_progress','resolved'],true))){throw new \InvalidArgumentException('Invalid inquiry action.');}
        $this->db->beginTransaction();try{
            $q=$this->db->prepare('SELECT id FROM inquiries WHERE kind=? AND id=? FOR UPDATE');$q->execute([$kind,$id]);if(!$q->fetchColumn()){throw new \InvalidArgumentException('Inquiry not found.');}
            if($action==='delete'){$q=$this->db->prepare('DELETE FROM inquiries WHERE kind=? AND id=?');$q->execute([$kind,$id]);}
            else{$q=$this->db->prepare('UPDATE inquiries SET status=? WHERE kind=? AND id=?');$q->execute([$status,$kind,$id]);}
            Audit::log($this->db,$action,$kind,(string)$id);$this->db->commit();
        }catch(\Throwable $e){$this->db->rollBack();throw $e;}
    }
}
