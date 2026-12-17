<?php require __DIR__.'/menu.php';$names=['en'=>'English','fr'=>'Français','de'=>'Deutsch','nl'=>'Nederlands'];$flags=['en'=>'gb','fr'=>'fr','de'=>'de','nl'=>'nl']; ?>
<div class="utility"><div class="container-xl utility-inner">
<ul class="utility-links"><?php $renderMenu($site->group('menus','location','utility')); ?></ul>
<div class="utility-meta"><?php foreach($site->records('header') as $entry): ?><span><?= $e($entry['text']['title']) ?><?php if($entry['text']['body']!==''): ?> · <?= $e($entry['text']['body']) ?><?php endif; ?><?php if($entry['text']['url']!==''&&$entry['text']['button']!==''): ?> <a href="<?= $e($entry['text']['url']) ?>"><?= $e($entry['text']['button']) ?></a><?php endif; ?></span><?php endforeach; ?>
<details class="language-menu"><summary aria-label="<?= $e($site->label('language')) ?>"><img width="20" height="14" src="/assets/flags/<?= $e($flags[$locale]) ?>.svg" alt=""> <?= $e(strtoupper($locale)) ?></summary>
<ul><?php foreach($alternatives as $alt): $l=$alt['locale']; ?><li><a lang="<?= $e(\Quint\Core\Locale::HTML[$l]) ?>" href="<?= $e(\Quint\Core\Locale::url($l,$alt['slug'])) ?>" <?= $locale===$l?'aria-current="true"':'' ?>><img width="20" height="14" src="/assets/flags/<?= $e($flags[$l]) ?>.svg" alt=""> <?= $e($names[$l]) ?></a></li><?php endforeach; ?></ul></details></div>
</div></div>
<header class="site-header"><div class="container-xl nav-shell">
<?php
$headerBrand = true;
require __DIR__.'/brand.php';
unset($headerBrand);
$navigation = $site->group('menus','location','header');
$contactUrl = $site->pageUrl('contact');
$homeUrl = $site->pageUrl('home');
$calendarLink = $homeUrl !== '' && $site->group('blocks','region','calendar') ? ($isHome ? '#calendar' : $homeUrl.'#calendar') : '';
$informationLink = $homeUrl !== '' && $site->group('blocks','region','information') ? ($isHome ? '#information' : $homeUrl.'#information') : '';
if ($contactUrl !== '') {
    // The contact button already serves the default leaf. Keep submenus and custom labels.
    $parents = array_column(array_column($navigation,'data'),'parent');
    $navigation = array_filter($navigation, static fn(array $item): bool =>
        $item['key'] !== 'header-contact' || in_array($item['key'], $parents, true)
        || $item['text']['url'] !== $contactUrl || $item['text']['title'] !== $site->label('contact'));
}
?>
<nav aria-label="<?= $e($site->label('navigation')) ?>">
    <details class="mobile-nav" open>
        <summary><?= $e($site->label('navigation')) ?></summary>
        <ul class="main-nav">
            <?php $renderMenu($navigation); ?>
            <?php if ($calendarLink !== '' && $site->label('home.calendar') !== ''): ?>
                <li><a href="<?= $e($calendarLink) ?>"><?= $e($site->label('home.calendar')) ?></a></li>
            <?php endif; ?>
            <?php if ($informationLink !== '' && $site->label('home.legal') !== ''): ?>
                <li><a href="<?= $e($informationLink) ?>"><?= $e($site->label('home.legal')) ?></a></li>
            <?php endif; ?>
        </ul>
    </details>
</nav>
<?php if ($contactUrl !== ''): ?><a class="btn site-dark" href="<?= $e($contactUrl) ?>"><?= $e($site->label('contact')) ?></a><?php endif; ?>
</div></header>
