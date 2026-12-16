<?php if(!$news): ?><div class="news-empty"><?= $e($site->label('news.unavailable')) ?></div><?php else: ?><div class="news-grid"><?php foreach($news as $item): $url=\Quint\Core\Locale::url($locale,'news/'.$item['text']['slug']); ?><article class="news-card">
<div class="news-card-meta"><span><?= $e($item['data']['source']) ?></span><time datetime="<?= $e(str_replace(' ','T',$item['data']['published_at']).'Z') ?>"><?= $e(substr($item['data']['published_at'],0,10)) ?></time></div>
<h3><a href="<?= $e($url) ?>" title="<?= $e($item['text']['title']) ?>"><?= $e(\Quint\Automation\NewsQuality::headline($item['text']['title'])) ?></a></h3>
<p><?= $e(\Quint\Automation\NewsQuality::excerpt($item['text']['body'])) ?></p>
<?php if(!empty($item['data']['imported_excerpt'])): ?><p class="small text-secondary"><?= $e(\Quint\Automation\SourceLicense::notice($locale)) ?></p><?php endif; ?>
<div class="news-card-footer"><a href="<?= $e($url) ?>"><?= $e((['en'=>'Read article','fr'=>'Lire l’article','de'=>'Artikel lesen','nl'=>'Artikel lezen'][$locale]??'Read article')) ?> <span aria-hidden="true">→</span></a><a href="<?= $e($item['data']['source_url']) ?>" rel="noopener noreferrer"><?= $e($site->label('news.source')) ?></a></div>
</article><?php endforeach; ?></div><?php endif; ?>
