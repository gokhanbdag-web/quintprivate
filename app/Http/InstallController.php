<?php
declare(strict_types=1);
namespace Quint\Http;
use Quint\Core\Http;
use Quint\Install\{Installer,Requirements,SetupKey};
use Quint\Security\Session;

final class InstallController
{
    public function handle(string $method):void
    {
        header('X-Robots-Tag: noindex, nofollow');
        $data=['title'=>'Website installation','checks'=>Requirements::checks(),'ready'=>false,'origin'=>Requirements::detectedOrigin()];
        try{$data['ready']=SetupKey::ready();}catch(\Throwable $e){}
        if($method==='POST'){
            if(!$data['ready']||!Session::valid(Http::post('csrf'))||!Installer::tokenValid(Http::post('token'))){Http::fail(403);return;}
            try{
                $db=[];foreach(['host','port','name','user','password'] as $key){$db[$key]=Http::post($key);}
                (new Installer())->install($db,Http::post('email'),Http::post('admin_password'),Http::post('token'),Http::post('origin'));
                Session::clear();Http::redirect('/admin/login');return;
            }catch(\Throwable $e){
                http_response_code(400);
                $data['error']='Installation could not finish. Check the requirements, database credentials, empty database and site address. If resuming an interrupted installation, use the same database, site address and administrator credentials.';
            }
        }
        View::render('install',$data);
    }
}
