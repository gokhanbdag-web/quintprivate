<?php
declare(strict_types=1);
namespace Quint\Admin;
use PDO;
use Quint\Security\Auth;

final class Dashboard
{
    public static function data(PDO $db,Auth $auth): array
    {
        $cards=[];
        if($auth->can('content.manage')){
            $cards[]=['Pages',(new PageEditor($db))->count(),'/admin/pages'];
            $cards[]=['News',(new Records($db))->count('news'),'/admin/news'];
            $cards[]=['Homepage blocks',(new Records($db))->count('blocks'),'/admin/blocks'];
        }
        if($auth->can('inquiries.manage')){
            $q=$db->prepare("SELECT COUNT(*) FROM inquiries WHERE kind=? AND status='new'");
            foreach(['callback'=>'New callback requests','contact'=>'New contact messages'] as $kind=>$label){$q->execute([$kind]);$cards[]=[$label,(int)$q->fetchColumn(),'/admin/'.$kind];}
        }
        if($auth->can('settings.manage')){$cards[]=['RSS sources',(new Records($db))->count('rss'),'/admin/rss'];$cards[]=['Market instruments',(new Records($db))->count('markets'),'/admin/markets'];}
        if($auth->can('users.manage')){$cards[]=['Accounts',(new Accounts($db))->count(),'/admin/users'];}
        if($auth->can('audit.view')){$cards[]=['Audit entries',(int)$db->query('SELECT COUNT(*) FROM audit_log')->fetchColumn(),'/admin/audit'];}
        return $cards;
    }
}
