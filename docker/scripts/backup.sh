#!/bin/sh
set -eu

# Usage: docker/scripts/backup.sh [output-directory]
# Creates a custom-format PostgreSQL dump inside the repository's ignored backups directory.

output_dir="${1:-backups}"
timestamp="$(date +%Y%m%d-%H%M%S)"
filename="${output_dir}/cmms-${timestamp}.dump"

mkdir -p "$output_dir"

docker compose exec -T db sh -c \
    'pg_dump --username="$POSTGRES_USER" --dbname="$POSTGRES_DB" --format=custom --no-owner --no-privileges' \
    > "$filename"

echo "Backup written to $filename"
