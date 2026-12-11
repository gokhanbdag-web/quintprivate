<?php $quote=$market['quote']; ?>
<div class="market-chart">
<div class="chart-head"><div><span class="chart-symbol"><?= $e($market['data']['symbol']) ?></span><h3><?= $e($market['text']['title']) ?></h3></div>
<?php if($quote): ?><div class="quote"><?= $e(number_format((float)$quote['price'],2,'.',' ')) ?> <small><?= $e($quote['currency']) ?></small><?php if($quote['change_percent']!==null): ?><span><?= $e(number_format((float)$quote['change_percent'],2)) ?>%</span><?php endif; ?></div><?php endif; ?></div>
<?php if($quote): $values=$quote['values'];$min=min($values);$max=max($values);$range=$max-$min;$series=json_decode($quote['series_json'],true);$start=$series[0]['time'];$duration=max(1,$series[count($series)-1]['time']-$start);$points=[];foreach($values as $i=>$v){$points[]=round(12+(($series[$i]['time']-$start)/$duration)*296,2).','.round($range>0?112-($v-$min)/$range*94:65,2);} ?>
<svg class="plot" viewBox="0 0 320 130" role="img" aria-label="<?= $e($market['text']['title'].' — '.$site->label('history')) ?>"><path class="gridlines" d="M12 18H308 M12 49H308 M12 80H308 M12 112H308"/><polyline class="price-line" points="<?= $e(implode(' ',$points)) ?>"/></svg>
<p class="market-source"><a href="<?= $e($quote['source_url']) ?>" rel="noopener noreferrer"><?= $e($quote['source_name']) ?></a> · <time datetime="<?= $e(str_replace(' ','T',$quote['observed_at']).'Z') ?>"><?= $e($quote['observed_at']) ?> UTC</time></p>
<?php else: ?><div class="chart-empty"><span class="empty-icon" aria-hidden="true">—</span><p><?= $e($site->label('market.unavailable')) ?></p></div><?php endif; ?>
</div>
