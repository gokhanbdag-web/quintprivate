#!/usr/bin/env bash
# Sourced by integration.sh after Core assertions, using the same clean DB/server.
# Preserve strict assertions while reporting the exact failing HTTP assertion.
trap 'rc=$?; printf "Admin HTTP failure at %s:%s (exit %s): %s\\n" "${BASH_SOURCE[0]}" "${LINENO}" "$rc" "$BASH_COMMAND" >&2; printf "Last response: "; head -1 "$headers" 2>/dev/null || true; tail -20 "$QUINT_STORAGE_DIR/server.log" >&2' ERR
expect "$(status "$base/admin/login")" 200
login_csrf="$(csrf)"
expect "$(status -X POST --data-urlencode "csrf=$login_csrf" --data 'email=admin@example.test&password=test-password-12345' "$base/admin/login")" 303
for section in pages blocks menus header footer categories news rss markets templates legal offices office-phones form-labels strings identity appearance forms translation news-settings market-settings smtp seo users roles callback contact audit automation site-maintenance; do
  expect "$(status "$base/admin/$section")" 200
  grep -q 'panel-sidebar' "$body"
done
expect "$(status "$base/admin/european-markets")" 404
expect "$(status "$base/admin/offices")" 200
for section in research fundamentals events reports; do expect "$(status "$base/admin/$section")" 200; done
# The preceding section checks overwrite the shared response body; reload offices
# before asserting its records so this check always examines the intended page.
expect "$(status "$base/admin/offices")" 200
grep -q 'united-kingdom' "$body"
! grep -q 'Import initial offices' "$body"
token="$(csrf)"
expect "$(status -X POST --data 'csrf=wrong&action=import-offices' "$base/admin/offices")" 403
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=import-offices' "$base/admin/offices")" 303
expect "$(status "$base/admin/offices")" 200
grep -q 'united-kingdom' "$body"
! grep -q 'Import initial offices' "$body"
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=import-offices' "$base/admin/offices")" 303
expect "$(status "$base/admin/offices/new")" 200
token="$(csrf)"
args=(--data-urlencode "csrf=$token" --data 'action=save&record_key=http-office&enabled=1&sort_order=1' --data-urlencode 'data[address]=<script>office-test</script>' --data-urlencode 'data[phone]=+44 (0) 20 1234 5678')
for lang in en fr de nl; do args+=(--data-urlencode "t[$lang][title]=HTTP office $lang"); done
expect "$(status -X POST "${args[@]}" "$base/admin/offices/new")" 303
office_location="$(sed -n 's/^[Ll]ocation: //p' "$headers" | tr -d '\r')"
expect "$(status "$base$office_location")" 200
grep -q 'HTTP office fr' "$body"
grep -q '&lt;script&gt;office-test&lt;/script&gt;' "$body"
expect "$(status -X POST --data 'csrf=wrong&action=delete' "$base${office_location%%\?*}")" 403
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=delete' "$base${office_location%%\?*}")" 303
expect "$(status "$base${office_location%%\?*}")" 404
expect "$(status "$base/admin/rss")" 200
grep -q 'Finance RSS source catalog' "$body"
token="$(csrf)"
expect "$(status -X POST --data 'csrf=wrong&action=catalog-add&catalog_key=ecb' "$base/admin/rss")" 403
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=catalog-add&catalog_key=invalid' "$base/admin/rss")" 400
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=catalog-add&catalog_key=ecb' "$base/admin/rss")" 303
rss_location="$(sed -n 's/^[Ll]ocation: //p' "$headers" | tr -d '\r')"
php tests/upgrade.php pre-drafts
for route in /admin/rss "$rss_location" /admin/news-settings /admin/automation /admin/news; do
  expect "$(status "$base$route")" 200
  grep -q 'Translation draft storage is missing' "$body"
done
expect "$(status -X POST --data 'csrf=wrong&action=install-news-drafts' "$base/admin/automation")" 403
expect "$(status "$base/admin/automation")" 200
grep -q 'Translation draft storage is missing' "$body"
token="$(csrf)"
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=run-news' "$base/admin/automation")" 400
for attempt in 1 2; do
  expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=install-news-drafts' "$base/admin/automation")" 303
