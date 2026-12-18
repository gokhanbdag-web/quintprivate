<?php
[$intro,$scope,$guide,$topics,$note,$contactLabel]=[
'en'=>['A closer look at European markets','Follow a company from its exchange listing to its latest news, with a particular focus on Amsterdam and Brussels.','How to read the information here',[
'markets'=>['From ticker to company','Search by name or ticker and check the trading venue. A company may have more than one listing. Compare prices in the same currency and check the time of the last trade.'],
'news'=>['From headline to source','News summaries give context in four languages. Follow the publisher link for the original wording, especially for earnings, dividend dates and changes to forecasts.'],
'privacy'=>['Your choices','Review the privacy information and adjust cookie preferences in the footer. Market displays use external providers, whose data may arrive with a delay.']],
'Quotes are indicative. For decisions involving capital, verify the issuer’s announcement and consult a qualified adviser.','Report an error or ask a question'],
'fr'=>['Regards sur les marchés européens','Suivez une entreprise de sa cotation à ses dernières actualités, avec une attention particulière aux places d’Amsterdam et de Bruxelles.','Comment lire nos informations',[
'markets'=>['Du symbole à la société','Recherchez un nom ou un symbole et vérifiez la place de cotation. Une société peut être cotée sur plusieurs marchés. Comparez les cours dans la même devise et vérifiez l’heure de la dernière transaction.'],
'news'=>['Du titre à la source','Les résumés sont disponibles en quatre langues. Consultez le texte original via le lien de l’éditeur, notamment pour les résultats, les dates de dividende et les révisions de prévisions.'],
'privacy'=>['Vos préférences','Consultez les informations sur la confidentialité et gérez les cookies en bas de page. Les données fournies par des tiers peuvent être différées.']],
'Les cours sont indicatifs. Avant d’investir, vérifiez les annonces de l’émetteur et consultez un conseiller qualifié.','Signaler une erreur ou poser une question'],
'de'=>['Europäische Märkte im Blick','Verfolgen Sie Unternehmen vom Börseneintrag bis zur aktuellen Meldung. Ein Schwerpunkt liegt auf Amsterdam und Brüssel.','So lesen Sie unsere Informationen',[
'markets'=>['Vom Kürzel zum Unternehmen','Suchen Sie nach Name oder Kürzel und prüfen Sie den Handelsplatz. Eine Aktie kann an mehreren Börsen notieren. Vergleichen Sie Kurse in derselben Währung und beachten Sie die Zeit des letzten Handels.'],
'news'=>['Von der Meldung zur Quelle','Zusammenfassungen erscheinen in vier Sprachen. Über den Quellenlink finden Sie den Originaltext. Prüfen Sie dort insbesondere Ergebnisse, Dividendentermine und geänderte Prognosen.'],
'privacy'=>['Ihre Einstellungen','Lesen Sie die Datenschutzhinweise und verwalten Sie Cookies in der Fußzeile. Externe Anbieter können Marktdaten zeitverzögert bereitstellen.']],
'Kurse dienen der Orientierung. Prüfen Sie vor Anlageentscheidungen die Mitteilungen des Emittenten und holen Sie fachkundigen Rat ein.','Fehler melden oder eine Frage stellen'],
'nl'=>['Europese markten van dichtbij','Volg een onderneming van haar beursnotering tot het laatste nieuws, met bijzondere aandacht voor Amsterdam en Brussel.','Zo leest u onze informatie',[
'markets'=>['Van ticker naar onderneming','Zoek op naam of ticker en controleer de handelsplaats. Een onderneming kan meerdere noteringen hebben. Vergelijk koersen in dezelfde valuta en let op het tijdstip van de laatste transactie.'],
'news'=>['Van kop naar bron','Samenvattingen zijn beschikbaar in vier talen. Via de bronlink leest u de oorspronkelijke tekst. Controleer daar vooral de resultaten, dividenddata en wijzigingen in de vooruitzichten.'],
'privacy'=>['Uw voorkeuren','Lees de privacyinformatie en beheer de cookies onderaan de pagina. Externe aanbieders kunnen marktgegevens met vertraging doorgeven.']],
'Koersen zijn indicatief. Controleer de berichten van de uitgevende instelling en vraag deskundig advies voordat u belegt.','Een fout melden of een vraag stellen']
][$locale];
?>
<section class="qp-about"><div class="container-xl">
<div><p class="eyebrow"><?= $e($site->identity['brand']) ?></p><h1><?= $e($page['title']) ?></h1><p><?= $e($scope) ?></p></div>
<img src="/assets/home/district.svg" alt="">
</div></section>
<section class="qp-guide container-xl">
<div class="qp-intro"><h2><?= $e($intro) ?></h2><p><?= nl2br($e($page['body'])) ?></p></div>
<h2><?= $e($guide) ?></h2>
<div class="qp-topics">
<?php foreach($topics as $dest=>[$title,$copy]): ?>
<article><h3><?= $e($title) ?></h3><p><?= $e($copy) ?></p>
<?php if($homeLinks[$dest]!==''): ?><a href="<?= $e($homeLinks[$dest]) ?>"><?= $e($site->label(['markets'=>'market.title','news'=>'news.title','privacy'=>'form.privacy-preferences'][$dest])) ?> ↗</a><?php endif; ?>
</article><?php endforeach; ?>
</div>
<aside><p><?= $e($note) ?></p><?php if($homeLinks['contact']!==''): ?><a href="<?= $e($homeLinks['contact']) ?>"><?= $e($contactLabel) ?> →</a><?php endif; ?></aside>
</section>
