<!doctype html>
<html lang="<?= $e($language) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $e($title) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
<link rel="stylesheet" href="/assets/css/core.css">
<?php if (!empty($data['description'])): ?>
<meta name="description" content="<?= $e($data['description']) ?>">
<?php endif; ?>
<?php foreach ($data['alternatives'] ?? [] as $alt): ?>
<link rel="alternate" hreflang="<?= $e(\Quint\Core\Locale::HTML[$alt['locale']]) ?>" href="<?= $e(\Quint\Core\Locale::url($alt['locale'], $alt['slug'])) ?>">
<?php endforeach; ?>
</head>
<body>
<main class="container">
<section class="core-shell">
<?php require __DIR__ . '/' . $template . '.php'; ?>
</section>
</main>
</body>
</html>
