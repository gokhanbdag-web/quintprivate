#!/usr/bin/env bash
test "$(sha256sum assets/brand/quint.webp | cut -d ' ' -f1)" = b956102d1842e9fff79e5258a995a6feee8a76dccc430ba4c92165eac19b6c68
expect "$(status "$base/assets/brand/quint.webp")" 200
cmp assets/brand/quint.webp "$body"
expect "$(status "$base/about-site")" 200
grep -q 'qp-topics' "$body"
for path in /market-overview /fr/apercu-marches /de/marktuebersicht /nl/marktoverzicht; do
  expect "$(status "$base$path?venue=Brussels&q=KBC")" 200
  grep -q 'KBC Group' "$body"
  if grep -q 'ASML Holding' "$body"; then exit 1; fi
  expect "$(status "$base$path?venue=Amsterdam&q=ASML")" 200
  grep -q 'ASML Holding' "$body"
  expect "$(status "$base$path?list=2")" 200
  grep -q 'rel="prev"' "$body"
  expect "$(status "$base$path?q=no-such-stock-zzzz")" 200
  if grep -q 'class="qp-stock"' "$body"; then exit 1; fi
done
echo 'Original WebP logo, About and European share directory HTTP acceptance passed'
for path in /research /stock-screener /portfolio /earnings-calendar /weekly-outlook /stock-analysis /fr/recherche /fr/filtre-actions /fr/portefeuille /fr/calendrier-financier /fr/perspectives-hebdomadaires /fr/analyse-actions /de/aktienresearch /de/aktienfilter /de/portfolio /de/finanzkalender /de/wochenausblick /de/aktienanalyse /nl/aandelenonderzoek /nl/aandelenscreener /nl/portefeuille /nl/financiele-kalender /nl/weekoverzicht /nl/aandelenanalyse; do
  expect "$(status "$base$path")" 200
  grep -q 'investor-disclaimer' "$body"
done
expect "$(status "$base/research")" 200
grep -q 'No equity research has been published' "$body"
! grep -q 'research-positive' "$body"
expect "$(status "$base/stock-analysis?symbol=EURONEXT:ASML")" 200
grep -q 'ASML Holding' "$body"
! grep -q 'No current research view' "$body"
expect "$(status "$base/stock-screener?q=ASML")" 200
grep -q 'ASML Holding' "$body"
echo 'Investor platform localized route and no-fabricated-data acceptance passed'

for lang in en fr de nl; do
  prefix="/$lang"; [[ "$lang" != en ]] || prefix=""
  expect "$(status "$base$prefix/")" 200
  grep -q 'class="hero"' "$body"
  grep -Eq '/assets/css/home\.css\?v=[a-f0-9]{16}"' "$body"
  grep -Eq '/assets/css/header\.css\?v=[a-f0-9]{16}"' "$body"
  grep -q 'class="site-header"' "$body"
  grep -q 'src="/assets/home/district.svg"' "$body"
  grep -q 'id="calendar"' "$body"
  grep -q 'class="home-heading"' "$body"
  grep -q 'class="information-grid"' "$body"
  grep -q 'class="flag-nl" aria-hidden="true"' "$body"
  if grep -q '/assets/flags/nl.svg' "$body"; then exit 1; fi
  grep -q 'hreflang="nl-BE"' "$body"
  grep -q 'rel="canonical"' "$body"
  grep -q 'class="service-card"' "$body"
  grep -q 'class="chart-empty"' "$body"
  ! grep -q 'class="price-line"' "$body"
