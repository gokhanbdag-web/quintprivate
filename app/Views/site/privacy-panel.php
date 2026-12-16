<?php $pl=static fn(string $key):string=>$site->label('form.privacy-'.$key); ?>
<?php if($pl('title')!==''&&$site->pageUrl('privacy')!==''): ?>
<aside class="privacy-panel" id="privacy-panel" aria-labelledby="privacy-title" data-policy-version="<?= $e((string)$privacyVersion) ?>" data-csrf="<?= $e($csrf) ?>" data-locale="<?= $e($locale) ?>" data-error="<?= $e($pl('save-error')) ?>" hidden>
<div class="privacy-panel-copy"><p class="eyebrow"><?= $e($site->identity['brand']) ?></p><h2 id="privacy-title"><?= $e($pl('title')) ?></h2><p><?= $e($pl('intro')) ?></p><a href="<?= $e($site->pageUrl('privacy')) ?>"><?= $e($site->label('privacy')) ?></a></div>
<div class="privacy-actions"><button type="button" data-privacy-choice="reject"><?= $e($pl('reject')) ?></button><button type="button" data-privacy-open><?= $e($pl('preferences')) ?></button><button type="button" data-privacy-choice="accept"><?= $e($pl('accept')) ?></button></div>
<p role="status" class="privacy-save-error" id="privacy-save-error" hidden></p></aside>
<dialog class="privacy-dialog" id="privacy-dialog" aria-labelledby="privacy-dialog-title">
<h2 id="privacy-dialog-title"><?= $e($pl('preferences')) ?></h2>
<p><?= $e($pl('intro')) ?></p><div class="privacy-option"><strong><?= $e($pl('necessary')) ?></strong></div>
<label class="privacy-option"><span><strong><?= $e($pl('external')) ?></strong><small><?= $e($pl('external-info')) ?></small></span><input type="checkbox" id="privacy-external"></label>
<div class="privacy-actions"><button type="button" data-privacy-close><?= $e($pl('close')) ?></button><button type="button" data-privacy-save><?= $e($pl('save')) ?></button></div>
</dialog>
<?php endif; ?>
