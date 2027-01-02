#!/usr/bin/env bash
# Public equity pages must not load paid or unlicensed chart/data providers.
expect "$(status "$base/")" 200
! grep -qi 'tradingview' "$body"
! grep -qi 'twelve data' "$body"
! grep -q 'qp-equity-ticker' "$body"
! grep -q 'class="equity-frame"' "$body"
php tests/european-markets.php

for lang in en fr de nl; do
  prefix="/$lang"; [[ "$lang" != en ]] || prefix=""
  expect "$(status "$base$prefix/")" 200
  grep -Eq '/assets/css/site\.css\?v=[a-f0-9]{16}"' "$body"
  grep -Eq '/assets/js/site\.js\?v=[a-f0-9]{16}"' "$body"
  grep -q 'id="privacy-panel"' "$body"
  grep -q 'data-privacy-choice="reject"' "$body"
  grep -q 'data-privacy-choice="accept"' "$body"
  ! grep -qi 'tradingview' "$body"
  ! grep -qi 'twelve data' "$body"
  ! grep -q 'iframe' "$body"
  ! grep -q 'qp-equity-ticker' "$body"
  ! grep -qi 'tradingview' "$headers"
  echo "Free-source homepage isolation passed ($lang)"
done

for path in /market-overview /fr/apercu-marches /de/marktuebersicht /nl/marktoverzicht; do
  expect "$(status "$base$path?venue=Brussels&q=KBC")" 200
  grep -q 'EURONEXT' "$body"
  expect "$(status "$base$path")" 200
  grep -q 'EURONEXT' "$body"
  ! grep -qi 'tradingview' "$body"
  ! grep -qi 'twelve data' "$body"
  ! grep -q 'iframe' "$body"
  ! grep -q 'equity-frame' "$body"
  ! grep -q 'qp-equity-chart' "$body"
  ! grep -qi 'tradingview' "$headers"
  echo "Market directory without paid provider passed ($path)"
done

expect "$(status "$base/market-widget/en/hero")" 404
expect "$(status "$base/admin/market-settings")" 303
! grep -qi 'twelve data' "$body"
! grep -qi 'tradingview' "$body"
expect "$(status "$base/admin/login")" 200
token="$(csrf)"
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'email=admin@example.test&password=test-password-12345' "$base/admin/login")" 303
expect "$(status "$base/admin/market-settings")" 200
! grep -qi 'twelve data' "$body"
! grep -qi 'tradingview' "$body"
expect "$(status "$base/admin/european-markets")" 404
expect "$(status "$base/admin/equity-data-settings")" 404
expect "$(status "$base/admin")" 200
token="$(csrf)"
expect "$(status -X POST --data-urlencode "csrf=$token" "$base/admin/logout")" 303

echo "European equity catalogue, free-source-only policy and no-external-provider HTTP acceptance passed"
