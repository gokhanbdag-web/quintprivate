<?php
$headings = array_column($site->group('blocks','region','home-headings'), 'text', 'key');
$calendar = $site->group('blocks','region','calendar');
$information = $site->group('blocks','region','information');
$insights = $principles = [];
foreach ($site->group('blocks','region','services') as $block) {
    if (in_array($block['key'], ['topic-4','topic-5','topic-6'], true)) {
        $principles[] = $block;
    } else {
        $insights[] = $block;
    }
}
$homeHeading = static function (string $key, bool $showEyebrow = true) use ($headings, $e): void {
    if (!isset($headings[$key])) { return; }
    $heading = $headings[$key]; ?>
    <div class="home-heading">
        <div>
            <?php if ($showEyebrow && $heading['subtitle'] !== ''): ?><p class="eyebrow"><?= $e($heading['subtitle']) ?></p><?php endif; ?>
            <h2><?= $e($heading['title']) ?></h2>
        </div>
        <?php if ($heading['body'] !== ''): ?><p><?= nl2br($e($heading['body'])) ?></p><?php endif; ?>
    </div>
<?php };
