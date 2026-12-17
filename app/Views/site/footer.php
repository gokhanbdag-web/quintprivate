<footer class="site-footer">
    <div class="container-xl footer-grid">
        <div>
            <?php require __DIR__.'/brand.php'; ?>
            <?php foreach ($site->records('footer') as $item): ?>
                <h3><?= $e($item['text']['title']) ?></h3>
                <p><?= nl2br($e($item['text']['body'])) ?></p>
                <?php if ($item['text']['url'] !== ''): ?><a href="<?= $e($item['text']['url']) ?>"><?= $e($item['text']['title']) ?></a><?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php if ($isHome): ?>
            <nav aria-label="<?= $e($site->label('home.explore')) ?>">
                <h3><?= $e($site->label('home.explore')) ?></h3>
                <ul>
                    <?php foreach (['markets'=>'market.title','news'=>'news.title','about'=>'home.approach'] as $destination=>$label): ?>
                        <?php if ($homeLinks[$destination] !== ''): ?><li><a href="<?= $e($homeLinks[$destination]) ?>"><?= $e($site->label($label)) ?></a></li><?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </nav>
        <?php endif; ?>
        <nav aria-label="<?= $e($site->label('navigation')) ?>">
            <?php if ($isHome): ?><h3><?= $e($site->label('home.information')) ?></h3><?php endif; ?>
            <ul><?php $renderMenu($site->group('menus','location','footer')); ?></ul>
        </nav>
    </div>
    <div class="container-xl footer-bottom">
        <?= $e($site->label('risk')) ?>
        <?php if ($site->label('form.privacy-preferences') !== ''): ?><button class="privacy-footer" type="button" data-privacy-open><?= $e($site->label('form.privacy-preferences')) ?></button><?php endif; ?>
    </div>
</footer>
