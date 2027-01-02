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
<?php if($section==='equity-data-settings'): ?>
<section class="panel-card mt-3">
<h2>Manual equity refresh</h2>
<p>Enter one exchange-qualified listing to refresh its daily price history and supplementary profile/statistics. The API key stays on the server and is never sent to the browser.</p>
<p class="text-secondary">Public website display requires a Twelve Data business plan and the relevant exchange permissions. European markets outside the United States may require additional approval; redistribution requires a separate written agreement. Do not enable this setting until the agreement covers every market you intend to publish.</p>
<form method="post" action="<?= $e($base) ?>">
<input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
<input type="hidden" name="action" value="refresh-equity">
<label class="form-label" for="equity-symbol">Share symbol</label>
<input class="form-control mb-3" id="equity-symbol" name="symbol" type="text" maxlength="40" placeholder="EURONEXT:ACOMO" pattern="[A-Za-z0-9]+:[A-Za-z0-9._-]+" required>
<button class="btn btn-outline-primary">Refresh selected share now</button>
</form>
<?php $refreshStatus=is_string($_GET['refresh']??null)?$_GET['refresh']:''; ?>
<?php if(in_array($refreshStatus,['success','partial','continuing','disabled','failed'],true)): ?><p class="mt-3 alert alert-info">Refresh result: <?= $e($refreshStatus) ?>. View task details in <a href="/admin/automation">Automation status</a>.</p><?php endif; ?>
</section>
<?php endif; ?>
<?php if($section==='identity'): ?><section class="panel-card mt-3"><h2>Upload brand assets</h2><p>PNG, JPEG or WebP; maximum 2 MB, 3000 × 3000 pixels. A configured logo replaces the visible site name in the public header and footer. Keep the site name for accessibility and other identity settings. A wide logo (for example 800 × 200 px) with minimal transparent margins works best.</p>
<?php foreach(['logo'=>'Logo','favicon'=>'Favicon'] as $slot=>$label): ?><form method="post" enctype="multipart/form-data" action="<?= $e($base) ?>" class="mb-3"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="slot" value="<?= $e($slot) ?>"><label class="form-label" for="upload-<?= $e($slot) ?>"><?= $e($label) ?></label><input type="file" id="upload-<?= $e($slot) ?>" class="form-control mb-2" name="image" accept="image/png,image/jpeg,image/webp" required><button class="btn btn-outline-secondary" name="action" value="upload">Upload <?= $e($label) ?></button></form><?php endforeach; ?></section>
<?php elseif($section==='smtp'): ?><section class="panel-card mt-3"><h2>Send test message</h2><p>Uses saved SMTP settings and verified TLS.</p><form method="post" action="<?= $e($base) ?>"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><label class="form-label" for="recipient">Recipient</label><input class="form-control mb-3" type="email" name="recipient" id="recipient" required><button class="btn btn-outline-secondary" name="action" value="test">Send test email</button></form></section><?php endif; ?>

<?php if($section==='news-settings'): ?><section class="panel-card mt-3"><h2>News without hosting cron</h2><p>Enable visitor-triggered import and save. Successful home/news page visits run due news jobs; an unvisited site cannot trigger them. Use the manual import button in Automation status to check immediately. CLI cron remains available.</p><a class="btn btn-outline-primary" href="/admin/automation">Run news import / view status</a></section><?php endif; ?>
<?php if(in_array($section,['translation','news-settings','market-settings','smtp'],true)): ?><section class="panel-card mt-3"><h2>Automation status</h2><p>Check the task schedule, quota and error events after saving. A configured account is not proof of a working or licensed connection.</p><a class="btn btn-outline-secondary" href="/admin/automation">Open automation status</a></section><?php endif; ?>

<?php if($section==='market-settings'): ?><section class="panel-card mt-3"><h2>Free ECB reference rates</h2><p>No account, API key, subscription or separate data license purchase. Daily business-day rates directly from the European Central Bank for information only, not real-time stock indices. Source attribution is included on every chart. Enable this option to replace unmodified starter S&amp;P 500, DAX and EURO STOXX 50 placements with EUR/USD, EUR/GBP and EUR/CHF; custom records remain unchanged. Only supported EUR currency pairs show data in ECB mode.</p><form method="post" action="<?= $e($base) ?>" class="mb-3"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><button class="btn btn-primary" name="action" value="enable-ecb">Enable free ECB data</button></form><?php if($data['values']['provider']==='ecb'&&$data['values']['enabled']): ?><form method="post" action="<?= $e($base) ?>"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><button class="btn btn-outline-primary" name="action" value="refresh-ecb">Refresh ECB data now</button></form><p class="mt-2">Configure hosting Cron Jobs for unattended refreshes. See <a href="/admin/site-maintenance">Site setup &amp; migration</a>.</p><?php endif; ?><a href="https://www.ecb.europa.eu/services/using-our-site/disclaimer/html/index.en.html" rel="noopener noreferrer">ECB reuse conditions</a></section><?php endif; ?>



<?php if($section==='privacy-preferences'): ?><section class="panel-card mt-3"><h2>Cookie preference receipts</h2><p>Most recent 100 decisions. Random receipt identifier, policy version, notice hash, locale, choice and UTC timestamps. No name, email or IP stored in the receipt. Expired records are removed by scheduled maintenance.</p>
<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Created UTC</th><th>Language</th><th>Version</th><th>Preference scope</th><th>Recorded choice</th><th>Receipt</th><th>Previous receipt</th><th>Notice SHA-256</th><th>Expires UTC</th></tr></thead><tbody><?php foreach($data['receipts'] as $row): ?><tr><td><?= $e($row['created_at']) ?></td><td><?= $e($row['locale']) ?></td><td><?= (int)$row['policy_version'] ?></td><td><?= $e($row['choice_scope']) ?></td><td><?= (int)$row['external_allowed']?'Accepted':'Rejected / withdrawn' ?></td><td><code><?= $e($row['receipt_id']) ?></code></td><td><code><?= $e((string)$row['previous_receipt_id']) ?></code></td><td><code><?= $e($row['notice_sha256']) ?></code></td><td><?= $e($row['expires_at']) ?></td></tr><?php endforeach; ?></tbody></table></div></section><?php endif; ?>
