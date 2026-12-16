<aside class="contact-offices">
<?php if($site->label('form.offices')!==''): ?><h2 class="offices-heading"><?= $e($site->label('form.offices')) ?></h2><?php endif; ?>
<?php foreach($offices as $office): ?>
<section class="office-entry">
<h3><?= $e($office['text']['title']) ?></h3>
<?php if($office['data']['address']!==''): ?><div class="office-detail"><svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg><address><?= nl2br($e($office['data']['address'])) ?></address></div><?php endif; ?>
<?php foreach($office['data']['phones'] as $phone): $dial=\Quint\Content\OfficePhone::dial($phone); ?>
<div class="office-detail"><svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H5a2 2 0 0 0-2 2c0 9 7 16 16 16a2 2 0 0 0 2-2v-3l-5-2-2 2a14 14 0 0 1-6-6l2-2-2-5Z"/></svg><?php if($dial!==''): ?><a href="tel:<?= $e($dial) ?>"><?= $e($phone) ?></a><?php else: ?><span><?= $e($phone) ?></span><?php endif; ?></div>
<?php endforeach; ?>
</section>
<?php endforeach; ?>
</aside>
