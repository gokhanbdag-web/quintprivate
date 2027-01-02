<?php
$tvLocale = \Quint\Content\TradingViewWidgets::locale($locale);
$tvLevel = \Quint\Content\TradingViewWidgets::marketDataLevel($symbol);
$tvLabels = [
    'en' => [
        'overview' => 'Market overview · price · performance',
        'profile' => 'Company profile',
        'fundamentals' => 'Fundamental data',
        'technical' => 'Technical analysis',
        'coverage_eod' => 'TradingView lists end-of-day stock and index widget data for Xetra, Milan and SIX. This is not real-time market data.',
        'coverage_delayed' => 'TradingView lists delayed stock and index widget data for Vienna and Madrid. This is not real-time market data.',
        'coverage_not_listed' => 'Euronext is not included in TradingView’s currently published European widget-market list. TradingView has Euronext symbol pages, but embedded widget data availability is not guaranteed.',
        'coverage_unknown' => 'TradingView does not list a widget data level for this market in its current European coverage table. Availability and delay may vary by symbol.',
        'news_note' => 'TradingView’s symbol news feed is provided in English. QuintPrivate-verified issuer releases appear below when a matching, source-checked record is available.',
        'verified_news' => 'QuintPrivate-verified issuer releases',
        'no_verified_news' => 'No separately source-verified issuer release is currently published for this share.',
    ],
    'fr' => [
        'overview' => 'Vue du marché · cours · performance',
        'profile' => 'Profil de l’entreprise',
        'fundamentals' => 'Données fondamentales',
        'technical' => 'Analyse technique',
        'coverage_eod' => 'TradingView indique des données de fin de journée pour les actions et indices de Xetra, Milan et SIX. Il ne s’agit pas de données en temps réel.',
        'coverage_delayed' => 'TradingView indique des données différées pour les actions et indices de Vienne et de Madrid. Il ne s’agit pas de données en temps réel.',
        'coverage_not_listed' => 'Euronext ne figure pas dans la liste européenne actuellement publiée pour les widgets TradingView. Des pages Euronext existent sur TradingView, mais la disponibilité des données dans les widgets intégrés n’est pas garantie.',
        'coverage_unknown' => 'TradingView ne publie pas de niveau de données widget pour cette place dans son tableau européen actuel. La disponibilité et le délai peuvent varier selon le symbole.',
        'news_note' => 'Le fil d’actualités TradingView est fourni en anglais. Les annonces vérifiées par QuintPrivate apparaissent ci-dessous lorsqu’un enregistrement correspondant et vérifié est disponible.',
        'verified_news' => 'Annonces de l’émetteur vérifiées par QuintPrivate',
        'no_verified_news' => 'Aucune annonce distincte de l’émetteur, vérifiée par une source, n’est actuellement publiée pour cette action.',
    ],
    'de' => [
        'overview' => 'Marktübersicht · Kurs · Performance',
        'profile' => 'Unternehmensprofil',
        'fundamentals' => 'Fundamentaldaten',
        'technical' => 'Technische Analyse',
        'coverage_eod' => 'TradingView führt Aktien und Indizes von Xetra, Mailand und SIX mit Tagesenddaten. Dies sind keine Echtzeit-Marktdaten.',
        'coverage_delayed' => 'TradingView führt Aktien und Indizes aus Wien und Madrid mit verzögerten Daten. Dies sind keine Echtzeit-Marktdaten.',
        'coverage_not_listed' => 'Euronext ist nicht in der aktuell veröffentlichten europäischen TradingView-Widget-Marktliste enthalten. Euronext-Symbolseiten gibt es auf TradingView, die Verfügbarkeit eingebetteter Widget-Daten ist jedoch nicht garantiert.',
        'coverage_unknown' => 'TradingView veröffentlicht für diesen Handelsplatz in der aktuellen Europa-Übersicht kein Widget-Datenniveau. Verfügbarkeit und Verzögerung können je Symbol variieren.',
        'news_note' => 'Der TradingView-Nachrichtenfeed wird auf Englisch bereitgestellt. Von QuintPrivate geprüfte Emittentenmitteilungen erscheinen unten, sofern ein passender, quellengeprüfter Datensatz vorliegt.',
        'verified_news' => 'Von QuintPrivate geprüfte Emittentenmitteilungen',
        'no_verified_news' => 'Für diese Aktie ist derzeit keine separat quellengeprüfte Emittentenmitteilung veröffentlicht.',
    ],
    'nl' => [
        'overview' => 'Marktoverzicht · koers · rendement',
        'profile' => 'Bedrijfsprofiel',
        'fundamentals' => 'Fundamentele gegevens',
        'technical' => 'Technische analyse',
        'coverage_eod' => 'TradingView vermeldt dag-eindgegevens voor aandelen en indices van Xetra, Milaan en SIX. Dit zijn geen realtime marktgegevens.',
        'coverage_delayed' => 'TradingView vermeldt vertraagde gegevens voor aandelen en indices uit Wenen en Madrid. Dit zijn geen realtime marktgegevens.',
        'coverage_not_listed' => 'Euronext staat niet in de momenteel gepubliceerde Europese TradingView-widgetmarktlijst. TradingView heeft wel Euronext-symboolpagina’s, maar beschikbaarheid in ingesloten widgets is niet gegarandeerd.',
        'coverage_unknown' => 'TradingView vermeldt geen widgetgegevensniveau voor deze beurs in de huidige Europese dekkingstabel. Beschikbaarheid en vertraging kunnen per symbool verschillen.',
        'news_note' => 'De TradingView-nieuwsfeed wordt in het Engels aangeboden. Door QuintPrivate geverifieerde berichten van de uitgevende instelling verschijnen hieronder wanneer een overeenkomend, gecontroleerd record beschikbaar is.',
        'verified_news' => 'Door QuintPrivate geverifieerde berichten van de uitgevende instelling',
        'no_verified_news' => 'Voor dit aandeel is momenteel geen afzonderlijk brongeverifieerd bericht van de uitgevende instelling gepubliceerd.',
    ],
][$locale] ?? [
    'overview' => 'Market overview · price · performance',
    'profile' => 'Company profile',
    'fundamentals' => 'Fundamental data',
    'technical' => 'Technical analysis',
    'coverage_eod' => 'TradingView lists end-of-day stock and index widget data for Xetra, Milan and SIX. This is not real-time market data.',
    'coverage_delayed' => 'TradingView lists delayed stock and index widget data for Vienna and Madrid. This is not real-time market data.',
    'coverage_not_listed' => 'Euronext is not included in TradingView’s currently published European widget-market list. Embedded widget data availability is not guaranteed.',
    'coverage_unknown' => 'TradingView does not list a widget data level for this market. Availability and delay may vary by symbol.',
    'news_note' => 'TradingView’s symbol news feed is provided in English. Verified QuintPrivate issuer releases appear below when available.',
    'verified_news' => 'QuintPrivate-verified issuer releases',
    'no_verified_news' => 'No source-verified issuer release is currently published for this share.',
];
$tvCoverageNote = $tvLabels[match ($tvLevel) {
    'end_of_day' => 'coverage_eod',
    'delayed' => 'coverage_delayed',
    'not_listed' => 'coverage_not_listed',
    default => 'coverage_unknown',
}];
?>
<script type="module" src="https://widgets.tradingview-widget.com/w/<?= $e($tvLocale) ?>/tv-symbol-overview.js"></script>
<script type="module" src="https://widgets.tradingview-widget.com/w/<?= $e($tvLocale) ?>/tv-company-profile.js"></script>
<script type="module" src="https://widgets.tradingview-widget.com/w/<?= $e($tvLocale) ?>/tv-fundamental-data.js"></script>
<script type="module" src="https://widgets.tradingview-widget.com/w/<?= $e($tvLocale) ?>/tv-technical-analysis.js"></script>
<script type="module" src="https://widgets.tradingview-widget.com/w/en/tv-news-feed.js"></script>

