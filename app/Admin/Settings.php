<?php
declare(strict_types=1);
namespace Quint\Admin;
use PDO;

final class Settings
{
    private PDO $db;
    public function __construct(PDO $db){$this->db=$db;}
    public function get(string $section,bool $reveal=false): array
    {
        $fields=Registry::settings()[$section][2]??null;
        if(!$fields){throw new \InvalidArgumentException('Unknown settings group.');}
        $q=$this->db->prepare('SELECT setting_key,setting_value FROM settings WHERE setting_key LIKE ?');
        $q->execute([$section.'.%']);$stored=$q->fetchAll(PDO::FETCH_KEY_PAIR);$out=[];
        foreach($fields as $name=>$field){
            $key=$section.'.'.$name;
            if($field[1]==='secret'){
                $raw=$stored[$key]??'';
                $out[$name]=$reveal&&$raw!==''?SecretBox::open($raw,$key):($reveal?'':($raw!==''?'configured':''));
            }else{$out[$name]=isset($stored[$key])?json_decode($stored[$key],true,512,JSON_THROW_ON_ERROR):Registry::defaultValue($field);}
        }
        return $out;
    }
    public function save(string $section,array $input,array $clear=[],bool $withinTransaction=false): void
    {
        $def=Registry::settings()[$section]??null;if(!$def){throw new \InvalidArgumentException('Unknown settings group.');}
        $previous=$this->get($section);$values=[];$encrypted=[];
        foreach($def[2] as $name=>$field){
            if($field[1]==='secret'){
                $value=Validation::field($field,$input[$name]??'');
                if(($clear[$name]??'')==='1'){$encrypted[$name]='';$values[$name]='';}
                elseif($value!==''){$encrypted[$name]=SecretBox::seal($value,$section.'.'.$name);$values[$name]='configured';}
                else{$values[$name]=$previous[$name];}
            }else{$values[$name]=Validation::field($field,$input[$name]??$previous[$name]);}
        }
        if($section==='identity'){
            foreach(['logo','favicon'] as $slot){
                if($values[$slot]!==''&&!preg_match('#^/(?:assets/[a-zA-Z0-9_/-]+[.](?:png|svg)|media/'. $slot .'/(?:png|jpg|webp))$#D',$values[$slot])){throw new \InvalidArgumentException('Use a local image or upload a brand asset.');}
            }
        }
        if($section==='seo'){
            $canonical=rtrim($values['canonical'],'/');$p=parse_url($canonical);
            if($canonical!==''&&(!is_array($p)||($p['scheme']??'')!=='https'||!isset($p['host'])||!empty($p['path'])||isset($p['query'])||isset($p['fragment'])||isset($p['user'])||isset($p['pass']))){throw new \InvalidArgumentException('Canonical must be an HTTPS site origin.');}
            if($values['indexable']&&$canonical===''){throw new \InvalidArgumentException('Set a canonical site origin before enabling indexing.');}
        }
        if($section==='forms'&&($values['callback_enabled']||$values['contact_enabled'])&&!$values['privacy_confirmed']){throw new \InvalidArgumentException('Confirm identity and privacy notice before enabling public forms.');}
        if($section==='translation'&&$values['enabled']&&$values['provider']==='azure'&&($values['api_key']===''||!preg_match('/^[a-z0-9-]{1,64}$/D',$values['region']))){throw new \InvalidArgumentException('Enabled Azure F0 needs a region and API key.');}
        if($section==='market-settings'&&$values['provider']!=='ecb'){throw new \InvalidArgumentException('Only the free ECB source is currently supported.');}
        if($section==='equity-data-settings'&&$values['enabled']){
            if($values['provider']!=='twelve_data'||$values['api_key']!=='configured'||!$values['external_display_authorized']){
                throw new \InvalidArgumentException('Enable equity data only after saving a Twelve Data API key and confirming public display and exchange redistribution rights.');
            }
        }
        if($section==='smtp'&&$values['enabled']&&(!preg_match('/^[a-zA-Z0-9.-]{1,253}$/D',$values['host'])||$values['from_email']===''||!in_array((int)$values['port'],[25,465,587,2525],true)||($values['username']!==''&&$values['password']===''))){throw new \InvalidArgumentException('Valid SMTP host, sender and credentials required.');}
        if($withinTransaction&&!$this->db->inTransaction()){throw new \LogicException('Missing outer transaction');}
        if(!$withinTransaction){$this->db->beginTransaction();}
        try{
            $q=$this->db->prepare('INSERT INTO settings(setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
            foreach($def[2] as $name=>$field){
                if($field[1]==='secret'){if(array_key_exists($name,$encrypted)){$q->execute([$section.'.'.$name,$encrypted[$name]]);}continue;}
                $q->execute([$section.'.'.$name,json_encode($values[$name],JSON_THROW_ON_ERROR)]);
            }
            Audit::log($this->db,'save','settings',$section);if(!$withinTransaction){$this->db->commit();}
        }catch(\Throwable $e){if(!$withinTransaction&&$this->db->inTransaction()){$this->db->rollBack();}throw $e;}
    }
    public function setAsset(string $slot,string $path): void
    {
        if(!in_array($slot,['logo','favicon'],true)){throw new \InvalidArgumentException('Invalid asset.');}
        $this->db->beginTransaction();try{
            $q=$this->db->prepare('INSERT INTO settings(setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
            $q->execute(['identity.'.$slot,json_encode($path,JSON_THROW_ON_ERROR)]);
            Audit::log($this->db,'upload','identity',$slot);$this->db->commit();
        }catch(\Throwable $e){$this->db->rollBack();throw $e;}
    }
}
