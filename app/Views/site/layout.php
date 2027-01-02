<!doctype html>
<html lang="<?= $e($language) ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $e($page['seo_title']?:$page['title']) ?></title>
<meta name="description" content="<?= $e($page['seo_description']) ?>">
<meta name="robots" content="<?= $seo->indexable?'index, follow':'noindex, nofollow' ?>">
<?php if($seo->base!==''): ?><link rel="canonical" href="<?= $e($seo->absolute(\Quint\Core\Locale::url($locale,$page['slug']))) ?>"><?php endif; ?>
<?php foreach($alternatives as $alt): ?><link rel="alternate" hreflang="<?= $e(\Quint\Core\Locale::HTML[$alt['locale']]) ?>" href="<?= $e($seo->absolute(\Quint\Core\Locale::url($alt['locale'],$alt['slug']))) ?>">
<?php if($alt['locale']==='en'): ?><link rel="alternate" hreflang="x-default" href="<?= $e($seo->absolute(\Quint\Core\Locale::url('en',$alt['slug']))) ?>"><?php endif; endforeach; ?>
<meta property="og:type" content="website"><meta property="og:title" content="<?= $e($page['seo_title']?:$page['title']) ?>"><meta property="og:description" content="<?= $e($page['seo_description']) ?>">
<?php if($seo->base!==''): ?><meta property="og:url" content="<?= $e($seo->absolute(\Quint\Core\Locale::url($locale,$page['slug']))) ?>"><?php endif; ?>
<?php if($site->seo['default_image']!==''): ?><meta property="og:image" content="<?= $e(strpos($site->seo['default_image'],'/')===0?$seo->absolute($site->seo['default_image']):$site->seo['default_image']) ?>"><?php endif; ?>
<?php if($site->asset('favicon')!==''): ?><link rel="icon" href="<?= $e($site->asset('favicon')) ?>"><?php endif; ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
<link rel="stylesheet" href="<?= $e(\Quint\Core\AssetVersion::url('/assets/css/site.css')) ?>"><link rel="stylesheet" href="/theme.css">
<?php $isHome = $page['page_key'] === 'home'; if ($isHome): ?>
<link rel="stylesheet" href="<?= $e(\Quint\Core\AssetVersion::url('/assets/css/home.css')) ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?= $e(\Quint\Core\AssetVersion::url('/assets/css/header.css')) ?>">
<link rel="stylesheet" href="<?= $e(\Quint\Core\AssetVersion::url('/assets/css/public.css')) ?>"><link rel="stylesheet" href="<?= $e(\Quint\Core\AssetVersion::url('/assets/css/investor.css')) ?>">
<script src="<?= $e(\Quint\Core\AssetVersion::url('/assets/js/site.js')) ?>" defer></script><script src="<?= $e(\Quint\Core\AssetVersion::url('/assets/js/investor-tools.js')) ?>" defer></script><script src="<?= $e(\Quint\Core\AssetVersion::url('/assets/js/equity-chart.js')) ?>" defer></script></head>
<body class="quint-site<?= strtolower($site->appearance['navy']) === '#101d30' ? ' site-default-navy' : '' ?><?= $site->appearance['body_font'] === 'sans' ? ' site-sans' : '' ?>"><a class="skip-site" href="#main"><?= $e($site->label('skip')) ?></a>
<?php
$homeLinks = [];
foreach (['markets', 'news', 'about', 'contact', 'privacy'] as $destination) {
    $homeLinks[$destination] = $site->pageUrl($destination);
}
if ($isHome) { require __DIR__.'/home-data.php'; } ?>
<?php require __DIR__.'/header.php'; ?>
<main id="main">
<?php if($page['page_key']==='home'){require __DIR__.'/home.php';}else{require __DIR__.'/page.php';} ?>
</main>
<?php require __DIR__.'/exchange-logos.php'; ?>
<?php require __DIR__.'/footer.php'; ?>
<?php require __DIR__.'/back-to-top.php'; ?>
<?php $privacyVersion=$site->privacyPreferences['version'];require __DIR__.'/privacy-panel.php'; ?>
</body></html>
