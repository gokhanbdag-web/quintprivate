<?php $marketLabels=\Quint\Content\EuropeanMarkets::labels($locale);$stocks=$widgetKind==='ticker'?\Quint\Content\EuropeanMarkets::tickerStocks($site):null; ?>
<div class="equity-widget equity-widget-<?= $e($widgetKind) ?>">
<?php if($site->europeanMarkets['enabled']&&($stocks===null||$stocks)): ?>
<?php if($widgetKind==='ticker'): ?><div class="equity-ticker-scroll" tabindex="0" role="region" aria-label="<?= $e($marketLabels['equities']) ?>"><?php endif; ?>
<div class="equity-consent-placeholder"><button type="button" data-privacy-open><?= $e($site->label('form.privacy-external')) ?></button></div>
<iframe class="equity-frame" width="100%" height="<?= $widgetKind==='hero'?330:($widgetKind==='ticker'?62:580) ?>" title="<?= $e($marketLabels['equities']) ?>" data-privacy-src="<?= $e(\Quint\Content\EuropeanMarkets::embedUrl($widgetKind,$locale,$site->europeanMarkets,$stocks)) ?>" sandbox="allow-scripts allow-same-origin" referrerpolicy="no-referrer" <?= $widgetKind==='overview'?'loading="lazy"':'' ?> hidden></iframe>
<?php if($widgetKind==='ticker'): ?></div><p class="market-data-disclosure"><?= $e($site->label('form.privacy-market-delay')) ?></p><?php endif; ?>
<?php else: ?><p class="equity-disabled"><?= $e($marketLabels['equities']) ?></p><?php endif; ?>
</div>
