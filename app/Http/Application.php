<?php
declare(strict_types=1);
namespace Quint\Http;
use Quint\Core\Database;
use Quint\Core\Http;
use Quint\Core\Storage;
use Quint\Content\Pages;
use Quint\Security\Auth;
use Quint\Security\Session;

final class Application
{
    public function run(): void
    {
        Http::headers();
        if (!Http::secure() && getenv('QUINT_ALLOW_HTTP') !== '1') { Http::fail(403); return; }
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        if (!is_string($path) || substr($path,0,1) !== '/' || strpos($path,'%') !== false || strpos($path,'//') !== false) { Http::fail(400); return; }
        $path = rtrim($path,'/') ?: '/';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method, ['GET','POST'], true)) { Http::fail(405); return; }
        Session::start();
        if (!Storage::installed()) {
            if ($path !== '/install') { Http::redirect('/install'); return; }
            if (!is_file(Storage::path('install.token'))) { Http::fail(503); return; }
            (new InstallController())->handle($method);
            return;
        }
        if ($path === '/install') { Http::fail(404); return; }
        $db = Database::connect(Storage::config());
        if (strpos($path,'/media/') === 0) { if ($method !== 'GET') { Http::fail(405); return; } \Quint\Admin\Media::serve($path); return; }
        if ($path === '/admin' || strpos($path,'/admin/') === 0) {
            (new AdminController(new Auth($db), $db))->handle($path,$method);
            return;
        }
        if ($method !== 'GET') { Http::fail(405); return; }
        (new SiteController(new Pages($db)))->handle($path);
    }
}
