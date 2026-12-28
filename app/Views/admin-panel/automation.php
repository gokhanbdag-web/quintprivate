<div class="dashboard-cards mb-3">
<?php $newsQuota=$data['news_quota']; ?>
<div class="panel-card metric"><span>Stored RSS articles today (UTC)</span><strong><?= (int)$newsQuota['used'] ?></strong><small>Deleted: <?= (int)$newsQuota['deleted'] ?> · No article limit</small></div>
<div class="panel-card metric"><span>Pending translation drafts</span><strong><?= $newsQuota['pending']===null?'Unavailable':(int)$newsQuota['pending'] ?></strong><small>Resume on the next run when translation capacity is available.</small></div>
<div class="panel-card metric"><span>Reserved translation bytes <?= $data['translation_provider']==='mymemory'?'today (UTC)':'this month (UTC)' ?></span><strong><?= number_format($data['usage']) ?></strong><small>Configured cap: <?= number_format((int)$data['quota']) ?></small></div>
<?php foreach($data['notifications'] as $row): ?><div class="panel-card metric"><span>SMTP queue: <?= $e($row['status']) ?></span><strong><?= (int)$row['total'] ?></strong></div><?php endforeach; ?>
</div>
<section class="panel-card mb-3"><h2>News import</h2>
<p>Visitor-triggered news import: <strong><?= $data['news_settings']['visitor_scheduler']?'Enabled':'Disabled' ?></strong>. When enabled, successful home and news page visits can run due news imports without cron. No visits means no automatic web run. CLI cron remains supported.</p>
<p>Last successful run (UTC): <?= $e((string)($data['last_news_success']?:'Not run')) ?>.</p>
<?php if($data['news_run_notice']):
$notice=$data['news_run_notice'];$result=$notice['status'];
$errors=[
    'no_sources'=>'No enabled RSS source has confirmed publication rights.',
    'feed_failed'=>'No RSS feed could be read. Check RSS sources.',
    'translation_disabled'=>'Translation is disabled. Check translation settings.',
    'mymemory_response_failed'=>'MyMemory did not return a usable translation.',
    'rate_limit'=>'The translation service is limiting requests. Try again later.',
    'provider_timeout'=>'The translation service timed out.',
    'transport'=>'The translation service request failed.',
    'translation_incomplete'=>'The translation service returned incomplete text.',
    'f0_not_verified'=>'Azure F0 verification failed.',
    'f0_verification_unconfigured'=>'Azure F0 verification is not configured.'
];
$messages=[
    'success'=>'News import finished. Check News articles and pending translation drafts.',
    'continuing'=>'Progress saved. Keep this page open to continue automatically.',
    'time_limit'=>'Time limit reached without translation progress. Check RSS sources and retry manually.',
    'partial'=>'Scan finished with RSS errors. Check RSS sources for details.',
    'quota'=>'Translation capacity reached. Pending drafts will resume on a run after capacity returns.',
    'failed'=>$errors[$notice['reason']??'']??'News import stopped. Check the latest automation events.',
    'disabled'=>'Enable automatic news in News automation settings first.',
    'busy'=>'Another news import is already running.'
]; ?>
<p role="status" class="alert <?= $result==='success'?'alert-success':($result==='continuing'?'alert-info':'alert-warning') ?>"><?= $e($messages[$result]??'News import did not run.') ?> New imports this request: <?= (int)$notice['count'] ?>.</p>
<?php if($result==='continuing'): ?><button type="button" hidden class="btn btn-outline-secondary mb-2" data-stop-news>Stop automatic continuation</button><?php endif; ?>
<?php endif; ?>
<form method="post" action="/admin/automation"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><button class="btn btn-primary" name="action" value="run-news" data-run-news>Run News Import Now</button> <a class="btn btn-outline-secondary" href="/admin/news-settings">News automation settings</a></form>
<?php if($data['news_review_count']!==null): ?><p role="status">Moved <?= (int)$data['news_review_count'] ?> incomplete imported articles to draft for review. No records deleted.</p><?php endif; ?>
<form method="post" action="/admin/automation" class="mt-2"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><button class="btn btn-outline-secondary" name="action" value="review-news">Review incomplete imported news</button> <a href="/admin/news">News articles</a></form>
<p class="small text-secondary mt-2 mb-0">Manual runs have no cooldown or article cap. The shared job lock prevents overlap. Translation quotas remain enforced; incomplete translations are kept as disabled drafts and resumed automatically. Auto-publication requires all four languages and valid source permission.</p>
</section>
<section class="panel-card mb-3"><h2>Recent news runs</h2><div class="table-responsive"><table class="table"><thead><tr><th>Started UTC</th><th>Finished UTC</th><th>Result</th></tr></thead><tbody><?php foreach($data['news_runs'] as $run): ?><tr><td><?= $e($run['started_at']) ?></td><td><?= $e((string)($run['finished_at']??'—')) ?></td><td><?= $e($run['status']) ?></td></tr><?php endforeach; ?><?php if(!$data['news_runs']): ?><tr><td colspan="3">No news runs recorded.</td></tr><?php endif; ?></tbody></table></div></section>
<section class="panel-card mb-3"><h2>Scheduled tasks</h2><p>Updated by CLI cron and the news runner. Non-news scheduled jobs still require CLI cron. Provider access is not implied by an enabled setting.</p><div class="table-responsive"><table class="table"><thead><tr><th>Task</th><th>Enabled</th><th>Interval (s)</th><th>Next run UTC</th><th>Last result</th></tr></thead><tbody><?php foreach($data['jobs'] as $row): ?><tr><td><?= $e($row['job_key']) ?></td><td><?= $row['enabled']?'Yes':'No' ?></td><td><?= (int)$row['interval_seconds'] ?></td><td><?= $e($row['next_run']) ?></td><td><?= $e((string)($row['last_status']??'Not run')) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<section class="panel-card"><h2>Latest automation events</h2><div class="table-responsive"><table class="table"><thead><tr><th>UTC time</th><th>Component</th><th>Event</th></tr></thead><tbody><?php foreach($data['events'] as $row): ?><tr><td><?= $e($row['created_at']) ?></td><td><?= $e($row['component']) ?></td><td><?= $e($row['event_code']) ?></td></tr><?php endforeach; ?><?php if(!$data['events']): ?><tr><td colspan="3">No recorded events.</td></tr><?php endif; ?></tbody></table></div></section>

