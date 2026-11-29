#!/bin/sh
set -eu

if [ ! -t 0 ]; then
    echo 'Run this command with an interactive terminal (-it).' >&2
    exit 2
fi

printf 'Admin email: '
IFS= read -r BOOTSTRAP_ADMIN_EMAIL
printf 'Employee ID: '
IFS= read -r BOOTSTRAP_ADMIN_EMPLOYEE_ID
printf 'First name: '
IFS= read -r BOOTSTRAP_ADMIN_FIRST_NAME
printf 'Last name: '
IFS= read -r BOOTSTRAP_ADMIN_LAST_NAME
printf 'Department: '
IFS= read -r BOOTSTRAP_ADMIN_DEPARTMENT
printf 'Position: '
IFS= read -r BOOTSTRAP_ADMIN_POSITION

restore_terminal() {
    stty echo 2>/dev/null || true
}
trap restore_terminal EXIT HUP INT TERM
printf 'Admin password (input hidden): '
stty -echo
IFS= read -r BOOTSTRAP_ADMIN_PASSWORD
stty echo
printf '\nConfirm password (input hidden): '
stty -echo
IFS= read -r confirm_password
stty echo
printf '\n'
trap - EXIT HUP INT TERM

if [ "$BOOTSTRAP_ADMIN_PASSWORD" != "$confirm_password" ]; then
    echo 'Passwords did not match; no account was created.' >&2
    exit 2
fi

export BOOTSTRAP_ADMIN_EMAIL BOOTSTRAP_ADMIN_PASSWORD BOOTSTRAP_ADMIN_EMPLOYEE_ID
export BOOTSTRAP_ADMIN_FIRST_NAME BOOTSTRAP_ADMIN_LAST_NAME BOOTSTRAP_ADMIN_DEPARTMENT BOOTSTRAP_ADMIN_POSITION
exec php /var/www/html/bin/bootstrap_admin.php
