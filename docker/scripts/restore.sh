#!/bin/sh
set -eu

# Usage: docker/scripts/restore.sh <backup-file> [target-database]
# Restores a custom-format dump into a separate database by default, so the live database is not overwritten.

backup_file="${1:?Usage: restore.sh <backup-file> [target-database]}"
target_database="${2:-cmms_restore_$(date +%Y%m%d%H%M%S)}"

if [ ! -f "$backup_file" ]; then
    echo "Backup file not found: $backup_file" >&2
    exit 1
fi

echo "Creating database ${target_database}..."
docker compose exec -T db sh -c '
    psql --username="$POSTGRES_USER" --dbname=postgres -v ON_ERROR_STOP=1 \
        -c "CREATE DATABASE \"$1\" OWNER \"$POSTGRES_USER\""
' sh "$target_database"

echo "Restoring ${backup_file} into ${target_database}..."
docker compose exec -T db sh -c \
    "pg_restore --username=\"\$POSTGRES_USER\" --dbname=\"${target_database}\" --no-owner --no-privileges" \
    < "$backup_file"

echo "Restore complete. Verify with a read-only query before promoting this database."
