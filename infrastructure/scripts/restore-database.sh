#!/usr/bin/env bash
# Database restore for Shopify Integration (PostgreSQL via docker compose).
#
# Safety: creates a pre-restore backup, verifies the gzip + checksum,
# requires typed confirmation ("yes") unless CONFIRM_RESTORE=yes, and
# restores in a single transaction with ON_ERROR_STOP.
#
# Env overrides:
#   COMPOSE_FILE   (default: infrastructure/docker-compose.prod.yml)
#   DB_USERNAME    (default: shopify)
#   DB_DATABASE    (default: shopify_integration)
#   BACKUP_DIR     (default: ./backups relative to repo root)
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd "$SCRIPT_DIR/../.." && pwd)"

COMPOSE_FILE="${COMPOSE_FILE:-$REPO_ROOT/infrastructure/docker-compose.prod.yml}"
DB_USERNAME="${DB_USERNAME:-shopify}"
DB_DATABASE="${DB_DATABASE:-shopify_integration}"
BACKUP_DIR="${BACKUP_DIR:-$REPO_ROOT/backups}"

if [ "$#" -ne 1 ]; then
    echo "Usage: $0 <backup_file.sql.gz>" >&2
    echo "Example: $0 $BACKUP_DIR/db_20240101_120000.sql.gz" >&2
    exit 1
fi

BACKUP_FILE="$1"
[ -f "$BACKUP_FILE" ] || { echo "Error: backup file not found: $BACKUP_FILE" >&2; exit 1; }

echo "WARNING: this will overwrite database '$DB_DATABASE'!"
if [ "${CONFIRM_RESTORE:-}" != "yes" ]; then
    read -r -p "Type 'yes' to continue: " CONFIRM
    [ "$CONFIRM" = "yes" ] || { echo "Restore cancelled."; exit 0; }
fi

case "$BACKUP_FILE" in
    *.sql.gz)
        gzip -t "$BACKUP_FILE" || { echo "Error: corrupt gzip file" >&2; exit 1; }
        if [ -f "$BACKUP_FILE.sha256" ]; then
            (cd "$(dirname "$BACKUP_FILE")" && sha256sum -c "$(basename "$BACKUP_FILE").sha256")
        fi
        ;;
esac

echo "Creating pre-restore backup..."
BACKUP_DIR="$BACKUP_DIR" COMPOSE_FILE="$COMPOSE_FILE" DB_USERNAME="$DB_USERNAME" DB_DATABASE="$DB_DATABASE" \
    "$SCRIPT_DIR/backup-database.sh"

TMP_FILE=""
cleanup() { [ -n "$TMP_FILE" ] && rm -f "$TMP_FILE"; }
trap cleanup EXIT

if [[ "$BACKUP_FILE" == *.gz ]]; then
    TMP_FILE="$(mktemp)"
    gunzip -c "$BACKUP_FILE" > "$TMP_FILE"
    SQL_FILE="$TMP_FILE"
else
    SQL_FILE="$BACKUP_FILE"
fi

echo "Dropping and recreating database '$DB_DATABASE'..."
# Terminate lingering connections, then DROP ... WITH (FORCE) (PG 13+).
docker compose -f "$COMPOSE_FILE" exec -T postgres \
    psql -U "$DB_USERNAME" -d postgres -v ON_ERROR_STOP=1 \
    -c "DROP DATABASE IF EXISTS \"$DB_DATABASE\" WITH (FORCE);"
docker compose -f "$COMPOSE_FILE" exec -T postgres \
    psql -U "$DB_USERNAME" -d postgres -v ON_ERROR_STOP=1 \
    -c "CREATE DATABASE \"$DB_DATABASE\";"

echo "Restoring data..."
docker compose -f "$COMPOSE_FILE" exec -T postgres \
    psql -U "$DB_USERNAME" -d "$DB_DATABASE" -v ON_ERROR_STOP=1 --single-transaction < "$SQL_FILE"

echo "Database restore completed at $(date)"
