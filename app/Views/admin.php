<h1>Administration</h1>
<p>Core authentication is active. Content management will be implemented in session 2.</p>
<form method="post" action="/admin/logout">
<input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
<button class="btn btn-outline-secondary" type="submit">Sign out</button>
</form>
