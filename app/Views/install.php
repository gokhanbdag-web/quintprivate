<h1>Installation</h1>
<?php if (!empty($data['error'])): ?><p class="alert alert-danger" role="alert"><?= $e($data['error']) ?></p><?php endif; ?>
<form method="post" action="/install">
<input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
<?php foreach ([
['token','Installation token','password',''],
['host','Database host','text','localhost'],
['port','Database port','number','3306'],
['name','Database name','text',''],
['user','Database user','text',''],
['password','Database password','password',''],
['email','Administrator email','email',''],
['admin_password','Administrator password (12–72 bytes)','password',''],
] as [$name,$label,$type,$value]): ?>
<div class="mb-3">
<label class="form-label" for="<?= $e($name) ?>"><?= $e($label) ?></label>
<input class="form-control" id="<?= $e($name) ?>" name="<?= $e($name) ?>" type="<?= $e($type) ?>" value="<?= $e($value) ?>" <?= $name === 'password' ? '' : 'required' ?> autocomplete="<?= $type === 'password' ? 'new-password' : 'off' ?>">
</div>
<?php endforeach; ?>
<button class="btn btn-primary" type="submit">Install</button>
</form>
