#!/usr/bin/env bash
set -euo pipefail
export QUINT_STORAGE_DIR="$(mktemp -d)"
export QUINT_ALLOW_HTTP=1
port=8099
base="http://127.0.0.1:$port"
cookies="$QUINT_STORAGE_DIR/cookies"
body="$QUINT_STORAGE_DIR/body"
headers="$QUINT_STORAGE_DIR/headers"
php -S "127.0.0.1:$port" tests/router.php >"$QUINT_STORAGE_DIR/server.log" 2>&1 &
pid=$!
trap 'kill "$pid" 2>/dev/null || true; rm -rf "$QUINT_STORAGE_DIR"' EXIT
status() { curl -sS -b "$cookies" -c "$cookies" -D "$headers" -o "$body" -w '%{http_code}' "$@"; }
csrf() { sed -n 's/.*name="csrf" value="\([a-f0-9]*\)".*/\1/p' "$body" | head -1; }
expect() { if [[ "$1" != "$2" ]]; then printf 'Unexpected HTTP status at %s:%s: %s (expected %s)\\n' "${BASH_SOURCE[1]:-unknown}" "${BASH_LINENO[0]:-0}" "$1" "$2" >&2; printf 'Last response body: ' >&2; head -c 8000 "$body" >&2 || true; printf '\\nServer log:\\n' >&2; cat "$QUINT_STORAGE_DIR/server.log" >&2; exit 1; fi; }
for i in $(seq 1 30); do curl -s -o /dev/null "$base/" && break; sleep 1; done
expect "$(status "$base/")" 303
expect "$(status "$base/install")" 200
grep -q 'Install website' "$body"
grep -q 'name="admin_password"' "$body"
grep -q 'name="csrf"' "$body"
! grep -q 'name="token"' "$body"
! grep -q 'storage/install-key.php' "$body"
test ! -f "$QUINT_STORAGE_DIR/install.token"
test ! -f "$QUINT_STORAGE_DIR/install-key.php"
install_csrf="$(csrf)"
test -n "$install_csrf"
expect "$(status -X POST --data 'csrf=wrong' "$base/install")" 403
expect "$(status "$base/storage/install-key.php")" 403
expect "$(status -X POST --data-urlencode "csrf=$install_csrf" --data-urlencode "origin=https://quint.kodvadisi.com.tr" --data-urlencode "host=${DB_HOST:-127.0.0.1}" --data-urlencode "port=${DB_PORT:-3306}" --data-urlencode "name=${DB_NAME:-quint_test}" --data-urlencode "user=${DB_USER:-quint}" --data-urlencode "password=${DB_PASSWORD:-quint_ci_only}" --data-urlencode 'email=admin@example.test' --data-urlencode 'admin_password=test-password-12345' "$base/install")" 303
test -f "$QUINT_STORAGE_DIR/config.json"
test ! -f "$QUINT_STORAGE_DIR/install.token"
test ! -f "$QUINT_STORAGE_DIR/install-key.php"
expect "$(status "$base/install")" 404
expect "$(status -X POST --data-urlencode "csrf=$install_csrf" "$base/install")" 404
expect "$(status "$base/admin")" 303
expect "$(status "$base/admin/login")" 200
grep -qi 'Content-Security-Policy:' "$headers"
login_csrf="$(csrf)"
expect "$(status -X POST --data 'csrf=wrong' "$base/admin/login")" 403
expect "$(status -X POST --data-urlencode "csrf=$login_csrf" --data 'email=admin@example.test&password=wrong' "$base/admin/login")" 403
expect "$(status -X POST --data-urlencode "csrf=$login_csrf" --data 'email=admin@example.test&password=test-password-12345' "$base/admin/login")" 303
expect "$(status "$base/admin")" 200
logout_csrf="$(csrf)"
expect "$(status "$base/admin/logout")" 405
expect "$(status -X POST --data 'csrf=wrong' "$base/admin/logout")" 403
expect "$(status -X POST --data-urlencode "csrf=$logout_csrf" "$base/admin/logout")" 303
expect "$(status "$base/admin")" 303
expect "$(status "$base/storage/config.json")" 403
expect "$(status "$base/database/schema.sql")" 403
for lang in en fr de nl; do
  path="/$lang/"; [[ "$lang" != en ]] || path="/"
  expect "$(status "$base$path")" 200
  grep -q 'class="hero"' "$body"
