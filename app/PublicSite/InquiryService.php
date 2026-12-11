<?php
declare(strict_types=1);
namespace Quint\PublicSite;
use PDO;
use Quint\Admin\Settings;
use Quint\Admin\Validation;
use Quint\Security\Auth;
use Quint\Core\Locale;

final class InquiryService
{
    private PDO $db;
    public function __construct(PDO $db){$this->db=$db;}
    public function submit(string $kind,string $locale,array $input,string $ip):int
    {
        if(!in_array($kind,['contact','callback'],true)||!in_array($locale,Locale::ALL,true)){throw new \InvalidArgumentException('Invalid form.');}
        $settings=new Settings($this->db);$forms=$settings->get('forms');
        if(!$forms[$kind.'_enabled']||!$forms['privacy_confirmed']){throw new \InvalidArgumentException('Form unavailable.');}
        if(!(new Auth($this->db))->consume('public-form',$ip,5)){throw new \OverflowException('Rate limit.');}
        if(($input['website']??'')!==''||($forms[$kind.'_consent']&&($input['consent']??'')!=='1')){throw new \InvalidArgumentException('Invalid consent or submission.');}
        $name=Validation::string($input['name']??'',200);
        $email=$kind==='contact'||$forms['callback_email']?Validation::email($input['email']??''):'';
        $phone=$kind==='callback'||$forms['contact_phone']?Validation::string($input['phone']??'',80):'';
        $country=$kind==='callback'&&$forms['callback_country']?Validation::string($input['country']??'',100):'';
        $message=$kind==='contact'?Validation::string($input['message']??'',5000):'';
        if($name===''||($kind==='contact'&&($email===''||$message===''))||($kind==='callback'&&$phone==='')||($phone!==''&&!preg_match('/^[+0-9(). -]{5,40}$/D',$phone))){throw new \InvalidArgumentException('Missing or invalid fields.');}
        $this->db->beginTransaction();
        try{
            $q=$this->db->prepare('INSERT INTO inquiries(kind,locale,name,email,phone,country,message) VALUES (?,?,?,?,?,?,?)');$q->execute([$kind,$locale,$name,$email,$phone,$country,$message]);$id=(int)$this->db->lastInsertId();
            if($settings->get('smtp')['enabled']&&$forms['notify_email']!==''){
                $q=$this->db->prepare('INSERT INTO inquiry_notifications(inquiry_id) VALUES (?)');$q->execute([$id]);
            }
            $this->db->commit();return $id;
        }catch(\Throwable $e){$this->db->rollBack();throw $e;}
    }
}
