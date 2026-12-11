<h1>Website installation</h1>
<p class="text-secondary">Set up Quint Private Equity in your browser. No SSH or terminal required.</p>
<?php if (!empty($data['error'])): ?><p class="alert alert-danger" role="alert"><?= $e($data['error']) ?></p><?php endif; ?>
<h2 class="h5">1. Hosting requirements</h2>
<ul class="list-group mb-4"><?php foreach($data['checks'] as $label=>$passed): ?><li class="list-group-item d-flex justify-content-between"><span><?= $e($label) ?></span><strong class="<?= $passed?'text-success':'text-danger' ?>"><?= $passed?'Ready':'Action needed' ?></strong></li><?php endforeach; ?></ul>
<p class="text-secondary">Complete the initial setup promptly. Until installed, anyone who can reach this page can attempt a first installation. You may temporarily restrict access using your hosting panel.</p>
<?php if(!in_array(false,$data['checks'],true)): ?>
<h2 class="h5">2. Database and administrator</h2><p>Create a dedicated empty MySQL 8 or MariaDB 10.11 database and user in your hosting control panel first.</p>
<form method="post" action="/install">
<input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
<?php foreach ([
['origin','Website address (HTTPS)','url',$data['origin']],
['host','Database host','text','localhost'],
['port','Database port','number','3306'],
['name','Database name','text',''],
['user','Database user','text',''],
['password','Database password','password',''],
['email','Administrator email','email',''],
['admin_password','Administrator password (12–72 bytes)','password',''],
] as [$name,$label,$type,$value]): ?>
<div class="mb-3"><label class="form-label" for="<?= $e($name) ?>"><?= $e($label) ?></label><input class="form-control" id="<?= $e($name) ?>" name="<?= $e($name) ?>" type="<?= $e($type) ?>" value="<?= $e($value) ?>" <?= $name==='password'?'':'required' ?> autocomplete="<?= $type==='password'?'new-password':'off' ?>"></div>
<?php endforeach; ?>
<p>All four language versions will be installed automatically. External services, public forms and indexing stay disabled until configured and approved.</p>
<button class="btn btn-primary" type="submit">Install website</button></form>
<?php endif; ?>
