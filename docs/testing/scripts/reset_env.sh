#!/bin/bash
# Fresh test database exactly as a new Docker install creates it, plus the test data.
# Usage: reset_env.sh <db> <slims_root> <install_dir> <admin_pass_file>
set -e
DB=$1; ROOT=$2; INST=$3; PASSF=$4
mysql -e "DROP DATABASE IF EXISTS $DB; CREATE DATABASE $DB; DROP DATABASE IF EXISTS ${DB}_restore"
mysql "$DB" < "$INST/senayan.sql"
mysql "$DB" < "$INST/sampledata.sql"
# first-start admin password, as entrypoint.sh does
ADMIN_PASS=$(openssl rand -base64 12 | tr -dc 'A-Za-z0-9' | head -c 16)
printf '%s' "$ADMIN_PASS" > "$PASSF"; chmod 600 "$PASSF"
H=$(ADMIN_PASS=$ADMIN_PASS php -r 'echo password_hash(getenv("ADMIN_PASS"), PASSWORD_BCRYPT);')
mysql "$DB" -e "UPDATE user SET passwd='$H' WHERE username='admin'"
find "$ROOT/files/backup" -name '*.tar.gz' -delete
rm -f "$ROOT/repository/test-guide.pdf"
"$(dirname "$0")/fixtures.sh" "$DB" "$ROOT"
