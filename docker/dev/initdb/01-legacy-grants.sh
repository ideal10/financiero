#!/bin/sh
set -e

# Runs once, on a fresh financiero-dev-db volume (mariadb image init hook).
# Lets the dev user reach restored production dumps, which keep their
# original u657666394_* names so their legacy cross-DB queries still
# resolve. The DB named by DB_DATABASE (the tenant DB, or the central
# registry with TENANCY_ENABLED=true) is created by the image itself.
# root already has every privilege; nothing to grant.
[ "$MARIADB_USER" = root ] && exit 0

mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" <<SQL
GRANT ALL PRIVILEGES ON \`u657666394\\_%\`.* TO '$MARIADB_USER'@'%';
SQL
