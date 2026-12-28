#!/usr/bin/env bash
expect "$(status "$base/")" 200
# The provider is disabled by default. The service test enables it explicitly below.
if grep -q 'src="https://www.tradingview-widget.com' "$body"; then
  echo 'Disabled market provider must not render an iframe' >&2
  exit 1
fi
php tests/european-markets.php
# Once the administrator enables market data, anonymous HTML must expose both frames
# independently of any cookie decision. The localized loop below verifies this.
for lang in en fr de nl; do
  prefix="/$lang"; [[ "$lang" != en ]] || prefix=""
  expect "$(status "$base$prefix/")" 200
  grep -Eq '/assets/css/site\.css\?v=[a-f0-9]{16}"' "$body"
  grep -Eq '/assets/js/site\.js\?v=[a-f0-9]{16}"' "$body"
  grep -q 'class="equity-frame" width="100%" height="330"' "$body"
  grep -q 'class="equity-frame" width="100%" height="62"' "$body"
  grep -Eq 'class="equity-frame" width="100%" height="62"[^>]*tabindex="-1"' "$body"
  grep -q 'https://www.tradingview-widget.com/embed-widget/mini-symbol-overview/' "$body"
  grep -q 'https://www.tradingview-widget.com/embed-widget/ticker-tape/' "$body"
  grep -q 'src="https://www.tradingview-widget.com/embed-widget/ticker-tape/' "$body"
  ! grep -q 'data-privacy-src=' "$body"
  ! grep -q 'equity-consent-placeholder' "$body"
  grep -q ' src="https://www.tradingview-widget.com' "$body"
  grep -q 'EURONEXT%3AASML' "$body"
  grep -q 'XETR%3ASAP' "$body"
  if grep -Fq 'market-data-disclosure' "$body" || grep -Fq 'The provider states its widgets set no cookies' "$body"; then
    echo "Unexpected ticker disclosure on $lang homepage" >&2
    exit 1
  fi
  echo "Ticker without disclosure passed ($lang)"
  grep -q 'id="privacy-panel"' "$body"
  grep -q 'data-privacy-choice="reject"' "$body"
  grep -q 'data-privacy-choice="accept"' "$body"
  if grep -Eq 'class="equity-note"|https://www.tradingview.com/markets/indices/quotes-europe/' "$body"; then
    echo "Unexpected homepage market disclosure ($lang)" >&2
    exit 1
  fi
  grep -q 'CBOEEU%3ABEZ50P' "$body"
  grep -q 'sandbox="allow-scripts allow-same-origin"' "$body"
  if grep -Eq 'sandbox="[^"]*(allow-popups|allow-top-navigation)' "$body"; then
    echo "Unexpected iframe navigation permission" >&2
    exit 1
  fi
  grep -qi "frame-src 'self' https://www.tradingview-widget.com" "$headers"
  ! grep -q 'src="https://s3.tradingview.com' "$body"
done
for path in /market-overview /fr/apercu-marches /de/marktuebersicht /nl/marktoverzicht; do
  expect "$(status "$base$path?venue=Brussels&q=KBC")" 200
  grep -q 'EURONEXT%3AKBC' "$body"
  expect "$(status "$base$path")" 200
  grep -q 'EURONEXT%3AASML' "$body"
  grep -q 'EURONEXT%3AABI' "$body"
  if grep -Fq 'Availability and delays depend on the exchange' "$body" || grep -Fq 'market-data-disclosure' "$body"; then
    echo "Unexpected share directory disclosure ($path)" >&2
    exit 1
  fi
  echo "Market overview without disclosure passed ($path)"
  grep -q 'https://www.tradingview-widget.com/embed-widget/market-overview/' "$body"
  grep -q ' src="https://www.tradingview-widget.com' "$body"
  if grep -Eq 'class="equity-note"|https://www.tradingview.com/markets/indices/quotes-europe/' "$body"; then
    echo "Unexpected market overview disclosure ($path)" >&2
    exit 1
  fi
  grep -q 'CBOEEU%3ABEZ50P' "$body"
  grep -q 'sandbox="allow-scripts allow-same-origin"' "$body"
  if grep -Eq 'sandbox="[^"]*(allow-popups|allow-top-navigation)' "$body"; then
    echo "Unexpected iframe navigation permission" >&2
    exit 1
  fi
  ! grep -q 'class="market-chart"' "$body"
  ! grep -q 'EUR/USD' "$body"
done
expect "$(status "$base/market-widget/en/hero")" 404
expect "$(status "$base/admin/login")" 200
! grep -qi 'tradingview-widget.com' "$headers"
token="$(csrf)"
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'email=admin@example.test&password=test-password-12345' "$base/admin/login")" 303
expect "$(status "$base/admin/european-markets")" 200
! grep -qi 'tradingview-widget.com' "$headers"
token="$(csrf)"
expect "$(status -X POST --data 'csrf=wrong&action=save&data[enabled]=0' "$base/admin/european-markets")" 403
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=save&data[symbol_one]=FX%3AEURUSD' "$base/admin/european-markets")" 400
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=save&data[enabled]=0' "$base/admin/european-markets")" 303
expect "$(status "$base/")" 200
! grep -q 'src="https://www.tradingview-widget.com' "$body"
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=save&data[enabled]=1' "$base/admin/european-markets")" 303
expect "$(status "$base/admin")" 200
token="$(csrf)"
expect "$(status -X POST --data-urlencode "csrf=$token" "$base/admin/logout")" 303
echo "European equity placement, external origin isolation and admin HTTP acceptance passed"
