<?php if($notice!==''): ?><p role="status" class="form-notice"><?= $e($site->label('form.'.$notice)) ?></p><?php endif; ?>
<?php $offices=$site->records('offices'); ?>
<div class="contact-grid<?= $offices?' contact-grid-offices':'' ?>">
<?php if($offices): ?><div class="contact-form-stack"><?php endif; ?>
<?php foreach(['contact','callback'] as $kind): if(!$site->formsAvailable()||!$site->forms[$kind.'_enabled']){continue;} ?>
<section class="contact-card" id="<?= $e($kind) ?>"><h2><?= $e($site->label('form.'.$kind)) ?></h2>
<form method="post" action="<?= $e(($locale==='en'?'':'/'.$locale).'/form-submit/'.$kind) ?>">
<input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
<div class="bot-field" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
<label for="<?= $e($kind) ?>-name"><?= $e($site->label('form.name')) ?></label><input class="form-control" id="<?= $e($kind) ?>-name" name="name" required maxlength="200" autocomplete="name">
<?php if($kind==='contact'||$site->forms['callback_email']): ?><label for="<?= $e($kind) ?>-email"><?= $e($site->label('form.email')) ?></label><input class="form-control" id="<?= $e($kind) ?>-email" type="email" name="email" <?= $kind==='contact'?'required':'' ?> maxlength="254" autocomplete="email"><?php endif; ?>
<?php if($kind==='callback'||$site->forms['contact_phone']): ?><label for="<?= $e($kind) ?>-phone"><?= $e($site->label('form.phone')) ?></label><input class="form-control" id="<?= $e($kind) ?>-phone" type="tel" name="phone" <?= $kind==='callback'?'required':'' ?> maxlength="40" autocomplete="tel"><?php endif; ?>
<?php if($kind==='callback'&&$site->forms['callback_country']): ?><label for="callback-country"><?= $e($site->label('form.country')) ?></label><input class="form-control" id="callback-country" name="country" maxlength="100" autocomplete="country-name"><?php endif; ?>
<?php if($kind==='contact'): ?><label for="contact-message"><?= $e($site->label('form.message')) ?></label><textarea class="form-control" id="contact-message" name="message" rows="5" required maxlength="5000"></textarea><?php endif; ?>
<div class="form-privacy-notice"><p><?= $e($site->label('form.privacy-notice')) ?></p><?php if($site->pageUrl('privacy')!==''): ?><a href="<?= $e($site->pageUrl('privacy')) ?>"><?= $e($site->label('privacy')) ?></a><?php endif; ?></div>
<?php if($site->forms[$kind.'_consent']): ?><label class="consent"><input type="checkbox" name="consent" value="1" required> <?= $e($site->label('form.consent')) ?></label><?php endif; ?>
<button class="btn site-dark" type="submit"><?= $e($site->label('form.submit')) ?></button></form></section>
<?php endforeach; ?>
<?php if(!$site->formsAvailable()||(!$site->forms['contact_enabled']&&!$site->forms['callback_enabled'])): ?><p class="news-empty"><?= $e($site->label('form.unavailable')) ?></p><?php endif; ?>
<?php if($offices): ?></div><?php require __DIR__.'/offices.php'; endif; ?>
</div>
