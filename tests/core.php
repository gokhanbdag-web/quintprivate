<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';
use Quint\Core\Locale;
use Quint\Core\Http;
use Quint\Core\Database;
use Quint\Core\Storage;
use Quint\Security\Auth;
use Quint\Content\Pages;
use Quint\Content\Strings;
use Quint\Jobs\Scheduler;

function check(bool $condition, string $message): void {
    if (!$condition) { throw new RuntimeException($message); }
}
check(Locale::resolve('/de/uber-uns') === ['de','uber-uns'], 'German route');
check(Locale::resolve('/nl/') === ['nl',''], 'Flemish route');
check(Locale::resolve('/fr/a/b') === ['fr',null], 'Invalid route');
check(Locale::url('en','about') === '/about', 'English URL');
check(Locale::url('fr','a-propos') === '/fr/a-propos', 'French URL');
check(Http::escape('<script>') === '&lt;script&gt;', 'Escape');
$db = Database::connect(Storage::config());
check((int)$db->query('SELECT COUNT(*) FROM administrators')->fetchColumn() === 1, 'One admin');
check((int)$db->query('SELECT COUNT(*) FROM page_translations')->fetchColumn() === 28, 'Four languages seeded for home and six investor pages');
foreach (['research','screener','portfolio','events','reports','stock-analysis'] as $feature) { $q=$db->prepare('SELECT id FROM pages WHERE page_key=? AND published=1'); $q->execute([$feature]); $featureId=$q->fetchColumn(); check($featureId!==false, 'Investor page '.$feature); $q=$db->prepare('SELECT COUNT(*) FROM page_translations WHERE page_id=? AND title<>\'\''); $q->execute([(int)$featureId]); check((int)$q->fetchColumn()===4, 'Four investor translations '.$feature); }
check((new Pages($db))->published('en','') === null, 'Unpublished content hidden');
$id = (int)$db->query("SELECT id FROM pages WHERE page_key='home'")->fetchColumn();
$db->exec("UPDATE pages SET published=1 WHERE id=" . $id);
$q = $db->prepare('UPDATE page_translations SET title=?, body=? WHERE page_id=? AND locale=?');
foreach (Locale::ALL as $locale) { $q->execute(['Test ' . $locale,'<script>alert(1)</script>',$id,$locale]); }
$pages = new Pages($db);
check($pages->published('nl','')['title'] === 'Test nl', 'Language isolation');
check(count($pages->alternatives($id)) === 4, 'Linked translations');
$q = $db->prepare('INSERT INTO localized_strings VALUES (?,?,?)');
$q->execute(['fr','test.label','Bonjour']);
check((new Strings($db))->get('fr','test.label') === 'Bonjour', 'Localized setting');
check((new Strings($db))->get('de','test.label') === null, 'No implicit language fallback');
$auth = new Auth($db);
$adminRow=$db->query('SELECT * FROM administrators')->fetch();
$_SESSION = ['uid'=>(int)$adminRow['id'],'fingerprint'=>Auth::fingerprint($adminRow)];
check($auth->can('users.manage'), 'Administrator permission');
$editor = (int)$db->query("SELECT id FROM roles WHERE name='editor'")->fetchColumn();
$q = $db->prepare('INSERT INTO administrators(role_id,email,password_hash) VALUES (?,?,?)');
$q->execute([$editor,'editor@example.test',password_hash('editor-test-password',PASSWORD_DEFAULT)]);
$editorId = (int)$db->lastInsertId();
$editorRow=$db->query('SELECT * FROM administrators WHERE id='.$editorId)->fetch();
$_SESSION = ['uid'=>$editorId,'fingerprint'=>Auth::fingerprint($editorRow)];
check($auth->can('content.manage') && !$auth->can('users.manage'), 'Editor least privilege');
$db->exec('UPDATE administrators SET active=0 WHERE id=' . $editorId);
check(!$auth->can('admin.access'), 'Revoked account');
check($auth->consume('test','identity',1) && !$auth->consume('test','identity',1), 'Rate limit');
$counter = 0;
$scheduler = new Scheduler($db, ['maintenance.cleanup'=>static function () use (&$counter): void { $counter++; }]);
check($scheduler->run() === 0 && $counter === 1, 'Due job runs');
check($scheduler->run() === 0 && $counter === 1, 'Not repeated');
$db->exec("UPDATE scheduled_jobs SET next_run=UTC_TIMESTAMP()");
$other = Database::connect(Storage::config());
$lock = 'quint-job-' . substr(hash('sha256',$db->query('SELECT DATABASE()')->fetchColumn().':maintenance.cleanup'),0,40);
$q = $other->prepare('SELECT GET_LOCK(?,0)'); $q->execute([$lock]); check((int)$q->fetchColumn() === 1, 'Lock acquired');
check($scheduler->run() === 0 && $counter === 1, 'Concurrent run suppressed');
$q = $other->prepare('SELECT RELEASE_LOCK(?)'); $q->execute([$lock]);
$failure = new Scheduler($db, ['maintenance.cleanup'=>static function (): void { throw new RuntimeException('test'); }]);
check($failure->run() === 1, 'Failure reported');
check($db->query("SELECT last_status FROM scheduled_jobs WHERE job_key='maintenance.cleanup'")->fetchColumn() === 'failed', 'Failure persisted');
check($failure->run() === 0, 'Retry delay');
echo "Core database assertions passed\n";
