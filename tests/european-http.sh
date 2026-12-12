#!/usr/bin/env bash
expect "$(status "$base/market-widget/en/ticker")" 404
php tests/european-markets.php
for lang in en fr de nl; do
  prefix="/$lang"; [[ "$lang" != en ]] || prefix=""
  expect "$(status "$base$prefix/")" 200
  grep -q "src=\"/market-widget/$lang/hero\"" "$body"
  grep -q "src=\"/market-widget/$lang/ticker\"" "$body"
  grep -q 'sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox"' "$body"
  ! grep -q 'src="https://s3.tradingview.com' "$body"
  for kind in hero ticker overview; do
    expect "$(status "$base/market-widget/$lang/$kind")" 200
    grep -q 'CBOEEU:BEZ50P' "$body"
    grep -q 'by TradingView' "$body"
    grep -q "https://s3.tradingview.com/external-embedding/" "$body"
    grep -qi "X-Frame-Options: SAMEORIGIN" "$headers"
    grep -qi "sandbox allow-scripts" "$headers"
    grep -qi "X-Robots-Tag: noindex" "$headers"
    ! grep -q 'EUR/USD' "$body"
    ! grep -q 'allow-same-origin' "$headers"
  done
done
for path in /market-overview /fr/apercu-marches /de/marktuebersicht /nl/marktoverzicht; do
  expect "$(status "$base$path")" 200
  grep -q '/overview"' "$body"
  ! grep -q 'class="market-chart"' "$body"
  ! grep -q 'EUR/USD' "$body"
done
expect "$(status "$base/market-widget/en/unknown")" 404
expect "$(status -X POST "$base/market-widget/en/hero")" 405
expect "$(status "$base/admin/login")" 200
token="$(csrf)"
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'email=admin@example.test&password=test-password-12345' "$base/admin/login")" 303
expect "$(status "$base/admin/european-markets")" 200
token="$(csrf)"
expect "$(status -X POST --data 'csrf=wrong&action=save&data[enabled]=0' "$base/admin/european-markets")" 403
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=save&data[symbol_one]=FX%3AEURUSD' "$base/admin/european-markets")" 400
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=save&data[enabled]=0' "$base/admin/european-markets")" 303
expect "$(status "$base/market-widget/en/ticker")" 404
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=save&data[enabled]=1' "$base/admin/european-markets")" 303
expect "$(status "$base/admin")" 200
token="$(csrf)"
expect "$(status -X POST --data-urlencode "csrf=$token" "$base/admin/logout")" 303
echo "European equity placement, sandbox and admin HTTP acceptance passed"
