<?php
$brandLogo = $site->asset('logo');
$brandName = trim((string)$site->identity['brand']);
?>
<a class="brand<?= $brandLogo !== '' ? ' brand-with-logo' : '' ?>" href="<?= $e(\Quint\Core\Locale::url($locale)) ?>">
    <?php if ($brandLogo !== ''): ?>
        <img src="<?= $e($brandLogo) ?>" alt="<?= $e($brandName !== '' ? $brandName : $site->label('navigation')) ?>" class="brand-mark">
    <?php elseif (($isHome || !empty($headerBrand)) && $brandName === 'Quint Private Equity'): ?>
        <img class="home-mark" width="42" height="42" src="/assets/home/monogram.svg" alt="">
        <span class="brand-wordmark quint-name">Quint <span>Private Equity</span></span>
    <?php else: ?>
        <span class="brand-wordmark"><?= $e($brandName) ?></span>
    <?php endif; ?>
</a>
