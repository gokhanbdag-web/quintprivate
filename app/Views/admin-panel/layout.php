<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $e($data['title']) ?> | Administration</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
<link rel="stylesheet" href="/assets/css/core.css"><link rel="stylesheet" href="/assets/css/admin.css"><script src="/assets/js/admin.js" defer></script></head>
<body class="panel-body"><a class="skip-link" href="#main">Skip to content</a>
<div class="panel-grid">
<aside class="panel-sidebar"><a class="panel-brand" href="/admin">Administration<span>CONTENT MANAGEMENT</span></a>
<nav aria-label="Administration"><details open><summary>Workspace</summary>
<?php foreach($data['nav'] as $key=>$label): ?>
<a href="<?= $e($key==='dashboard'?'/admin':'/admin/'.$key) ?>" <?= $section===$key?'aria-current="page"':'' ?>><?= $e($label) ?></a>
<?php endforeach; ?></details></nav>
</aside>
<div class="panel-main"><header class="panel-top"><span>Management workspace</span><div class="panel-top-actions"><a href="/" class="btn btn-sm btn-outline-secondary">View site</a>
<form method="post" action="/admin/logout"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><button class="btn btn-sm btn-outline-secondary">Sign out</button></form></div></header>
<main id="main" class="panel-content">
<div class="panel-heading"><div><p class="panel-kicker">ADMINISTRATION</p><h1><?= $e($data['title']) ?></h1></div><?php if($data['target']!==''): ?><a class="btn btn-outline-secondary" href="<?= $e($base) ?>">Back to list</a><?php endif; ?></div>
<?php if($data['error']!==''): ?><p role="alert" class="alert alert-danger"><?= $e($data['error']) ?></p><?php endif; ?>
<?php if($data['notice']!==''): ?><p role="status" class="alert alert-success"><?= $e($data['notice']) ?></p><?php endif; ?>
<?php require $views.'/'.$data['screen'].'.php'; ?>
</main></div></div></body></html>
