<?php
declare(strict_types=1);
namespace Quint\Admin;
use PDO;

final class Accounts
{
    private PDO $db;
    public function __construct(PDO $db){$this->db=$db;}
    public function roles(): array {return $this->db->query('SELECT id,name FROM roles ORDER BY name')->fetchAll();}
    public function permissions(): array {return $this->db->query('SELECT r.name,p.permission FROM roles r JOIN role_permissions p ON r.id=p.role_id ORDER BY r.name,p.permission')->fetchAll();}
    public function all(int $offset=0): array {return $this->db->query('SELECT a.id,a.email,a.active,r.name AS role FROM administrators a JOIN roles r ON r.id=a.role_id ORDER BY a.id LIMIT 50 OFFSET '.max(0,$offset))->fetchAll();}
    public function count(): int {return (int)$this->db->query('SELECT COUNT(*) FROM administrators')->fetchColumn();}
    public function get(int $id): ?array
    {
        $q=$this->db->prepare('SELECT id,email,role_id,active FROM administrators WHERE id=?');$q->execute([$id]);return $q->fetch()?:null;
    }
    public function save(int $id,array $input): int
    {
        $email=strtolower(Validation::email($input['email']??''));$role=Validation::integer($input['role_id']??'',1,2147483647);$active=($input['active']??'')==='1'?1:0;
        $password=$input['password']??'';
        if($email===''||!is_string($password)||strpos($password,"\0")!==false||(($password!==''||!$id)&&(strlen($password)<12||strlen($password)>72))){throw new \InvalidArgumentException('Valid email and password of 12–72 bytes required.');}
        $this->db->beginTransaction();
        try{
            $this->db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            $q=$this->db->prepare('SELECT name FROM roles WHERE id=?');$q->execute([$role]);$roleName=$q->fetchColumn();
            if(!$roleName){throw new \InvalidArgumentException('Unknown role.');}
            if($id){
                $old=$this->get($id);if(!$old){throw new \InvalidArgumentException('Account not found.');}
                if($id===(int)($_SESSION['uid']??0)&&(!$active||$role!==(int)$old['role_id'])){throw new \InvalidArgumentException('You cannot disable or change your own role.');}
                $q=$this->db->prepare('UPDATE administrators SET email=?,role_id=?,active=? WHERE id=?');$q->execute([$email,$role,$active,$id]);
                if($password!==''){$q=$this->db->prepare('UPDATE administrators SET password_hash=? WHERE id=?');$q->execute([password_hash($password,PASSWORD_DEFAULT),$id]);}
            }else{
                $q=$this->db->prepare('INSERT INTO administrators(email,role_id,active,password_hash) VALUES (?,?,?,?)');$q->execute([$email,$role,$active,password_hash($password,PASSWORD_DEFAULT)]);$id=(int)$this->db->lastInsertId();
            }
            $this->assertAdministrator();Audit::log($this->db,'save','users',(string)$id);$this->db->commit();return $id;
        }catch(\Throwable $e){$this->db->rollBack();throw $e;}
    }
    public function delete(int $id): void
    {
        if($id===(int)($_SESSION['uid']??0)){throw new \InvalidArgumentException('Cannot delete your own account.');}
        $this->db->beginTransaction();try{
            $this->db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            $q=$this->db->prepare('DELETE FROM administrators WHERE id=?');$q->execute([$id]);if(!$q->rowCount()){throw new \InvalidArgumentException('Account not found.');}
            $this->assertAdministrator();Audit::log($this->db,'delete','users',(string)$id);$this->db->commit();
        }catch(\Throwable $e){$this->db->rollBack();throw $e;}
    }
    private function assertAdministrator(): void
    {
        if(!(int)$this->db->query("SELECT COUNT(*) FROM administrators a JOIN roles r ON a.role_id=r.id WHERE a.active=1 AND r.name='administrator'")->fetchColumn()){throw new \InvalidArgumentException('At least one active administrator is required.');}
    }
}
