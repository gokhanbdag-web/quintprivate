<section class="inner-hero"><div class="container-xl"><h1><?= $e($page['title']) ?></h1></div></section>
<section class="site-section"><div class="container-xl"><article class="reading"><p><?= nl2br($e($page['body'])) ?></p></article>
<?php if($page['page_key']==='news-article'&&$article): ?><p class="news-meta"><?= $e($article['data']['published_at'].' UTC') ?></p><p><a href="<?= $e($article['data']['source_url']) ?>" rel="noopener noreferrer"><?= $e($article['data']['source'].' — '.$site->label('news.source')) ?></a></p><?php endif; ?>
<?php if($page['page_key']==='markets'): ?><div class="market-grid"><?php foreach(array_merge($site->markets('hero'),$site->markets('overview'),$site->markets('detail')) as $market){require __DIR__.'/chart.php';} ?></div><?php endif; ?>
<?php if($page['page_key']==='news'): $news=$site->news();require __DIR__.'/news.php';endif; ?>
<?php if($page['page_key']==='contact'): require __DIR__.'/forms.php';endif; ?>
<?php if($page['page_key']==='privacy'): foreach($site->records('legal') as $item): ?><article class="reading"><h2><?= $e($item['text']['title']) ?></h2><p><?= nl2br($e($item['text']['body'])) ?></p></article><?php endforeach;endif; ?>
</div></section>
