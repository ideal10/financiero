#!/bin/sh
set -e

# Runs once, on a fresh financiero-dev-db volume (mariadb image init hook).
# Creates the central tenant registry next to the tenant DB, and lets the dev
# user reach restored production dumps, which keep their original
# u657666394_* names so their legacy cross-DB queries still resolve.
mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" <<SQL
CREATE DATABASE IF NOT EXISTS \`$CENTRAL_DB_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON \`$CENTRAL_DB_DATABASE\`.* TO '$MARIADB_USER'@'%';
GRANT ALL PRIVILEGES ON \`u657666394\\_%\`.* TO '$MARIADB_USER'@'%';
SQL
