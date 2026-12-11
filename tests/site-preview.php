<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('QUINT_ALLOW_HTTP')!=='1'||!getenv('QUINT_STORAGE_DIR')){exit(1);}
require dirname(__DIR__).'/bootstrap.php';
$db=\Quint\Core\Database::connect(\Quint\Core\Storage::config());
// CI only: separate the neutral seed preview from synthetic news/market/admin fixtures.
$db->exec("UPDATE admin_records SET enabled=0 WHERE section='news'");
$settings=new \Quint\Admin\Settings($db);
$settings->save('appearance',['navy'=>'#101D30','steel'=>'#20364D','gold'=>'#B39A64','paper'=>'#F3F5F7','white'=>'#FFFFFF']);
$settings->save('seo',['indexable'=>'0']);
echo "Clean public preview fixture ready. Forms enabled for isolated CI only.\n";
