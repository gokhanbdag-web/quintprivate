<?php
$equityLabels=[
'en'=>['market'=>'Market data','last'=>'Latest daily close','change'=>'Daily change','chart'=>'Price history','window'=>'Period','oneMonth'=>'1M','threeMonths'=>'3M','sixMonths'=>'6M','oneYear'=>'1Y','all'=>'All','profile'=>'Company overview','description'=>'Company description','sector'=>'Sector','industry'=>'Industry','country'=>'Country','city'=>'Head office','website'=>'Official website','employees'=>'Employees','statistics'=>'Key statistics','marketCap'=>'Market capitalisation','pe'=>'P/E ratio','yield'=>'Dividend yield','eps'=>'Earnings per share','beta'=>'Beta','margin'=>'Profit margin','roe'=>'Return on equity','roa'=>'Return on assets','revenue'=>'Revenue','debt'=>'Debt / equity','asOf'=>'Data as of','source'=>'Market data source','daily'=>'End-of-day data','noChart'=>'Verified price history is not available.','volume'=>'Volume','notAvailable'=>'Not reported'],
'fr'=>['market'=>'Données de marché','last'=>'Dernière clôture quotidienne','change'=>'Variation du jour','chart'=>'Historique des cours','window'=>'Période','oneMonth'=>'1M','threeMonths'=>'3M','sixMonths'=>'6M','oneYear'=>'1A','all'=>'Tout','profile'=>'Présentation de la société','description'=>'Description de la société','sector'=>'Secteur','industry'=>'Industrie','country'=>'Pays','city'=>'Siège','website'=>'Site officiel','employees'=>'Employés','statistics'=>'Indicateurs clés','marketCap'=>'Capitalisation boursière','pe'=>'Ratio cours/bénéfice','yield'=>'Rendement du dividende','eps'=>'Bénéfice par action','beta'=>'Bêta','margin'=>'Marge bénéficiaire','roe'=>'Rentabilité des capitaux propres','roa'=>'Rentabilité des actifs','revenue'=>'Chiffre d’affaires','debt'=>'Dette / capitaux propres','asOf'=>'Données au','source'=>'Source des données de marché','daily'=>'Données de clôture','noChart'=>'Aucun historique de cours vérifié disponible.','volume'=>'Volume','notAvailable'=>'Non publié'],
'de'=>['market'=>'Marktdaten','last'=>'Letzter Tagesschluss','change'=>'Tagesveränderung','chart'=>'Kursverlauf','window'=>'Zeitraum','oneMonth'=>'1M','threeMonths'=>'3M','sixMonths'=>'6M','oneYear'=>'1J','all'=>'Alle','profile'=>'Unternehmensprofil','description'=>'Unternehmensbeschreibung','sector'=>'Sektor','industry'=>'Branche','country'=>'Land','city'=>'Hauptsitz','website'=>'Offizielle Website','employees'=>'Beschäftigte','statistics'=>'Wichtige Kennzahlen','marketCap'=>'Marktkapitalisierung','pe'=>'KGV','yield'=>'Dividendenrendite','eps'=>'Gewinn je Aktie','beta'=>'Beta','margin'=>'Gewinnmarge','roe'=>'Eigenkapitalrendite','roa'=>'Gesamtkapitalrendite','revenue'=>'Umsatz','debt'=>'Verschuldung / Eigenkapital','asOf'=>'Datenstand','source'=>'Marktdatenquelle','daily'=>'Tagesenddaten','noChart'=>'Kein geprüfter Kursverlauf verfügbar.','volume'=>'Volumen','notAvailable'=>'Nicht veröffentlicht'],
'nl'=>['market'=>'Marktgegevens','last'=>'Laatste dagslot','change'=>'Dagverandering','chart'=>'Koersgeschiedenis','window'=>'Periode','oneMonth'=>'1M','threeMonths'=>'3M','sixMonths'=>'6M','oneYear'=>'1J','all'=>'Alles','profile'=>'Bedrijfsprofiel','description'=>'Bedrijfsomschrijving','sector'=>'Sector','industry'=>'Bedrijfstak','country'=>'Land','city'=>'Hoofdkantoor','website'=>'Officiële website','employees'=>'Werknemers','statistics'=>'Belangrijke kerncijfers','marketCap'=>'Marktkapitalisatie','pe'=>'Koers-winstverhouding','yield'=>'Dividendrendement','eps'=>'Winst per aandeel','beta'=>'Bèta','margin'=>'Winstmarge','roe'=>'Rendement op eigen vermogen','roa'=>'Rendement op activa','revenue'=>'Omzet','debt'=>'Schuld / eigen vermogen','asOf'=>'Gegevens per','source'=>'Bron marktgegevens','daily'=>'Slotkoersgegevens','noChart'=>'Geen geverifieerde koersgeschiedenis beschikbaar.','volume'=>'Volume','notAvailable'=>'Niet gepubliceerd']
][$locale]??[];
?>
<?php if(is_array($equityData)&&$equityData): ?>
<?php $equitySeries=$equityData['series']??[];$equityProfile=$equityData['profile']??[];$equityStats=$equityData['statistics']??[];$equityLast=$equitySeries?end($equitySeries):null; ?>
<section class="stock-terminal-panel qp-equity-market-panel">
<h3><?= $e($equityLabels['market']) ?></h3>
<div class="qp-equity-quote-head">
<div><span><?= $e($equityLabels['last']) ?></span><strong><?= $e(number_format((float)$equityData['price'],2,'.',',')) ?> <?= $e($equityData['currency']) ?></strong></div>
<?php if($equityData['change_percent']!==null): ?><div><span><?= $e($equityLabels['change']) ?></span><strong class="<?= (float)$equityData['change_percent']>=0?'positive':'negative' ?>"><?= $e(number_format((float)$equityData['change_percent'],2)) ?>%</strong></div><?php endif; ?>
</div>
<?php if(count($equitySeries)>1): ?>
<div class="qp-equity-chart" data-equity-chart data-series="<?= $e(json_encode($equitySeries,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES)) ?>" data-currency="<?= $e($equityData['currency']) ?>" data-label-window="<?= $e($equityLabels['window']) ?>">
<div class="qp-equity-chart-toolbar"><span><?= $e($equityLabels['chart']) ?></span><div role="group" aria-label="<?= $e($equityLabels['window']) ?>"><?php foreach(['1M'=>'oneMonth','3M'=>'threeMonths','6M'=>'sixMonths','1Y'=>'oneYear','ALL'=>'all'] as $period=>$label): ?><button type="button" data-equity-window="<?= $e($period) ?>" <?= $period==='3M'?'aria-pressed="true"':'aria-pressed="false"' ?>><?= $e($equityLabels[$label]) ?></button><?php endforeach; ?></div></div>
<canvas width="1200" height="440" role="img" aria-label="<?= $e($equityLabels['chart'].' · '.$company['name']) ?>"></canvas>
</div>
<?php endif; ?>
<p class="qp-equity-provenance"><?= $e($equityLabels['daily']) ?> · <?= $e($equityLabels['asOf']) ?> <?= $e($equityData['observed_at']) ?> UTC · <?= $e($equityLabels['source']) ?>: <?= $e($equityData['source_name']) ?></p>
</section>
<?php if($equityProfile): ?>
<section class="stock-terminal-panel qp-equity-company-panel">
<h3><?= $e($equityLabels['profile']) ?></h3>
<?php if(!empty($equityProfile['description'])): ?><p><?= nl2br($e($equityProfile['description'])) ?></p><?php endif; ?>
<dl class="fundamental-grid">
<?php foreach(['sector'=>'sector','industry'=>'industry','country'=>'country','city'=>'city','employees'=>'employees'] as $field=>$label): if(($equityProfile[$field]??'')!==''): ?><div><dt><?= $e($equityLabels[$label]) ?></dt><dd><?= $e((string)$equityProfile[$field]) ?></dd></div><?php endif; endforeach; ?>
<?php if(!empty($equityProfile['website'])): ?><div><dt><?= $e($equityLabels['website']) ?></dt><dd><a href="<?= $e($equityProfile['website']) ?>" rel="noopener noreferrer"><?= $e($equityProfile['website']) ?></a></dd></div><?php endif; ?>
</dl>
<p class="qp-equity-provenance"><?= $e($equityLabels['source']) ?>: <?= $e($equityData['source_name']) ?> · <?= $e($equityLabels['asOf']) ?> <?= $e($equityData['fetched_at']) ?> UTC</p>
</section>
<?php endif; ?>
<?php if($equityStats): ?>
<section class="stock-terminal-panel qp-equity-statistics-panel">
<h3><?= $e($equityLabels['statistics']) ?></h3>
<dl class="fundamental-grid">
<?php foreach(['market_cap'=>'marketCap','pe_ratio'=>'pe','dividend_yield'=>'yield','eps'=>'eps','beta'=>'beta','profit_margin'=>'margin','return_on_equity'=>'roe','return_on_assets'=>'roa','revenue'=>'revenue','debt_equity'=>'debt'] as $field=>$label): if(array_key_exists($field,$equityStats)&&is_numeric($equityStats[$field])): ?><div><dt><?= $e($equityLabels[$label]) ?></dt><dd><?= $e(number_format((float)$equityStats[$field],2,'.',',')) ?><?= in_array($field,['dividend_yield','profit_margin','return_on_equity','return_on_assets'],true)?'%':'' ?></dd></div><?php endif; endforeach; ?>
</dl>
<p class="qp-equity-provenance"><?= $e($equityLabels['source']) ?>: <?= $e($equityData['source_name']) ?> · <?= $e($equityLabels['asOf']) ?> <?= $e($equityData['fetched_at']) ?> UTC</p>
</section>
<?php endif; ?>
<?php endif; ?>