done
expect "$(status "$base/en/")" 301
expect "$(status "$base/about")" 301
grep -qi 'Location: /about-site' "$headers"
expect "$(status "$base/sitemap.xml")" 200
grep -q 'https://quintprivateequity.com/fr/' "$body"
grep -q 'hreflang="nl-BE"' "$body"
expect "$(status "$base/robots.txt")" 200
grep -q 'Sitemap:' "$body"
expect "$(status "$base/theme.css")" 200
grep -q -- '--navy:#102030' "$body"
expect "$(status "$base/news/market-update")" 200
grep -q 'class="article-paper"' "$body"
grep -Eq '/assets/css/header\.css\?v=[a-f0-9]{16}"' "$body"
grep -q 'class="article-heading"' "$body"
grep -q 'class="article-source"' "$body"
grep -q 'Test publisher' "$body"
expect "$(status "$base/contact")" 200
if grep -q '/assets/css/home.css' "$body"; then echo "Homepage theme leaked into contact page" >&2; exit 1; fi
grep -Eq '/assets/css/header\.css\?v=[a-f0-9]{16}"' "$body"
grep -q 'href="/#calendar"' "$body"
grep -q 'href="/#information"' "$body"
grep -q 'class="contact-offices"' "$body"
grep -q '85 Gresham Street, London, EC2V 7NQ' "$body"
grep -q 'href="tel:+44203540611"' "$body"
grep -q 'id="callback"' "$body"
read_captcha() {
  local form left op right rest
  form="$(sed -n "/<section class=\"contact-card\" id=\"$1\"/,/<\/form>/p" "$body")"
  challenge="$(sed -n 's/.*name="captcha_id" value="\([a-f0-9]*\)".*/\1/p' <<< "$form")"
  test "${#challenge}" = 32
  read -r left op right rest <<< "$(sed -n 's/.*<strong>\([0-9]* [^ ]* [0-9]*\) = ?<\/strong>.*/\1/p' <<< "$form")"
  case "$op" in
    '+') solution=$((left + right)) ;;
    '−') solution=$((left - right)) ;;
    *) exit 1 ;;
  esac
}
token="$(csrf)"
read_captcha contact
expect "$(status -X POST --data 'csrf=wrong' "$base/form-submit/contact")" 403
expect "$(status -X POST --data-urlencode "csrf=$token" "$base/form-submit/contact")" 422
grep -q 'id="captcha-error"' "$body"
expect "$(status -X POST --data "csrf=$token&captcha_id=$challenge&captcha_answer=99" "$base/form-submit/contact")" 422
expect "$(status -X POST --data "csrf=$token&captcha_id=$challenge&captcha_answer=$solution" "$base/form-submit/contact")" 422
read_captcha callback
expect "$(status -X POST --data "csrf=$token&captcha_id=$challenge&captcha_answer=$solution" "$base/form-submit/contact")" 422
read_captcha contact
expect "$(status -X POST --data "csrf=$token&captcha_id=$challenge&captcha_answer=$solution" "$base/fr/form-submit/contact")" 422
expect "$(status "$base/contact")" 200
read_captcha contact
expect "$(status -X POST --data-urlencode "csrf=$token" --data "captcha_id=$challenge&captcha_answer=$solution" --data 'name=Test+user&email=test%40example.test&message=CI+HTTP+test&consent=1' "$base/form-submit/contact")" 303
expect "$(status "$base/contact")" 200
grep -q 'Your enquiry has been recorded' "$body"
expect "$(status -X POST --data "csrf=$token&captcha_id=$challenge&captcha_answer=$solution" "$base/form-submit/contact")" 422
expect "$(status "$base/fr/contact")" 200
token="$(csrf)"
read_captcha callback
expect "$(status -X POST --data-urlencode "csrf=$token" --data "captcha_id=$challenge&captcha_answer=$solution" --data 'name=Test+user&phone=%2B123456789&consent=1' "$base/fr/form-submit/callback")" 303
expect "$(status "$base/fr/contact")" 200
grep -q 'Votre demande a été enregistrée' "$body"
php -r '
require "bootstrap.php";
use Quint\Security\FormCaptcha;
[$id] = FormCaptcha::issue("contact", "en");
$item = $_SESSION["form_captchas"][$id];
$_SESSION = [];
if (FormCaptcha::verify("contact", "en", $id, $item["answer"])) exit(1);
$item["expires"] = time()-1;
$_SESSION["form_captchas"][$id] = $item;
if (FormCaptcha::verify("contact", "en", $id, $item["answer"])) exit(1);
'
echo "Form CAPTCHA HTTP acceptance passed"
echo "Site HTTP acceptance passed"
