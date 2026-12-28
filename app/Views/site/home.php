<?php
$hero = $site->group('blocks','region','hero')[0]['text'] ?? null;
$title = ($hero['title'] ?? '') !== '' ? $hero['title'] : $page['title'];
$accent = $site->label('home.highlight');
$split = $accent !== '' && str_ends_with($title, ' '.$accent);
$marketLabels = \Quint\Content\EuropeanMarkets::labels($locale);
?>
<section class="hero">
    <div class="container-xl hero-grid">
        <div class="hero-copy">
            <?php if (!empty($hero['subtitle'])): ?><p class="eyebrow"><?= $e($hero['subtitle']) ?></p><?php endif; ?>
            <h1><?php if ($split): ?><?= $e(substr($title, 0, -strlen($accent))) ?><em><?= $e($accent) ?></em><?php else: ?><?= $e($title) ?><?php endif; ?></h1>
            <p class="hero-intro"><?= nl2br($e($hero['body'] ?? $page['body'])) ?></p>
            <div class="home-actions">
                <?php if (!empty($hero['button']) && !empty($hero['url'])): ?>
                    <a class="btn site-gold" href="<?= $e($hero['url']) ?>"><?= $e($hero['button']) ?> <span aria-hidden="true">↗</span></a>
                <?php endif; ?>
                <?php if ($homeLinks['about'] !== '' && $site->label('home.approach') !== ''): ?>
                    <a class="btn home-secondary" href="<?= $e($homeLinks['about']) ?>"><?= $e($site->label('home.approach')) ?></a>
                <?php endif; ?>
            </div>
        </div>
        <figure class="hero-art">
            <img src="/assets/home/district.svg" width="620" height="460" fetchpriority="high" alt="">
            <figcaption><span><?= $e($site->label('home.global')) ?></span><span><?= $e($site->label('home.art')) ?></span></figcaption>
        </figure>
    </div>
</section>
<section class="market-strip" aria-label="<?= $e($marketLabels['equities']) ?>">
    <?php $widgetKind='ticker'; require __DIR__.'/equity-widget.php'; ?>
</section>

<?php if ($insights): ?>
<section class="site-section home-insights" id="insights">
    <div class="container-xl">
        <?php $homeHeading('insights-intro'); ?>
        <div class="service-grid">
            <?php
            $topicImages = ['topic-1'=>'equities', 'topic-2'=>'technology', 'topic-3'=>'policy'];
            $topicLinks = ['topic-1'=>$homeLinks['markets'], 'topic-2'=>$homeLinks['news'], 'topic-3'=>$calendar ? '#calendar' : ''];
            foreach ($insights as $item):
                $copy = $item['text'];
                $image = $topicImages[$item['key']] ?? '';
                $target = $copy['url'] ?: ($topicLinks[$item['key']] ?? '');
            ?>
                <article class="service-card">
                    <?php if ($image !== ''): ?><img src="/assets/home/<?= $e($image) ?>.svg" width="360" height="210" loading="lazy" alt=""><?php endif; ?>
                    <div class="insight-copy">
                        <?php if ($copy['subtitle'] !== ''): ?><span><?= $e($copy['subtitle']) ?></span><?php endif; ?>
                        <h3><?= $e($copy['title']) ?></h3>
                        <p><?= nl2br($e($copy['body'])) ?></p>
                        <?php if ($target !== '' && $copy['button'] !== ''): ?><a href="<?= $e($target) ?>"><?= $e($copy['button']) ?> <span aria-hidden="true">↗</span></a><?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($calendar): ?>
<section class="site-section home-calendar" id="calendar">
    <div class="container-xl">
        <?php $homeHeading('calendar-intro'); ?>
        <div class="calendar-list">
            <?php foreach ($calendar as $item): $copy = $item['text']; ?>
                <div class="calendar-row">
                    <span><?= $e($copy['subtitle']) ?></span>
                    <div><strong><?= $e($copy['title']) ?></strong><small><?= $e($copy['body']) ?></small></div>
                    <?php if ($copy['url'] !== ''): ?>
                        <a href="<?= $e($copy['url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= $e($copy['title'].' — '.$copy['button']) ?>"><?= $e($copy['button'] ?: $copy['title']) ?> ↗</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <p><?= $e($site->label('home.dates')) ?></p>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($principles): ?>
