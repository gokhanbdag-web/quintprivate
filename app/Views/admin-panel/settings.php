<section class="panel-card"><form method="post" action="<?= $e($base) ?>"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="action" value="save">
<?php if($section==='translation'): ?>
<?php foreach(['enabled','provider'] as $name){$field('data['.$name.']',$data['fields'][$name],$data['values'][$name]);} ?>
<?php $provider=$data['values']['provider']; ?>
<fieldset class="locale-section" data-translation-provider="mymemory" <?= $provider==='mymemory'?'':'hidden disabled' ?>>
<legend>MyMemory (free)</legend>
<p class="text-secondary">No account, API key or card required. The free daily allowance is 5,000 characters without email or 50,000 with a valid contact email.</p>
<?php $field('data[mymemory_email]',$data['fields']['mymemory_email'],$data['values']['mymemory_email']); ?>
<p class="mb-0 small">Only permitted public RSS excerpts are sent for translation. Review <a href="https://mymemory.translated.net/terms-and-conditions" rel="noopener noreferrer">provider terms</a> before enabling. Provider limits and translation quality may vary.</p>
</fieldset>
<fieldset class="locale-section" data-translation-provider="azure" <?= $provider==='azure'?'':'hidden disabled' ?>>
<legend>Azure Translator F0</legend>
<p class="text-secondary">Requires a verified free F0 resource, region and API key. No paid fallback is permitted.</p>
<?php foreach(['resource_id','region','api_key','monthly_limit'] as $name){$field('data['.$name.']',$data['fields'][$name],$data['values'][$name]);} ?>
</fieldset>
<noscript><p class="alert alert-warning">Enable JavaScript to switch provider and edit its settings on this page.</p></noscript>
<?php else: ?>
<?php foreach($data['fields'] as $name=>$def){$field('data['.$name.']',$def,$data['values'][$name]);} ?>
<?php endif; ?>
<button class="btn btn-primary">Save settings</button></form></section>
<?php if($section==='identity'): ?><section class="panel-card mt-3"><h2>Upload brand assets</h2><p>PNG, JPEG or WebP; maximum 2 MB, 3000 × 3000 pixels.</p>
<?php foreach(['logo'=>'Logo','favicon'=>'Favicon'] as $slot=>$label): ?><form method="post" enctype="multipart/form-data" action="<?= $e($base) ?>" class="mb-3"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="slot" value="<?= $e($slot) ?>"><label class="form-label" for="upload-<?= $e($slot) ?>"><?= $e($label) ?></label><input type="file" id="upload-<?= $e($slot) ?>" class="form-control mb-2" name="image" accept="image/png,image/jpeg,image/webp" required><button class="btn btn-outline-secondary" name="action" value="upload">Upload <?= $e($label) ?></button></form><?php endforeach; ?></section>
<?php elseif($section==='smtp'): ?><section class="panel-card mt-3"><h2>Send test message</h2><p>Uses saved SMTP settings and verified TLS.</p><form method="post" action="<?= $e($base) ?>"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><label class="form-label" for="recipient">Recipient</label><input class="form-control mb-3" type="email" name="recipient" id="recipient" required><button class="btn btn-outline-secondary" name="action" value="test">Send test email</button></form></section><?php endif; ?>

<?php if(in_array($section,['translation','news-settings','market-settings','smtp'],true)): ?><section class="panel-card mt-3"><h2>Automation status</h2><p>Check the task schedule, quota and error events after saving. A configured account is not proof of a working or licensed connection.</p><a class="btn btn-outline-secondary" href="/admin/automation">Open automation status</a></section><?php endif; ?>

<?php if($section==='market-settings'): ?><section class="panel-card mt-3"><h2>Free ECB reference rates</h2><p>No account, API key, subscription or separate data license purchase. Daily business-day rates directly from the European Central Bank for information only, not real-time stock indices. Source attribution is included on every chart. Enable this option to replace unmodified starter S&amp;P 500, DAX and EURO STOXX 50 placements with EUR/USD, EUR/GBP and EUR/CHF; custom records remain unchanged. Only supported EUR currency pairs show data in ECB mode.</p><form method="post" action="<?= $e($base) ?>" class="mb-3"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><button class="btn btn-primary" name="action" value="enable-ecb">Enable free ECB data</button></form><?php if($data['values']['provider']==='ecb'&&$data['values']['enabled']): ?><form method="post" action="<?= $e($base) ?>"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><button class="btn btn-outline-primary" name="action" value="refresh-ecb">Refresh ECB data now</button></form><p class="mt-2">Configure hosting Cron Jobs for unattended refreshes. See <a href="/admin/site-maintenance">Site setup &amp; migration</a>.</p><?php endif; ?><a href="https://www.ecb.europa.eu/services/using-our-site/disclaimer/html/index.en.html" rel="noopener noreferrer">ECB reuse conditions</a></section><?php endif; ?>

<?php if($section==='european-markets'): ?><section class="panel-card mt-3"><h2>Free official display widgets</h2><p>No API key, paid plan or server cron is required. These are Cboe equity indices, not DAX, CAC 40 or FTSE 100. The provider controls data availability and delay. Attribution is retained. Enable only after reviewing the privacy notice for third-party embeds; visitors' browsers contact TradingView. ECB reference rates are displayed separately on the lower homepage.</p><a href="https://www.tradingview.com/widget/" rel="noopener noreferrer">TradingView widgets</a></section><?php endif; ?>
