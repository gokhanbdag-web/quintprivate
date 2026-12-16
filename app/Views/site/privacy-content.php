<?php $sections=$site->records('legal'); ?>
<div class="privacy-reading-grid">
<?php if($sections): ?><nav class="privacy-index" aria-label="<?= $e($page['title']) ?>"><strong><?= $e($page['title']) ?></strong><?php foreach($sections as $item): ?><a href="#privacy-<?= $e($item['key']) ?>"><?= $e($item['text']['title']) ?></a><?php endforeach; ?></nav><?php endif; ?>
<div class="privacy-reading">
<article class="privacy-paper"><p><?= nl2br($e($page['body'])) ?></p><?php if($site->identity['email']!==''): ?><p><a href="mailto:<?= $e($site->identity['email']) ?>"><?= $e($site->identity['email']) ?></a></p><?php endif; ?><p><?= $e($site->label('form.privacy-preferences')) ?> · <button class="privacy-inline" type="button" data-privacy-open><?= $e($site->label('form.privacy-preferences')) ?></button></p></article>
<?php foreach($sections as $item): ?><article class="privacy-paper" id="privacy-<?= $e($item['key']) ?>"><h2><?= $e($item['text']['title']) ?></h2><p><?= nl2br($e($item['text']['body'])) ?></p><?php if($item['text']['url']!==''): ?><a href="<?= $e($item['text']['url']) ?>"><?= $e($item['text']['title']) ?></a><?php endif; ?></article><?php endforeach; ?>
</div></div>
