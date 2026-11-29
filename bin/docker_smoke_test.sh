#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://localhost:${WEB_PORT:-8080}}"
CURL=(curl --fail --silent --show-error --max-time 15)

echo "[1/5] Checking landing page: ${BASE_URL}/"
headers="$(${CURL[@]} -D - -o /tmp/agnes_landing.html "${BASE_URL}/")"
grep -qi '^HTTP/.* 200' <<<"$headers"
for header in 'X-Content-Type-Options: nosniff' 'X-Frame-Options: SAMEORIGIN' 'Referrer-Policy: strict-origin-when-cross-origin' 'Content-Security-Policy:'; do
  grep -qi "^${header}" <<<"$headers" || { echo "Missing security header: ${header}" >&2; exit 1; }
done
grep -q 'St. Agnes Academy' /tmp/agnes_landing.html

echo '[2/5] Checking secure-MVP static verification'
docker compose exec -T web php bin/verify_secure_mvp.php >/tmp/agnes_secure.txt
cat /tmp/agnes_secure.txt

echo '[3/5] Checking module coverage'
docker compose exec -T web php bin/verify_modules.php >/tmp/agnes_modules.txt
cat /tmp/agnes_modules.txt

echo '[4/5] Checking database-backed dashboard'
docker compose exec -T web php bin/verify_dashboard.php dashboard

echo '[5/6] Checking UI, edit controls, live feed coverage, and database guardrails'
docker compose exec -T web php bin/verify_ui_integrity.php

echo '[6/6] Checking Supabase/Vercel bridge configuration files'
docker compose exec -T web php bin/verify_supabase.php

echo 'Docker localhost MVP smoke test: PASS'
