<?php require __DIR__.'/menu.php';$names=['en'=>'English','fr'=>'Français','de'=>'Deutsch','nl'=>'Nederlands'];
$renderFlag = static function (string $language) use ($e): void {
    if ($language === 'nl') {
        echo '<span class="flag-nl" aria-hidden="true"></span>';
        return;
    }
    $flags = ['en'=>'gb', 'fr'=>'fr', 'de'=>'de'];
    ?><img width="20" height="14" src="/assets/flags/<?= $e($flags[$language]) ?>.svg" alt=""><?php
};
?>
<div class="utility"><div class="container-xl utility-inner">
<ul class="utility-links"><?php $renderMenu($site->group('menus','location','utility')); ?></ul>
<div class="utility-meta"><?php foreach($site->records('header') as $entry): ?><span><?= $e($entry['text']['title']) ?><?php if($entry['text']['body']!==''): ?> · <?= $e($entry['text']['body']) ?><?php endif; ?><?php if($entry['text']['url']!==''&&$entry['text']['button']!==''): ?> <a href="<?= $e($entry['text']['url']) ?>"><?= $e($entry['text']['button']) ?></a><?php endif; ?></span><?php endforeach; ?>
<?php
$languageQuery = '';
if (($page['page_key'] ?? '') === 'stock-analysis' && is_string($_GET['symbol'] ?? null)) {
    $requestedSymbol = strtoupper(trim($_GET['symbol']));
    if (preg_match('/^[A-Z0-9]+:[A-Z0-9._-]+$/D', $requestedSymbol) === 1) {
        $languageQuery = '?symbol=' . rawurlencode($requestedSymbol);
    }
}
?>
<details class="language-menu"><summary aria-label="<?= $e($site->label('language')) ?>"><?php $renderFlag($locale); ?> <?= $e(strtoupper($locale)) ?></summary>
<ul><?php foreach($alternatives as $alt): $l=$alt['locale']; ?><li><a lang="<?= $e(\Quint\Core\Locale::HTML[$l]) ?>" href="<?= $e(\Quint\Core\Locale::url($l,$alt['slug']).$languageQuery) ?>" <?= $locale===$l?'aria-current="true"':'' ?>><?php $renderFlag($l); ?> <?= $e($names[$l]) ?></a></li><?php endforeach; ?></ul></details></div>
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
<?php $investorPages=['research','screener','portfolio','events','reports'];$investorLabel=['en'=>'Investor tools','fr'=>'Outils investisseurs','de'=>'Anlegerwerkzeuge','nl'=>'Beleggerstools'][$locale];$investorAvailable=array_filter($investorPages,static fn(string $key):bool=>$site->pageUrl($key)!==''); ?>
<?php if($investorAvailable): ?><li class="subnav"><details><summary><?= $e($investorLabel) ?></summary><ul><?php foreach($investorAvailable as $key): $destination=$site->page($key); ?><li><a href="<?= $e($site->pageUrl($key)) ?>"><?= $e($destination['title']??$key) ?></a></li><?php endforeach; ?></ul></details></li><?php endif; ?>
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
