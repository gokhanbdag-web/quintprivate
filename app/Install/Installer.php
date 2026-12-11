<?php
declare(strict_types=1);
namespace Quint\Install;
use Quint\Core\Database;
use Quint\Core\Storage;
use Quint\Core\Locale;
use Quint\Content\Seeder;
use PDO;

final class Installer
{
    public function install(array $db,string $email,string $password,string $origin):void
    {
        $lock=fopen(Storage::path('install.lock'),'c');
        if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){throw new \RuntimeException('Installation locked');}
        try{
            if(Storage::installed()){throw new \RuntimeException('Installation already completed');}
            if(in_array(false,Requirements::checks(),true)){throw new \RuntimeException('Requirements not met');}
            $origin=Requirements::origin($origin);
            $email=strtolower(trim($email));
            if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254||strlen($password)<12||strlen($password)>72||strpos($password,"\0")!==false){throw new \InvalidArgumentException('Invalid administrator credentials');}
            $pdo=Database::connect($db);
            $version=(string)$pdo->query('SELECT VERSION()')->fetchColumn();
            $isMaria=stripos($version,'MariaDB')!==false;
            $version=preg_replace('/^5\.5\.5-/','',$version);
            if(version_compare($version,$isMaria?'10.11':'8.0','<')){throw new \InvalidArgumentException('Unsupported database version');}
            $lockName='quint-install-'.substr(hash('sha256',(string)$db['name']),0,32);
            $stmt=$pdo->prepare('SELECT GET_LOCK(?,0)');$stmt->execute([$lockName]);
            if((int)$stmt->fetchColumn()!==1){throw new \RuntimeException('Database installation locked');}
            try{
                $pendingPath=Storage::path('install.pending');
                $pending=is_file($pendingPath)?json_decode((string)file_get_contents($pendingPath),true,512,JSON_THROW_ON_ERROR):null;
                if($pending===null){
                    // Never run DDL over an existing customer database.
                    if($pdo->query('SHOW TABLES')->fetchColumn()!==false){throw new \RuntimeException('Database must be empty');}
                    $pending=['db'=>$db,'origin'=>$origin,'nonce'=>bin2hex(random_bytes(32))];
                    Storage::writeExclusive('install.pending',json_encode($pending,JSON_THROW_ON_ERROR));
                }elseif(($pending['db']??null)!==$db||($pending['origin']??null)!==$origin||!preg_match('/^[a-f0-9]{64}$/D',$pending['nonce']??'')){throw new \RuntimeException('Pending installation belongs to another database or site');}
                // A retry can recover the same interrupted installation, never adopt an unrelated initialized DB.
                foreach(explode(';',(string)file_get_contents(dirname(__DIR__,2).'/database/schema.sql')) as $sql){if(trim($sql)!==''){$pdo->exec($sql);}}
                $pdo->beginTransaction();
                try{
                    if((int)$pdo->query('SELECT COUNT(*) FROM administrators')->fetchColumn()!==0){
                        $q=$pdo->prepare("SELECT setting_value FROM settings WHERE setting_key='installation.proof'");$q->execute();
                        if(!hash_equals($pending['nonce'],(string)$q->fetchColumn())){throw new \RuntimeException('Database is already initialized');}
                        $q=$pdo->prepare("SELECT a.password_hash FROM administrators a JOIN roles r ON r.id=a.role_id WHERE a.email=? AND a.active=1 AND r.name='administrator'");$q->execute([$email]);
                        if(!password_verify($password,(string)$q->fetchColumn())){throw new \RuntimeException('Recovery not authorized');}
                    }else{
                        $pdo->exec("INSERT IGNORE INTO roles (name) VALUES ('administrator'), ('editor')");
                        $id=(int)$pdo->query("SELECT id FROM roles WHERE name='administrator'")->fetchColumn();
                        $q=$pdo->prepare('INSERT IGNORE INTO role_permissions(role_id,permission) VALUES (?,?)');
                        foreach(['admin.access','content.manage','users.manage','settings.manage','inquiries.manage','audit.view'] as $permission){$q->execute([$id,$permission]);}
                        $editor=(int)$pdo->query("SELECT id FROM roles WHERE name='editor'")->fetchColumn();
                        foreach(['admin.access','content.manage'] as $permission){$q->execute([$editor,$permission]);}
                        $q=$pdo->prepare('INSERT INTO administrators(role_id,email,password_hash) VALUES (?,?,?)');$q->execute([$id,$email,password_hash($password,PASSWORD_DEFAULT)]);
                        $pdo->exec("INSERT IGNORE INTO pages(page_key,published) VALUES ('home',0)");
                        $home=(int)$pdo->query("SELECT id FROM pages WHERE page_key='home'")->fetchColumn();
                        $q=$pdo->prepare('INSERT IGNORE INTO page_translations(page_id,locale,slug,title,body) VALUES (?,?,?,?,?)');
                        foreach(Locale::ALL as $locale){$q->execute([$home,$locale,'','','']);}
                        $pdo->exec("INSERT IGNORE INTO scheduled_jobs(job_key,interval_seconds,next_run) VALUES ('maintenance.cleanup',86400,UTC_TIMESTAMP())");
                        Seeder::run($pdo,$origin,true);
                        $q=$pdo->prepare("INSERT INTO settings(setting_key,setting_value) VALUES ('installation.proof',?)");$q->execute([$pending['nonce']]);
                    }
                    $pdo->commit();
                }catch(\Throwable $e){if($pdo->inTransaction()){$pdo->rollBack();}throw $e;}
                Storage::writeExclusive('config.json',json_encode($db,JSON_THROW_ON_ERROR));
                // Clear any obsolete authorization files left by the previous release.
                foreach(['install.token','install-key.php'] as $name){$path=Storage::path($name);if(is_file($path)){@unlink($path);}}
                @unlink($pendingPath);
            }finally{$stmt=$pdo->prepare('SELECT RELEASE_LOCK(?)');$stmt->execute([$lockName]);}
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
}
