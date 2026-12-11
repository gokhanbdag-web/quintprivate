<?php
declare(strict_types=1);
namespace Quint\Admin;
use PDO;

final class Roles
{
    public const GRANTS=['content.manage','settings.manage','inquiries.manage','audit.view'];
    private PDO $db;
    public function __construct(PDO $db){$this->db=$db;}
    public function all(int $offset=0): array {return $this->db->query("SELECT id,name AS record_key,1 AS enabled FROM roles ORDER BY id LIMIT 50 OFFSET ".max(0,$offset))->fetchAll();}
    public function count(): int{return (int)$this->db->query('SELECT COUNT(*) FROM roles')->fetchColumn();}
    public function get(int $id): ?array
    {
        $q=$this->db->prepare('SELECT id,name FROM roles WHERE id=?');$q->execute([$id]);$row=$q->fetch();if(!$row){return null;}
        $q=$this->db->prepare('SELECT permission FROM role_permissions WHERE role_id=?');$q->execute([$id]);$row['permissions']=$q->fetchAll(PDO::FETCH_COLUMN);return $row;
    }
    public function save(int $id,array $input): int
    {
        $name=Validation::key($input['name']??'');if(strlen($name)>64||$name==='administrator'){throw new \InvalidArgumentException('Protected or invalid role name.');}
        $grants=$input['grants']??[];
        if(!is_array($grants)){throw new \InvalidArgumentException('Invalid role permission.');}
        foreach($grants as $grant){if(!is_string($grant)||!in_array($grant,self::GRANTS,true)){throw new \InvalidArgumentException('Invalid role permission.');}}
        $this->db->beginTransaction();try{
            $this->db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            if($id){$old=$this->get($id);if(!$old||$old['name']==='administrator'||$old['name']!==$name){throw new \InvalidArgumentException('Protected role or changed name.');}}
            else{$q=$this->db->prepare('INSERT INTO roles(name) VALUES (?)');$q->execute([$name]);$id=(int)$this->db->lastInsertId();}
            $q=$this->db->prepare('DELETE FROM role_permissions WHERE role_id=?');$q->execute([$id]);
            $q=$this->db->prepare('INSERT INTO role_permissions(role_id,permission) VALUES (?,?)');foreach(array_unique(array_merge(['admin.access'],$grants)) as $grant){$q->execute([$id,$grant]);}
            Audit::log($this->db,'save','roles',(string)$id);$this->db->commit();return $id;
        }catch(\Throwable $e){$this->db->rollBack();throw $e;}
    }
    public function delete(int $id): void
    {
        $this->db->beginTransaction();try{
            $this->db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            $q=$this->db->prepare("DELETE FROM roles WHERE id=? AND name NOT IN ('administrator','editor')");$q->execute([$id]);if(!$q->rowCount()){throw new \InvalidArgumentException('Protected role or role not found.');}
            Audit::log($this->db,'delete','roles',(string)$id);$this->db->commit();
        }catch(\Throwable $e){$this->db->rollBack();throw $e;}
    }
}