done
php tests/office-upgrade.php prepare
# A normal public request must install the release content, without login or a POST.
expect "$(status "$base/contact")" 200
grep -q 'class="contact-offices"' "$body"
grep -q 'Claude Debussylaan 20, 1082 MD Amsterdam' "$body"
php tests/office-upgrade.php verify
for lang in en fr de nl; do
  case "$lang" in en) contact=/contact; heading='Our offices'; country='Netherlands';; fr) contact=/fr/contact; heading='Nos bureaux'; country='Pays-Bas';; de) contact=/de/kontakt; heading='Unsere Standorte'; country='Niederlande';; nl) contact=/nl/contact; heading='Onze kantoren'; country='Nederland';; esac
  expect "$(status "$base$contact")" 200
  grep -q "$heading" "$body"
  grep -q "$country" "$body"
  grep -q 'href="tel:+31202266331"' "$body"
  grep -q 'href="tel:+31308904741"' "$body"
  grep -q 'href="tel:+3233320432"' "$body"
  grep -q 'href="tel:+4969200940066"' "$body"
done
php tests/office-upgrade.php delete
expect "$(status "$base/contact")" 200
! grep -q 'Claude Debussylaan 20, 1082 MD Amsterdam' "$body"
! grep -q 'href="tel:+31308904741"' "$body"
php tests/office-upgrade.php verify-deletion
# Restore the original isolated installation fixture for existing acceptance tests.
php tests/office-upgrade.php reset
expect "$(status "$base/contact")" 200
php tests/office-upgrade.php verify-fresh
php tests/office-upgrade.php prepare-phones
expect "$(status "$base/contact")" 200
php tests/office-upgrade.php verify-phones
php tests/office-upgrade.php reset
expect "$(status "$base/contact")" 200
php tests/office-upgrade.php verify-fresh
php tests/privacy-markets.php
expect "$(status "$base/privacy-preference")" 405
expect "$(status -X POST --data 'csrf=wrong&locale=en&version=1&external=1' "$base/privacy-preference")" 403
for privacy in /privacy /fr/confidentialite /de/datenschutz /nl/privacy; do
  expect "$(status "$base$privacy")" 200
  grep -q 'class="privacy-reading-grid"' "$body"
  grep -q 'id="privacy-privacy-cookies"' "$body"
  grep -q 'id="privacy-privacy-rights"' "$body"
  grep -q 'data-privacy-open' "$body"
done
php tests/web-install.php
expect "$(status "$base/")" 404
php tests/core.php
php tests/upgrade.php prepare
php bin/migrate-admin.php
php tests/upgrade.php verify
for lang in en fr de nl; do
  path="/$lang/"
  [[ "$lang" != en ]] || path="/"
  expect "$(status "$base$path")" 200
  grep -q "Test $lang" "$body"
  grep -q '&lt;script&gt;' "$body"
  ! grep -q '<script>alert' "$body"
done
expect "$(status "$base/fr/a/b")" 404
php tests/admin.php
source tests/admin-http.sh
if [[ "${QUINT_BROWSER_TEST:-0}" == 1 ]]; then QUINT_TEST_ORIGIN="$base" node tests/admin-browser.cjs; fi
php tests/site.php
php tests/investor-platform.php
source tests/site-http.sh
if [[ "${QUINT_BROWSER_TEST:-0}" == 1 ]]; then QUINT_TEST_ORIGIN="$base" node tests/investor-browser.cjs; fi
if [[ "${QUINT_BROWSER_TEST:-0}" == 1 ]]; then QUINT_TEST_ORIGIN="$base" node tests/news-browser.cjs; fi
php tests/automation.php
php tests/news-web.php prepare
expect "$(status "$base/robots.txt")" 200
expect "$(status "$base/not-a-real-page")" 404
php tests/news-web.php untouched
expect "$(status "$base/")" 200
php tests/news-web.php verify
expect "$(status "$base/")" 200
php tests/news-web.php verify
php tests/news-web.php cleanup
php tests/ecb.php
php tests/sec-edgar.php
php tests/sec-edgar-pipeline.php
php tests/european-security-master.php
php tests/european-disclosure-sources.php
php tests/gleif-issuer-directory.php
php tests/european-disclosure-sources.php
php bin/migrate-admin.php
php bin/migrate-admin.php
php tests/site-preview.php
if php bin/preflight.php; then echo 'Unsafe HTTP override was accepted' >&2; exit 1; fi
QUINT_ALLOW_HTTP=0 php bin/preflight.php
if [[ "${QUINT_BROWSER_TEST:-0}" == 1 ]]; then QUINT_TEST_ORIGIN="$base" node tests/site-browser.cjs; fi
source tests/european-http.sh
if [[ "${QUINT_BROWSER_TEST:-0}" == 1 ]]; then
  php tests/ecb-live-preview.php
  QUINT_TEST_ORIGIN="$base" node tests/european-browser.cjs
fi
php bin/scheduler.php
echo "HTTP integration assertions passed"
