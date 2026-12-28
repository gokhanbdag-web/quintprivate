<?php
$brandLogo = $site->asset('logo');
$brandName = trim((string)$site->identity['brand']);
?>
<a class="brand<?= $brandLogo !== '' ? ' brand-with-logo' : '' ?>" href="<?= $e(\Quint\Core\Locale::url($locale)) ?>">
    <?php if ($brandLogo !== ''): ?>
        <img src="<?= $e($brandLogo) ?>" alt="<?= $e($brandName !== '' ? $brandName : $site->label('navigation')) ?>" class="brand-mark">
    <?php elseif ($brandName === 'Quint Private Equity'): ?>
        <img src="/assets/brand/quint.webp" width="739" height="221" class="quint-logo" alt="<?= $e($brandName) ?>">
    <?php else: ?>
        <span class="brand-wordmark"><?= $e($brandName) ?></span>
    <?php endif; ?>
</a>
