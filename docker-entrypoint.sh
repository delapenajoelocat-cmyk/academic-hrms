#!/bin/sh
set -eu

if [ -z "${SUPABASE_DB_URL:-}" ]; then
  echo 'ERROR: SUPABASE_DB_URL is required.' >&2
  exit 1
fi

printf '%s\n' 'Checking the Supabase PostgreSQL connection...'
if ! php -r 'require "/var/www/html/config/app.php"; if (!dbReady()) exit(1);'; then
  echo 'ERROR: Supabase PostgreSQL is unavailable or misconfigured.' >&2
  exit 1
fi

if [ -n "${BOOTSTRAP_ADMIN_EMAIL:-}" ] \
  && [ -n "${BOOTSTRAP_ADMIN_PASSWORD:-}" ] \
  && [ -n "${BOOTSTRAP_ADMIN_EMPLOYEE_ID:-}" ] \
  && [ -n "${BOOTSTRAP_ADMIN_FIRST_NAME:-}" ] \
  && [ -n "${BOOTSTRAP_ADMIN_LAST_NAME:-}" ] \
  && [ -n "${BOOTSTRAP_ADMIN_DEPARTMENT:-}" ] \
  && [ -n "${BOOTSTRAP_ADMIN_POSITION:-}" ]; then
  echo 'Creating the configured initial Admin account if none exists...'
  php /var/www/html/bin/bootstrap_admin.php
fi

if ! php -r 'require "/var/www/html/config/app.php"; $db=getDatabaseConnection(); $stmt=$db->prepare("SELECT COUNT(*) FROM employees WHERE role=:role AND account_enabled=true AND status<>:status"); $stmt->execute(["role"=>"Admin","status"=>"Resigned"]); exit((int)$stmt->fetchColumn()>0?0:1);'; then
  echo 'WARNING: No sign-in-capable Admin account exists in Supabase.' >&2
fi

echo 'Supabase PostgreSQL connection is ready.'
exec apache2-foreground
