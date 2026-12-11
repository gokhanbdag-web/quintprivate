<?php
declare(strict_types=1);
namespace Quint\Http;
use Quint\Core\Http;
use Quint\Install\Installer;
use Quint\Security\Session;

final class InstallController
{
    public function handle(string $method): void
    {
        $data = ['title'=>'Installation'];
        if ($method === 'POST') {
            if (!Session::valid(Http::post('csrf')) || !Installer::tokenValid(Http::post('token'))) {
                Http::fail(403);
                return;
            }
            try {
                $db = [];
                foreach (['host','port','name','user','password'] as $key) { $db[$key] = Http::post($key); }
                (new Installer())->install($db, Http::post('email'), Http::post('admin_password'), Http::post('token'));
                Session::clear();
                Http::redirect('/admin/login');
                return;
            } catch (\Throwable $e) {
                http_response_code(400);
                $data['error'] = 'Installation failed. Check the requirements and database settings. See deployment documentation.';
            }
        }
        View::render('install', $data);
    }
}
