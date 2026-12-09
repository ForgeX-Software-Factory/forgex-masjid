#!/usr/bin/env bash
# Post-deployment smoke test for the ForgeX Masjid API (and optionally the
# admin dashboard). Read-only: it sends no credentials and changes no data.
#
#   scripts/smoke-test.sh https://api.staging.example.org [https://admin.staging.example.org]
#
# Exits non-zero on the first group of failures so a pipeline can stop a rollout.
set -euo pipefail

API="${1:?usage: smoke-test.sh <api-base-url> [admin-url]}"
ADMIN="${2:-}"
API="${API%/}"
failures=0
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

pass() { printf '  ok    %s\n' "$1"; }
fail() { printf '  FAIL  %s\n' "$1"; failures=$((failures + 1)); }

# fetch <name> <url> [curl args...]: writes body to $tmp/<name>.body and headers to $tmp/<name>.head,
# prints the status code.
fetch() {
  local name="$1" url="$2"
  shift 2
  local code
  : >"$tmp/$name.body"
  : >"$tmp/$name.head"
  code=$(curl -sS --max-time 15 -o "$tmp/$name.body" -D "$tmp/$name.head" -w '%{http_code}' "$@" "$url") || true
  echo "${code:-000}"
}

expect_status() {
  local label="$1" want="$2" got="$3"
  if [ "$got" = "$want" ]; then pass "$label ($got)"; else fail "$label: expected $want, got $got"; fi
}

has_header() {
  local name="$1" pattern="$2"
  grep -qiE "^$pattern" "$tmp/$name.head"
}

echo "API $API"

status=$(fetch up "$API/up")
expect_status "health check /up" 200 "$status"

status=$(fetch mosques "$API/api/v1/mosques")
expect_status "public mosque directory" 200 "$status"
if grep -q '"data"' "$tmp/mosques.body" && grep -q '"meta"' "$tmp/mosques.body"; then
  pass "directory is a paginated envelope"
else
  fail "directory body is not a paginated envelope"
fi

for header in 'x-content-type-options: nosniff' 'x-frame-options: deny' 'referrer-policy: no-referrer' "content-security-policy: default-src 'none'"; do
  if has_header mosques "$header"; then pass "header $header"; else fail "missing header $header"; fi
done
if [ ! -s "$tmp/mosques.head" ]; then fail "no response headers to inspect"; elif has_header mosques 'x-powered-by:'; then fail "X-Powered-By is exposed"; else pass "no X-Powered-By"; fi
if has_header mosques 'server: .*[0-9]'; then fail "Server header discloses a version"; else pass "Server header hides version"; fi
case "$API" in
  https://*)
    if has_header mosques 'strict-transport-security:'; then pass "HSTS on HTTPS"; else fail "missing Strict-Transport-Security"; fi
    plain="http://${API#https://}"
    status=$(fetch plain "$plain/up")
    case "$status" in 301|302|307|308|000) pass "plain HTTP not served directly ($status)" ;; *) fail "plain HTTP served with $status" ;; esac
    ;;
  *) echo "  note  not HTTPS: skipping HSTS and redirect checks (staging and production must use HTTPS)" ;;
esac

status=$(fetch missing "$API/api/v1/mosques/smoke-test-missing-mosque")
expect_status "unknown mosque" 404 "$status"
if grep -q '"error":{"code":"NOT_FOUND"' "$tmp/missing.body"; then pass "error envelope with code"; else fail "404 body is not the error envelope"; fi

for path in /api/v1/me /api/v1/admin/mosques /api/v1/me/mosques; do
  status=$(fetch protected "$API$path")
  expect_status "anonymous $path rejected" 401 "$status"
done
status=$(fetch forged "$API/api/v1/me" -H 'Authorization: Bearer not.a.jwt')
expect_status "malformed bearer token rejected" 401 "$status"
if has_header forged 'cache-control: .*no-store'; then pass "authenticated responses are no-store"; else fail "bearer responses are cacheable"; fi

status=$(fetch cors "$API/api/v1/mosques" -H 'Origin: https://evil.example' -X OPTIONS -H 'Access-Control-Request-Method: GET')
if [ "$status" = 000 ]; then fail "CORS preflight got no response"; elif has_header cors 'access-control-allow-origin: (\*|https://evil\.example)'; then fail "CORS allows an unknown origin"; else pass "CORS rejects unknown origins"; fi

if [ -n "$ADMIN" ]; then
  ADMIN="${ADMIN%/}"
  echo "Admin $ADMIN"
  status=$(fetch admin "$ADMIN/")
  expect_status "admin index" 200 "$status"
  status=$(fetch admin_deep "$ADMIN/mosques/some-id")
  expect_status "admin SPA fallback" 200 "$status"
  if has_header admin "content-security-policy: default-src 'self'"; then pass "admin CSP"; else fail "admin missing CSP"; fi
  if has_header admin 'x-frame-options: deny'; then pass "admin framing denied"; else fail "admin can be framed"; fi
  status=$(fetch admin_env "$ADMIN/.env")
  case "$status" in 403|404) pass "admin does not serve dotfiles ($status)" ;; *) fail "admin served /.env with $status" ;; esac
fi

if [ "$failures" -gt 0 ]; then
  echo "Smoke test FAILED: $failures check(s)."
  exit 1
fi
echo "Smoke test passed."