<section class="site-section home-principles">
    <div class="container-xl">
        <?php $homeHeading('principles-intro'); ?>
        <div class="service-grid">
            <?php foreach ($principles as $i=>$item): $copy = $item['text']; ?>
                <article class="service-card">
                    <span class="service-number"><?= $e(sprintf('%02d', $i+1)) ?></span>
                    <h3><?= $e($copy['title']) ?></h3>
                    <p><?= nl2br($e($copy['body'])) ?></p>
                    <?php if ($copy['url'] !== '' && $copy['button'] !== ''): ?><a href="<?= $e($copy['url']) ?>"><?= $e($copy['button']) ?></a><?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="site-section market-overview">
    <div class="container-xl">
        <?php if ($site->europeanMarkets['enabled']): ?>
            <div class="market-feature">
                <div>
                    <p class="eyebrow"><?= $e($site->label('market.eyebrow')) ?></p>
                    <h2><?= $e($marketLabels['equities']) ?></h2>
                    <?php if ($homeLinks['markets'] !== ''): ?><a class="section-link" href="<?= $e($homeLinks['markets']) ?>"><?= $e($site->label('market.more')) ?> ↗</a><?php endif; ?>
                </div>
                <div class="market-index"><?php $widgetKind='hero'; require __DIR__.'/equity-widget.php'; ?></div>
            </div>
        <?php endif; ?>
        <h2><?= $e($marketLabels['fx']) ?></h2>
        <div class="market-grid">
            <?php
            $fx = array_filter($site->markets('overview'), static fn(array $r): bool => $r['data']['kind'] === 'currency');
            foreach ($fx as $market) { require __DIR__.'/chart.php'; }
            if (!$fx): ?><div class="chart-empty"><p><?= $e($site->label('market.unavailable')) ?></p></div><?php endif; ?>
        </div>
        <?php if (!$site->europeanMarkets['enabled'] && $homeLinks['markets'] !== ''): ?><a class="section-link" href="<?= $e($homeLinks['markets']) ?>"><?= $e($site->label('market.more')) ?> ↗</a><?php endif; ?>
    </div>
</section>
<section class="site-section home-news">
    <div class="container-xl">
        <p class="eyebrow"><?= $e($site->label('news.eyebrow')) ?></p>
        <h2><?= $e($site->label('news.title')) ?></h2>
        <?php $news=array_slice($site->news(),0,3); require __DIR__.'/news.php'; ?>
        <?php if ($homeLinks['news'] !== ''): ?><a class="section-link" href="<?= $e($homeLinks['news']) ?>"><?= $e($site->label('news.more')) ?> ↗</a><?php endif; ?>
    </div>
</section>
<?php if ($information): ?>
<section class="site-section home-info" id="information">
    <div class="container-xl">
        <?php $homeHeading('information-intro', false); ?>
        <div class="information-grid">
            <?php
            $infoLinks = ['info-contact'=>$homeLinks['contact'], 'info-scope'=>$homeLinks['about'], 'info-privacy'=>$homeLinks['privacy']];
            foreach ($information as $item):
                $copy = $item['text'];
                $target = $copy['url'] ?: ($infoLinks[$item['key']] ?? '');
            ?>
                <article>
                    <h3><?php if ($target !== ''): ?><a href="<?= $e($target) ?>"><?= $e($copy['title']) ?> ↗</a><?php else: ?><?= $e($copy['title']) ?><?php endif; ?></h3>
                    <p><?= nl2br($e($copy['body'])) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
<?php foreach (array_merge($site->group('blocks','region','callback'),$site->group('blocks','region','custom')) as $item): $copy=$item['text']; ?>
    <section class="site-section callout">
        <div class="container-xl">
            <div><h2><?= $e($copy['title']) ?></h2><p><?= nl2br($e($copy['body'])) ?></p></div>
            <?php if ($copy['button'] !== '' && $copy['url'] !== ''): ?><a class="btn site-dark" href="<?= $e($copy['url']) ?>"><?= $e($copy['button']) ?> ↗</a><?php endif; ?>
        </div>
    </section>
<?php endforeach; ?>
