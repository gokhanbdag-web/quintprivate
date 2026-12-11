<?php
declare(strict_types=1);
namespace Quint\Admin;
use PDO;
use Quint\Core\Locale;

final class PageEditor
{
    private PDO $db;
    public function __construct(PDO $db){$this->db=$db;}
    public function all(int $offset=0): array {return $this->db->query('SELECT id,page_key AS record_key,published AS enabled FROM pages ORDER BY id LIMIT 50 OFFSET '.max(0,$offset))->fetchAll();}
    public function count(): int {return (int)$this->db->query('SELECT COUNT(*) FROM pages')->fetchColumn();}
    public function get(int $id): ?array
    {
        $q=$this->db->prepare('SELECT id,page_key AS record_key,published AS enabled FROM pages WHERE id=?');$q->execute([$id]);$row=$q->fetch();if(!$row){return null;}
        $q=$this->db->prepare('SELECT * FROM page_translations WHERE page_id=?');$q->execute([$id]);$row['translations']=[];foreach($q->fetchAll() as $t){$row['translations'][$t['locale']]=$t;}return $row;
    }
    public function save(int $id,array $input,bool $withinTransaction=false): int
    {
        $key=Validation::key($input['record_key']??'');$enabled=($input['enabled']??'')==='1'?1:0;$translations=[];
        foreach(Locale::ALL as $locale){
            $t=$input['t'][$locale]??[];
            $slug=Validation::string($t['slug']??'',180);$title=Validation::string($t['title']??'',255);
            if($key==='home'?$slug!=='':(!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)||in_array($slug,['admin','install','en','fr','de','nl','assets','media','news','markets'],true))){throw new \InvalidArgumentException('Invalid or reserved page slug.');}
            if($enabled&&$title===''){throw new \InvalidArgumentException('All four titles required to publish.');}
            $translations[$locale]=[$slug,$title,Validation::string($t['body']??'',60000),Validation::string($t['seo_title']??'',255),Validation::string($t['seo_description']??'',320)];
        }
        if($withinTransaction&&!$this->db->inTransaction()){throw new \LogicException('Missing outer transaction');}
        if(!$withinTransaction){$this->db->beginTransaction();}
        try{
            $this->db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            $old=null;
            if($id){$old=$this->get($id);if(!$old||$old['record_key']!==$key){throw new \InvalidArgumentException('Page not found or immutable key changed.');}$q=$this->db->prepare('UPDATE pages SET published=? WHERE id=?');$q->execute([$enabled,$id]);}
            else{$q=$this->db->prepare('INSERT INTO pages(page_key,published) VALUES (?,?)');$q->execute([$key,$enabled]);$id=(int)$this->db->lastInsertId();}
            // Delete only this page's translations first; a collision with another page must fail, never update that other page.
            $d=$this->db->prepare('DELETE FROM page_translations WHERE page_id=?');$d->execute([$id]);
            $q=$this->db->prepare('INSERT INTO page_translations(page_id,locale,slug,title,body,seo_title,seo_description) VALUES (?,?,?,?,?,?,?)');
            foreach($translations as $locale=>$values){$q->execute(array_merge([$id,$locale],$values));}
            $alias=$this->db->prepare('INSERT INTO page_redirects(locale,old_slug,page_id) VALUES (?,?,?) ON DUPLICATE KEY UPDATE page_id=VALUES(page_id)');
            $remove=$this->db->prepare('DELETE FROM page_redirects WHERE locale=? AND old_slug=?');
            foreach($translations as $locale=>$values){
                $remove->execute([$locale,$values[0]]);
                $prior=$old['translations'][$locale]['slug']??'';
                if($prior!==''&&$prior!==$values[0]){$alias->execute([$locale,$prior,$id]);}
            }
            Audit::log($this->db,'save','pages',(string)$id);if(!$withinTransaction){$this->db->commit();}return $id;
        }catch(\Throwable $e){if(!$withinTransaction&&$this->db->inTransaction()){$this->db->rollBack();}throw $e;}
    }
    public function delete(int $id): void
    {
        $this->db->beginTransaction();try{$q=$this->db->prepare("DELETE FROM pages WHERE id=? AND page_key<>'home'");$q->execute([$id]);if(!$q->rowCount()){throw new \InvalidArgumentException('Home cannot be deleted or page missing.');}Audit::log($this->db,'delete','pages',(string)$id);$this->db->commit();}catch(\Throwable $e){$this->db->rollBack();throw $e;}
    }
}
