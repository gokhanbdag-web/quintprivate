<?php
declare(strict_types=1);
namespace Quint\Http;
use Quint\Core\Http;
use Quint\Security\Auth;
use Quint\Security\Session;
use Quint\Admin\Panel;
use Quint\Admin\Audit;
use PDO;

final class AdminController
{
    private Auth $auth;
    private PDO $db;
    public function __construct(Auth $auth, PDO $db) { $this->auth = $auth; $this->db = $db; }

    public function handle(string $path, string $method): void
    {
        if ($path === '/admin/login') {
            if ($method === 'GET' && $this->auth->can('admin.access')) { Http::redirect('/admin'); return; }
            $data = ['title'=>'Administrator sign in'];
            if ($method === 'POST') {
                if (!Session::valid(Http::post('csrf'))) { Http::fail(403); return; }
                $result = $this->auth->login(Http::post('email'), Http::post('password'), (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
                if ($result === 'ok') { Audit::log($this->db,'login','session',(string)$_SESSION['uid']); Http::redirect('/admin'); return; }
                http_response_code($result === 'limited' ? 429 : 403);
                $data['error'] = 'Sign in unsuccessful.';
            }
            View::render('login', $data);
            return;
        }
        if ($path === '/admin/logout') {
            if ($method !== 'POST') { Http::fail(405); return; }
            if (!Session::valid(Http::post('csrf'))) { Http::fail(403); return; }
            if ($this->auth->can('admin.access')) { Audit::log($this->db,'logout','session',(string)$_SESSION['uid']); }
            Session::clear();
            Http::redirect('/admin/login');
            return;
        }
        if (!$this->auth->can('admin.access')) { Http::redirect('/admin/login'); return; }
        (new Panel($this->db, $this->auth))->handle($path, $method);
    }
}
