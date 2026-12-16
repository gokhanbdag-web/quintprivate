<?php if($page['page_key']==='news-article'&&$article): ?>
<section class="article-shell"><div class="container-xl"><article class="article-paper">
<header class="article-heading">
<?php if($site->pageUrl('news')!==''): ?><a class="article-back" href="<?= $e($site->pageUrl('news')) ?>"><?= $e($site->label('news.title')) ?></a><?php endif; ?>
<p class="eyebrow"><?= $e($article['data']['source']) ?></p>
<h1><?= $e(\Quint\Automation\NewsQuality::headline($page['title'])) ?></h1>
<?php if(mb_strlen($page['title'],'UTF-8')>110): ?><p class="article-original-title"><?= $e($page['title']) ?></p><?php endif; ?>
<time class="news-meta" datetime="<?= $e(str_replace(' ','T',$article['data']['published_at']).'Z') ?>"><?= $e($article['data']['published_at'].' UTC') ?></time>
</header>
<div class="article-body"><p><?= nl2br($e($page['body'])) ?></p></div>
<?php if(!empty($article['data']['imported_excerpt'])): ?><p class="small text-secondary"><?= $e(\Quint\Automation\SourceLicense::notice($locale)) ?></p><?php if(!empty($article['data']['publisher_notice'])): ?><p class="small text-secondary"><?= nl2br($e($article['data']['publisher_notice'])) ?></p><?php endif; ?><?php endif; ?>
<footer class="article-source"><a href="<?= $e($article['data']['source_url']) ?>" rel="noopener noreferrer"><?= $e($article['data']['source'].' — '.$site->label('news.source')) ?> <span aria-hidden="true">↗</span></a></footer>
</article></div></section>
<?php else: ?>
<section class="inner-hero<?= $page['page_key']==='news'?' news-index-heading':'' ?>"><div class="container-xl"><h1><?= $e($page['title']) ?></h1></div></section>
<section class="site-section"><div class="container-xl"><article class="reading"><p><?= nl2br($e($page['body'])) ?></p></article>
<?php if($page['page_key']==='markets'): ?><?php $widgetKind='overview';require __DIR__.'/equity-widget.php'; ?><?php endif; ?>
<?php if($page['page_key']==='news'): $news=$site->news();require __DIR__.'/news.php';endif; ?>
<?php if($page['page_key']==='contact'): require __DIR__.'/forms.php';endif; ?>
<?php if($page['page_key']==='privacy'): foreach($site->records('legal') as $item): ?><article class="reading"><h2><?= $e($item['text']['title']) ?></h2><p><?= nl2br($e($item['text']['body'])) ?></p></article><?php endforeach;endif; ?>
</div></section>

<?php endif; ?>
