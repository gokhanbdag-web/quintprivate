<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $e($data['title']) ?> | Administration</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
<link rel="stylesheet" href="<?= $e(\Quint\Core\AssetVersion::url('/assets/css/core.css')) ?>"><link rel="stylesheet" href="<?= $e(\Quint\Core\AssetVersion::url('/assets/css/admin.css')) ?>"><script src="<?= $e(\Quint\Core\AssetVersion::url('/assets/js/admin.js')) ?>" defer></script></head>
<body class="panel-body"><a class="skip-link" href="#main">Skip to content</a>
<div class="panel-grid">
<aside class="panel-sidebar"><a class="panel-brand" href="/admin">Administration<span>CONTENT MANAGEMENT</span></a>
<nav aria-label="Administration"><details open data-workspace-menu><summary>Workspace menu</summary>
<?php $groups=['Overview'=>['dashboard','automation'],'Content'=>['pages','blocks','menus','header','footer','strings','legal','offices','office-phones','form-labels','exchange-logos'],'News & markets'=>['news','categories','rss','news-settings','markets','market-settings','equity-data-settings','stock-ticker','translation'],'Research & analysis'=>['research','fundamentals','events','reports'],'Communications'=>['callback','contact','forms','smtp','templates'],'Configuration'=>['identity','appearance','seo','privacy-preferences','site-maintenance'],'Access & security'=>['users','roles','audit']]; ?>
<?php foreach($groups as $group=>$keys): $available=array_intersect_key($data['nav'],array_flip($keys)); if(!$available){continue;} ?>
<div class="panel-nav-group"><p><?= $e($group) ?></p>
<?php foreach($keys as $key): if(!isset($available[$key])){continue;} ?>
<a href="<?= $e($key==='dashboard'?'/admin':'/admin/'.$key) ?>" <?= $section===$key?'aria-current="page"':'' ?>><?= $e($available[$key]) ?></a>
<?php endforeach; ?></div><?php endforeach; ?></details></nav>
</aside>
<div class="panel-main"><header class="panel-top"><span>Management workspace</span><div class="panel-top-actions"><a href="/" class="btn btn-sm btn-outline-secondary">View site</a>
<form method="post" action="/admin/logout"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><button class="btn btn-sm btn-outline-secondary">Sign out</button></form></div></header>
<main id="main" class="panel-content">
<div class="panel-heading"><div><p class="panel-kicker">ADMINISTRATION</p><h1><?= $e($data['title']) ?></h1></div><?php if($data['target']!==''): ?><a class="btn btn-outline-secondary" href="<?= $e($base) ?>">Back to list</a><?php endif; ?></div>
<?php if($data['error']!==''): ?><p role="alert" class="alert alert-danger"><?= $e($data['error']) ?></p><?php endif; ?>
<?php if($data['notice']!==''): ?><p role="status" class="alert alert-success"><?= $e($data['notice']) ?></p><?php endif; ?>
<?php if(!empty($data['draft_storage_missing'])): ?>
<section role="alert" class="alert alert-warning">Translation draft storage is missing. News imports require a database upgrade.
<?php if(isset($data['nav']['automation'])): ?>
<form action="/admin/automation" method="post" class="mt-2"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><button class="btn btn-primary" name="action" value="install-news-drafts">Prepare translation draft storage</button></form>
<?php endif; ?></section>
<?php endif; ?>
<?php require $views.'/'.$data['screen'].'.php'; ?>
</main></div></div></body></html>