done
for route in /admin/rss "$rss_location" /admin/news-settings /admin/automation /admin/news; do
  expect "$(status "$base$route")" 200
  if grep -q 'Translation draft storage is missing' "$body"; then exit 1; fi
done
echo 'Legacy RSS and news admin HTTP recovery passed'
expect "$(status "$base$rss_location")" 200
grep -q 'Test feed and preview' "$body"
grep -q 'Last successful import for saved configuration' "$body"
grep -q 'Apply official license preset' "$body"
token="$(csrf)"
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=catalog-preset' "$base${rss_location%%\?*}")" 400
expect "$(status -X POST --data 'csrf=wrong&action=catalog-preset&confirm_reset=1' "$base${rss_location%%\?*}")" 403
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=catalog-preset&confirm_reset=1' "$base${rss_location%%\?*}")" 303
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=save&record_key=ecb&sort_order=33&data[rights]=1&data[license_notes]=&data[license_url]=&data[url]=https://www.ecb.europa.eu/rss/press.html&t[en][title]=RetainedDraftTitle' "$base${rss_location%%\?*}")" 400
grep -q 'Your submitted values are retained below' "$body"
grep -q 'RetainedDraftTitle' "$body"
expect "$(status "$base$rss_location")" 200
! grep -q 'RetainedDraftTitle' "$body"
token="$(csrf)"
expect "$(status -X POST --data 'csrf=wrong&action=probe' "$base${rss_location%%\?*}")" 403
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=catalog-add&catalog_key=ecb' "$base/admin/rss")" 303
test "$(sed -n 's/^[Ll]ocation: //p' "$headers" | tr -d '\r')" = "$rss_location"
expect "$(status "$base/admin/automation")" 200
grep -q 'Run News Import Now' "$body"
grep -q 'Pending translation drafts' "$body"
! grep -q 'Reset daily news quota' "$body"
token="$(csrf)"
expect "$(status -X POST --data 'csrf=wrong&action=reset-news-quota&confirm_reset=1' "$base/admin/automation")" 403
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=reset-news-quota' "$base/admin/automation")" 400
expect "$(status "$base/admin/automation")" 200
grep -q 'Review incomplete imported news' "$body"
token="$(csrf)"
expect "$(status -X POST --data 'csrf=wrong&action=review-news' "$base/admin/automation")" 403
expect "$(status -X POST --data 'csrf=wrong&action=run-news' "$base/admin/automation")" 403
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=run-news' "$base/admin/automation")" 303
expect "$(status "$base/admin/automation")" 200
grep -q 'Enable automatic news in News automation settings first' "$body"
expect "$(status -X POST --data 'csrf=wrong&action=run-news&mode=background' "$base/admin/automation")" 403
(
  php -S 127.0.0.1:8107 tests/router.php >"$QUINT_STORAGE_DIR/news-server.log" 2>&1 &
  news_pid=$!
  trap 'kill "$news_pid" 2>/dev/null || true' EXIT
  curl --retry 5 --retry-connrefused --retry-delay 1 -fsS -o /dev/null http://127.0.0.1:8107/robots.txt
  printf '%s' "$token" | php tests/news-concurrency.php
)
expect "$(status "$base/admin/automation")" 200
grep -q 'data-run-news' "$body"
expect "$(status "$base/admin/site-maintenance")" 200
token="$(csrf)"
expect "$(status -X POST --data 'csrf=wrong&action=origin&origin=https%3A%2F%2Fexample.test' "$base/admin/site-maintenance")" 403
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=origin&origin=https%3A%2F%2Fexample.test%2Fpath' "$base/admin/site-maintenance")" 400
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=origin&origin=https%3A%2F%2Fquint.kodvadisi.com.tr' "$base/admin/site-maintenance")" 303
for section in pages blocks menus header footer categories news rss markets templates legal offices office-phones form-labels strings research fundamentals events reports users roles; do
  expect "$(status "$base/admin/$section/new")" 200
  grep -q 'name="action" value="save"' "$body"
done
expect "$(status "$base/admin/pages/new")" 200
token="$(csrf)"
expect "$(status -X POST --data 'csrf=wrong&action=save' "$base/admin/pages/new")" 403
args=(--data-urlencode "csrf=$token" --data 'action=save&record_key=http-page&enabled=1')
for lang in en fr de nl; do
  args+=(--data-urlencode "t[$lang][slug]=http-page-$lang" --data-urlencode "t[$lang][title]=HTTP $lang" --data-urlencode "t[$lang][body]=<script>test</script>")
