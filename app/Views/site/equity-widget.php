<?php $marketLabels=\Quint\Content\EuropeanMarkets::labels($locale); ?>
<div class="equity-widget equity-widget-<?= $e($widgetKind) ?>">
<?php if($site->europeanMarkets['enabled']): ?><iframe class="equity-frame" title="<?= $e($marketLabels['equities']) ?>" src="<?= $e(\Quint\Content\EuropeanMarkets::embedUrl($widgetKind,$locale,$site->europeanMarkets)) ?>" sandbox="allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer" <?= $widgetKind==='overview'?'loading="lazy"':'' ?>></iframe><?php else: ?><p class="equity-disabled"><?= $e($marketLabels['equities']) ?></p><?php endif; ?>
<p class="equity-note"><?= $e($marketLabels['disclosure']) ?> <a href="https://www.tradingview.com/markets/indices/quotes-europe/" target="_blank" rel="noopener noreferrer"><?= $e($marketLabels['external']) ?></a></p>
</div>
