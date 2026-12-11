<h1>Administrator sign in</h1>
<?php if (!empty($data['error'])): ?><p class="alert alert-danger" role="alert"><?= $e($data['error']) ?></p><?php endif; ?>
<form method="post" action="/admin/login">
<input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
<div class="mb-3"><label for="email" class="form-label">Email</label><input id="email" name="email" class="form-control" type="email" autocomplete="username" required></div>
<div class="mb-3"><label for="password" class="form-label">Password</label><input id="password" name="password" class="form-control" type="password" autocomplete="current-password" required></div>
<button class="btn btn-primary" type="submit">Sign in</button>
</form>
