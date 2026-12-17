<?php require __DIR__.'/menu.php';$names=['en'=>'English','fr'=>'Français','de'=>'Deutsch','nl'=>'Nederlands'];$flags=['en'=>'gb','fr'=>'fr','de'=>'de','nl'=>'nl']; ?>
<div class="utility"><div class="container-xl utility-inner">
<ul class="utility-links"><?php $renderMenu($site->group('menus','location','utility')); ?></ul>
<div class="utility-meta"><?php foreach($site->records('header') as $entry): ?><span><?= $e($entry['text']['title']) ?><?php if($entry['text']['body']!==''): ?> · <?= $e($entry['text']['body']) ?><?php endif; ?><?php if($entry['text']['url']!==''&&$entry['text']['button']!==''): ?> <a href="<?= $e($entry['text']['url']) ?>"><?= $e($entry['text']['button']) ?></a><?php endif; ?></span><?php endforeach; ?>
<details class="language-menu"><summary aria-label="<?= $e($site->label('language')) ?>"><img width="20" height="14" src="/assets/flags/<?= $e($flags[$locale]) ?>.svg" alt=""> <?= $e(strtoupper($locale)) ?></summary>
<ul><?php foreach($alternatives as $alt): $l=$alt['locale']; ?><li><a lang="<?= $e(\Quint\Core\Locale::HTML[$l]) ?>" href="<?= $e(\Quint\Core\Locale::url($l,$alt['slug'])) ?>" <?= $locale===$l?'aria-current="true"':'' ?>><img width="20" height="14" src="/assets/flags/<?= $e($flags[$l]) ?>.svg" alt=""> <?= $e($names[$l]) ?></a></li><?php endforeach; ?></ul></details></div>
</div></div>
<header class="site-header"><div class="container-xl nav-shell">
<?php $brandLogo=$site->asset('logo');$brandName=trim((string)$site->identity['brand']); ?>
<a class="brand<?= $brandLogo!==''?' brand-with-logo':'' ?>" href="<?= $e(\Quint\Core\Locale::url($locale)) ?>"><?php if($brandLogo!==''): ?><img src="<?= $e($brandLogo) ?>" alt="<?= $e($brandName!==''?$brandName:$site->label('navigation')) ?>" class="brand-mark"><?php else: ?><span class="brand-wordmark"><?= $e($brandName) ?></span><?php endif; ?></a>
<nav aria-label="<?= $e($site->label('navigation')) ?>"><details class="mobile-nav" open><summary><?= $e($site->label('navigation')) ?></summary><ul class="main-nav"><?php $renderMenu($site->group('menus','location','header')); ?></ul></details></nav>
<?php if($site->pageUrl('contact')!==''): ?><a class="btn site-dark" href="<?= $e($site->pageUrl('contact')) ?>"><?= $e($site->label('contact')) ?></a><?php endif; ?>
</div></header>
