<?php if($notice!==''): ?><p role="status" class="form-notice"><?= $e($site->label('form.'.$notice)) ?></p><?php endif; ?>
<?php
$offices=$site->contactOffices();
[$checkLabel, $checkError] = [
    'en'=>['Security check', 'Incorrect or expired answer. Please solve the new question.'],
    'fr'=>['Vérification de sécurité', 'Réponse incorrecte ou expirée. Veuillez résoudre le nouveau calcul.'],
    'de'=>['Sicherheitsfrage', 'Die Antwort ist falsch oder abgelaufen. Bitte lösen Sie die neue Aufgabe.'],
    'nl'=>['Veiligheidscontrole', 'Het antwoord is onjuist of verlopen. Los de nieuwe som op.'],
][$locale];
?>
<div class="contact-grid<?= $offices?' contact-grid-offices':'' ?>">
<?php if($offices): ?><div class="contact-form-stack"><?php endif; ?>
<?php foreach(['contact','callback'] as $kind): if(!$site->formsAvailable()||!$site->forms[$kind.'_enabled']){continue;}
[$challengeId, $question] = \Quint\Security\FormCaptcha::issue($kind, $locale);
$retry = ($captchaError ?? '') === $kind;
$old = static function (string $key, int $limit) use ($retry, $e): string {
    return $retry ? $e(substr(\Quint\Core\Http::post($key), 0, $limit * 4)) : '';
};
?>
<section class="contact-card" id="<?= $e($kind) ?>"><h2><?= $e($site->label('form.'.$kind)) ?></h2>
<form method="post" action="<?= $e(($locale==='en'?'':'/'.$locale).'/form-submit/'.$kind) ?>">
<input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
<div class="bot-field" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
<label for="<?= $e($kind) ?>-name"><?= $e($site->label('form.name')) ?></label><input class="form-control" id="<?= $e($kind) ?>-name" name="name" value="<?= $old('name', 200) ?>" required maxlength="200" autocomplete="name">
<?php if($kind==='contact'||$site->forms['callback_email']): ?><label for="<?= $e($kind) ?>-email"><?= $e($site->label('form.email')) ?></label><input class="form-control" id="<?= $e($kind) ?>-email" type="email" name="email" value="<?= $old('email', 254) ?>" <?= $kind==='contact'?'required':'' ?> maxlength="254" autocomplete="email"><?php endif; ?>
<?php if($kind==='callback'||$site->forms['contact_phone']): ?><label for="<?= $e($kind) ?>-phone"><?= $e($site->label('form.phone')) ?></label><input class="form-control" id="<?= $e($kind) ?>-phone" type="tel" name="phone" value="<?= $old('phone', 40) ?>" <?= $kind==='callback'?'required':'' ?> maxlength="40" autocomplete="tel"><?php endif; ?>
<?php if($kind==='callback'&&$site->forms['callback_country']): ?><label for="callback-country"><?= $e($site->label('form.country')) ?></label><input class="form-control" id="callback-country" name="country" value="<?= $old('country', 100) ?>" maxlength="100" autocomplete="country-name"><?php endif; ?>
<?php if($kind==='contact'): ?><label for="contact-message"><?= $e($site->label('form.message')) ?></label><textarea class="form-control" id="contact-message" name="message" rows="5" required maxlength="5000"><?= $old('message', 5000) ?></textarea><?php endif; ?>
<div class="form-privacy-notice"><p><?= $e($site->label('form.privacy-notice')) ?></p><?php if($site->pageUrl('privacy')!==''): ?><a href="<?= $e($site->pageUrl('privacy')) ?>"><?= $e($site->label('privacy')) ?></a><?php endif; ?></div>
<?php if($site->forms[$kind.'_consent']): ?><label class="consent"><input type="checkbox" name="consent" value="1" required <?= $retry && \Quint\Core\Http::post('consent')==='1'?'checked':'' ?>> <?= $e($site->label('form.consent')) ?></label><?php endif; ?>
<div class="form-captcha">
    <input type="hidden" name="captcha_id" value="<?= $e($challengeId) ?>">
    <label for="<?= $e($kind) ?>-answer"><?= $e($checkLabel) ?> <strong><?= $e($question) ?> = ?</strong></label>
    <input class="form-control" id="<?= $e($kind) ?>-answer" name="captcha_answer" type="text" inputmode="numeric" pattern="[0-9]{1,2}" maxlength="2" autocomplete="off" required <?= $retry?'aria-invalid="true" aria-describedby="captcha-error" autofocus':'' ?>>
    <?php if($retry): ?><p role="alert" id="captcha-error"><?= $e($checkError) ?></p><?php endif; ?>
</div>
<button class="btn site-dark" type="submit"><?= $e($site->label('form.submit')) ?></button></form></section>
<?php endforeach; ?>
<?php if(!$site->formsAvailable()||(!$site->forms['contact_enabled']&&!$site->forms['callback_enabled'])): ?><p class="news-empty"><?= $e($site->label('form.unavailable')) ?></p><?php endif; ?>
<?php if($offices): ?></div><?php require __DIR__.'/offices.php'; endif; ?>
</div>