done
expect "$(status -X POST "${args[@]}" "$base/admin/pages/new")" 303
location="$(sed -n 's/^[Ll]ocation: //p' "$headers" | tr -d '\r')"
expect "$(status "$base$location")" 200
grep -q 'HTTP fr' "$body"
for lang in en fr de nl; do
  prefix="/$lang"; [[ "$lang" != en ]] || prefix=""
  expect "$(status "$base$prefix/http-page-$lang")" 200
  grep -q "HTTP $lang" "$body"
  grep -q '&lt;script&gt;' "$body"
done
expect "$(status "$base/admin/translation")" 200
token="$(csrf)"
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=save&data[enabled]=1&data[region]=westeurope&data[monthly_limit]=2000001&data[api_key]=test-http-secret' "$base/admin/translation")" 400
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=save&data[enabled]=1&data[region]=westeurope&data[monthly_limit]=1000000&data[api_key]=test-http-secret' "$base/admin/translation")" 303
expect "$(status "$base/admin/translation")" 200
! grep -q 'test-http-secret' "$body"
grep -q 'Configured' "$body"
expect "$(status "$base/admin/identity")" 200
token="$(csrf)"
printf '%s' 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+lmZsAAAAASUVORK5CYII=' | base64 -d > "$QUINT_STORAGE_DIR/pixel.png"
printf '<?php echo 1;' > "$QUINT_STORAGE_DIR/not-image.php"
expect "$(status -F "csrf=$token" -F 'action=upload' -F 'slot=logo' -F "image=@$QUINT_STORAGE_DIR/not-image.php" "$base/admin/identity")" 400
expect "$(status -F "csrf=$token" -F 'action=upload' -F 'slot=logo' -F "image=@$QUINT_STORAGE_DIR/pixel.png" "$base/admin/identity")" 303
expect "$(status "$base/media/logo/png")" 200
grep -qi 'Content-Type: image/png' "$headers"
expect "$(status "$base/media/logo/php")" 404
expect "$(status "$base/storage/settings.key")" 403
expect "$(status "$base/admin/roles/new")" 200
token="$(csrf)"
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=save&name=web-editor&grants[]=content.manage' "$base/admin/roles/new")" 303
role_location="$(sed -n 's/^[Ll]ocation: //p' "$headers" | tr -d '\r')"
role_id="$(printf '%s' "$role_location" | sed -n 's|/admin/roles/\([0-9]*\).*|\1|p')"
test -n "$role_id"
expect "$(status "$base/admin/users/new")" 200
token="$(csrf)"
expect "$(status -X POST --data-urlencode "csrf=$token" --data-urlencode "role_id=$role_id" --data 'action=save&email=web-editor@example.test&active=1&password=editor-test-password' "$base/admin/users/new")" 303
expect "$(status "$base/admin")" 200
token="$(csrf)"
expect "$(status -X POST --data-urlencode "csrf=$token" "$base/admin/logout")" 303
expect "$(status "$base/admin/login")" 200
token="$(csrf)"
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'email=web-editor@example.test&password=editor-test-password' "$base/admin/login")" 303
expect "$(status "$base/admin/pages")" 200
expect "$(status "$base/admin/offices")" 200
expect "$(status "$base/admin/office-phones")" 200
for section in users roles rss translation smtp identity callback contact audit automation; do expect "$(status "$base/admin/$section")" 403; done
expect "$(status "$base/admin/pages/new")" 200
token="$(csrf)"
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=save&data[enabled]=0' "$base/admin/translation")" 403
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=run-news' "$base/admin/automation")" 403
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=review-news' "$base/admin/automation")" 403
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=reset-news-quota&confirm_reset=1' "$base/admin/automation")" 403
expect "$(status -X POST --data-urlencode "csrf=$token" --data 'action=catalog-add&catalog_key=ecb' "$base/admin/rss")" 403
expect "$(status -X POST --data-urlencode "csrf=$token" "$base/admin/logout")" 303
echo "Admin HTTP and access-control assertions passed"