<section class="stock-terminal-panel tradingview-overview-panel" data-tradingview-symbol="<?= $e($symbol) ?>">
    <h3><?= $e($tvLabels['overview']) ?></h3>
    <div class="tradingview-component tradingview-component-overview">
        <tv-symbol-overview symbol="<?= $e($symbol) ?>"></tv-symbol-overview>
    </div>
    <p class="tradingview-coverage-note"><?= $e($tvCoverageNote) ?></p>
</section>

<div class="tradingview-equity-grid">
    <section class="stock-terminal-panel">
        <h3><?= $e($tvLabels['profile']) ?></h3>
        <div class="tradingview-component tradingview-component-profile">
            <tv-company-profile symbol="<?= $e($symbol) ?>"></tv-company-profile>
        </div>
    </section>
    <section class="stock-terminal-panel">
        <h3><?= $e($tvLabels['technical']) ?></h3>
        <div class="tradingview-component tradingview-component-technical">
            <tv-technical-analysis symbol="<?= $e($symbol) ?>"></tv-technical-analysis>
        </div>
    </section>
</div>

<section class="stock-terminal-panel tradingview-fundamentals-panel">
    <h3><?= $e($tvLabels['fundamentals']) ?></h3>
    <div class="tradingview-component tradingview-component-fundamentals">
        <tv-fundamental-data symbol="<?= $e($symbol) ?>"></tv-fundamental-data>
    </div>
</section>
