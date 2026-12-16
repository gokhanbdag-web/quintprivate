<?php
declare(strict_types=1);
namespace Quint\PublicSite;
use PDO;
use Quint\Content\SiteData;
use Quint\Core\Locale;
final class CookieConsent
{
    public static function ensureSchema(PDO $db):void
    {
        if($db->query("SELECT 1 FROM settings WHERE setting_key='schema.cookie_consent_scope_v2'")->fetchColumn()){return;}
        $db->exec("CREATE TABLE IF NOT EXISTS cookie_consent_receipts (receipt_id CHAR(64) PRIMARY KEY, previous_receipt_id CHAR(64) NULL, policy_version INT UNSIGNED NOT NULL, notice_sha256 CHAR(64) NOT NULL, locale CHAR(2) NOT NULL, external_allowed TINYINT(1) NOT NULL, choice_scope VARCHAR(24) NOT NULL DEFAULT 'external_market', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, expires_at DATETIME NOT NULL, INDEX(expires_at), INDEX(created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if(!$db->query("SHOW COLUMNS FROM cookie_consent_receipts LIKE 'choice_scope'")->fetch()){
            try{$db->exec("ALTER TABLE cookie_consent_receipts ADD choice_scope VARCHAR(24) NOT NULL DEFAULT 'external_market'");}catch(\PDOException $e){if((int)($e->errorInfo[1]??0)!==1060){throw $e;}}
        }
        $db->exec("INSERT IGNORE INTO settings(setting_key,setting_value) VALUES ('schema.cookie_consent_v1','1'),('schema.cookie_consent_scope_v2','1')");
    }
    public static function record(PDO $db,string $locale,string $version,string $external,string $previous):array
    {
        if(!in_array($locale,Locale::ALL,true)||!in_array($external,['0','1'],true)||($previous!==''&&!preg_match('/^[a-f0-9]{64}$/D',$previous))){throw new \InvalidArgumentException('Invalid preference');}
        $site=new SiteData($db,$locale);
        if($version!==(string)$site->privacyPreferences['version']||!$site->page('privacy')){throw new \InvalidArgumentException('Policy changed or unavailable');}
        $notice=hash('sha256',json_encode([$site->page('privacy'),$site->records('legal'),$site->label('form.privacy-intro'),$site->label('form.privacy-external-info')],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        $receipt=bin2hex(random_bytes(32));$expiry=time()+180*86400;
        $db->beginTransaction();
        try{
            if($previous!==''){
                $q=$db->prepare('SELECT receipt_id FROM cookie_consent_receipts WHERE receipt_id=? AND expires_at>UTC_TIMESTAMP() FOR UPDATE');$q->execute([$previous]);
                $previous=$q->fetchColumn()?:'';
            }
            $q=$db->prepare('INSERT INTO cookie_consent_receipts(receipt_id,previous_receipt_id,policy_version,notice_sha256,locale,external_allowed,choice_scope,expires_at) VALUES (?,?,?,?,?,?,?,?)');
            $q->execute([$receipt,$previous?:null,(int)$version,$notice,$locale,(int)$external,'optional_cookies',gmdate('Y-m-d H:i:s',$expiry)]);
            $db->commit();
            return ['receipt'=>$receipt,'version'=>$version,'external'=>$external==='1','expires'=>$expiry*1000];
        }catch(\Throwable $e){if($db->inTransaction()){$db->rollBack();}throw $e;}
    }
    public static function recent(PDO $db):array
    {
        return $db->query('SELECT receipt_id,previous_receipt_id,policy_version,locale,external_allowed,choice_scope,notice_sha256,created_at,expires_at FROM cookie_consent_receipts ORDER BY created_at DESC,receipt_id DESC LIMIT 100')->fetchAll();
    }
}
