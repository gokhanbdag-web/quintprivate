<?php
[$heading,$search,$venues,$apply,$empty,$prev,$next,$reset,$quote,$hint,$profileLabel]=[
'en'=>['European shares','Company or ticker','All markets','Search','No matching shares','Previous','Next','Reset','Chart','Select a company to put it first in the chart.','Company profile'],
'fr'=>['Actions européennes','Société ou symbole','Tous les marchés','Rechercher','Aucune action trouvée','Précédent','Suivant','Réinitialiser','Graphique','Sélectionnez une société pour afficher son cours en premier.','Profil de la société'],
'de'=>['Europäische Aktien','Unternehmen oder Kürzel','Alle Märkte','Suchen','Keine Treffer','Zurück','Weiter','Zurücksetzen','Chart','Wählen Sie ein Unternehmen, um seinen Kurs zuerst anzuzeigen.','Unternehmensprofil'],
'nl'=>['Europese aandelen','Bedrijf of symbool','Alle markten','Zoeken','Geen aandelen gevonden','Vorige','Volgende','Herstellen','Grafiek','Kies een bedrijf om de koers als eerste te bekijken.','Bedrijfsprofiel']
][$locale];
$book=json_decode((string)file_get_contents(dirname(__DIR__,3).'/database/european-shares.json'),true,512,JSON_THROW_ON_ERROR);
$param=static fn(string $k):string=>is_string($_GET[$k]??null)?trim(mb_substr($_GET[$k],0,100,'UTF-8')):'';
$q=$param('q');$venue=$param('venue');if(!isset($book[$venue])){$venue='';}
$matches=[];
foreach($book as $city=>$group){
    if($venue!==''&&$venue!==$city){continue;}
    foreach($group['stocks'] as $ticker=>$name){
        $symbol=$group['exchange'].':'.$ticker;
        if($q!==''&&mb_stripos($name.' '.$symbol.' '.$city,$q,0,'UTF-8')===false){continue;}
        $matches[$symbol]=[$ticker,$name,$city];
    }
}
$featured=['EURONEXT:ASML','EURONEXT:ABI','EURONEXT:INGA','EURONEXT:KBC','EURONEXT:AD','EURONEXT:UCB','EURONEXT:HEIA','EURONEXT:ARGX','EURONEXT:PHIA','EURONEXT:SOLB'];
$ordered=[];
foreach($featured as $symbol){if(isset($matches[$symbol])){$ordered[$symbol]=$matches[$symbol];}}
$matches=$ordered+$matches;
$count=count($matches);$pages=max(1,(int)ceil($count/10));$number=min($pages,max(1,(int)$param('list')));
$rows=array_slice($matches,($number-1)*10,10,true);
$link=static fn(int $n,string $symbol='',string $anchor='shares'):string=>'?'.http_build_query(['q'=>$q,'venue'=>$venue,'list'=>$n,'stock'=>$symbol],'','&',PHP_QUERY_RFC3986).'#'.$anchor;
$chosen=$param('stock');if(!isset($rows[$chosen])){$chosen=array_key_first($rows);}
$quoteRows=[];
if($chosen!==null){$quoteRows[$chosen]=$rows[$chosen][1];}
foreach($rows as $symbol=>$row){$quoteRows[$symbol]=$row[1];}
?>
<section id="shares" class="qp-shares">
<h2><?= $e($heading) ?> <small><?= $count ?></small></h2>
<form action="<?= $e($site->pageUrl('markets').'#shares') ?>" method="get" class="qp-filter">
<input type="search" name="q" maxlength="100" value="<?= $e($q) ?>" aria-label="<?= $e($search) ?>" placeholder="<?= $e($search) ?>">
<select name="venue" aria-label="<?= $e($venues) ?>"><option value=""><?= $e($venues) ?></option>
<?php foreach($book as $city=>$group): ?><option <?= $city===$venue?'selected':'' ?> value="<?= $e($city) ?>"><?= $e($city) ?> (<?= count($group['stocks']) ?>)</option><?php endforeach; ?></select>
<button class="btn site-dark"><?= $e($apply) ?></button><a href="<?= $e($site->pageUrl('markets').'#shares') ?>"><?= $e($reset) ?></a>
</form>
<div class="qp-board">
<div>
<?php if(!$count): ?><p role="status"><?= $e($empty) ?></p><?php endif; ?>
<?php foreach($rows as $symbol=>[$ticker,$name,$city]): ?>
<div class="qp-stock-entry"><a class="qp-stock" <?= $chosen===$symbol?'aria-current="true"':'' ?> href="<?= $e($link($number,$symbol,'quotes')) ?>">
<strong><?= $e((string)$ticker) ?></strong><span><?= $e($name) ?><small><?= $e($city) ?></small></span><span aria-hidden="true">⌄</span></a><a class="qp-stock-detail" href="<?= $e($site->pageUrl('stock-analysis').'?symbol='.rawurlencode($symbol)) ?>"><?= $e($profileLabel) ?> →</a></div>
<?php endforeach; ?>
<nav aria-label="<?= $e($heading) ?>" class="qp-pages">
<?php if($number>1): ?><a rel="prev" href="<?= $e($link($number-1)) ?>">← <?= $e($prev) ?></a><?php endif; ?>
<?php if($count): ?><span><?= $number ?> / <?= $pages ?></span><?php endif; ?>
<?php if($number<$pages): ?><a rel="next" href="<?= $e($link($number+1)) ?>"><?= $e($next) ?> →</a><?php endif; ?>
</nav></div>
<div id="quotes">
<?php if($chosen!==null): ?><h3><?= $e($rows[$chosen][1]) ?></h3>
<?php if($site->europeanMarkets['enabled']): ?><p><?= $e($hint) ?></p><?php endif; ?>
<?php endif; ?>
<?php $widgetKind='overview';require __DIR__.'/equity-widget.php'; ?>
<?php if($chosen!==null): ?><a class="qp-stock-detail qp-selected-profile" href="<?= $e($site->pageUrl('stock-analysis').'?symbol='.rawurlencode($chosen)) ?>"><?= $e($profileLabel) ?> · <?= $e($chosen) ?> →</a><?php endif; ?>
</div></div></section>
