<?php
declare(strict_types=1);
namespace Quint\Jobs;
use PDO;
use Quint\Admin\Settings;
use Quint\Admin\Mail;

final class Notifications
{
    public static function run(PDO $db,?callable $send=null):void
    {
        $settings=new Settings($db);$smtp=$settings->get('smtp',true);$forms=$settings->get('forms');
        if(!$smtp['enabled']||$forms['notify_email']===''||!$forms['privacy_confirmed']){return;}
        $rows=$db->query("SELECT n.inquiry_id,n.attempts,i.kind,i.locale FROM inquiry_notifications n JOIN inquiries i ON i.id=n.inquiry_id WHERE n.status='pending' AND n.next_run<=UTC_TIMESTAMP() ORDER BY n.inquiry_id LIMIT 20")->fetchAll();
        foreach($rows as $row){
            $id=(int)$row['inquiry_id'];$attempt=(int)$row['attempts']+1;
            try{
                // Notifications intentionally contain only the internal reference, not personal data.
                [$subject,$body]=Mail::template($db,$row['kind'].'-notification',$row['locale'],['reference'=>(string)$id]);
                ($send??[Mail::class,'send'])($smtp,$forms['notify_email'],$subject,$body);
                $q=$db->prepare("UPDATE inquiry_notifications SET status='sent',attempts=? WHERE inquiry_id=?");$q->execute([$attempt,$id]);
                \Quint\Automation\Events::log($db,'smtp','delivered');
            }catch(\Throwable $e){
                \Quint\Automation\Events::log($db,'smtp',$attempt>=5?'delivery_exhausted':'delivery_retry');
                $q=$db->prepare("UPDATE inquiry_notifications SET attempts=?,status=?,next_run=? WHERE inquiry_id=?");$q->execute([$attempt,$attempt>=5?'failed':'pending',gmdate('Y-m-d H:i:s',time()+min(3600,300*$attempt)),$id]);
            }
        }
    }
}
