#!/usr/bin/env bash
# Database backup for Shopify Integration (PostgreSQL via docker compose).
#
# Env overrides:
#   BACKUP_DIR     (default: ./backups relative to repo root)
#   COMPOSE_FILE   (default: infrastructure/docker-compose.prod.yml)
#   DB_USERNAME    (default: shopify)
#   DB_DATABASE    (default: shopify_integration)
#   RETENTION_DAYS (default: 7)
set -euo pipefail
umask 077

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd "$SCRIPT_DIR/../.." && pwd)"

BACKUP_DIR="${BACKUP_DIR:-$REPO_ROOT/backups}"
COMPOSE_FILE="${COMPOSE_FILE:-$REPO_ROOT/infrastructure/docker-compose.prod.yml}"
DB_USERNAME="${DB_USERNAME:-shopify}"
DB_DATABASE="${DB_DATABASE:-shopify_integration}"
RETENTION_DAYS="${RETENTION_DAYS:-7}"
DATE="$(date +%Y%m%d_%H%M%S)"
FINAL_FILE="$BACKUP_DIR/db_${DATE}.sql.gz"
TMP_FILE="$BACKUP_DIR/.db_${DATE}.sql.tmp"

cleanup() {
    rm -f "$TMP_FILE"
}
trap cleanup EXIT

mkdir -p "$BACKUP_DIR"
echo "Starting database backup at $(date)"

docker compose -f "$COMPOSE_FILE" exec -T postgres \
    pg_dump -U "$DB_USERNAME" -d "$DB_DATABASE" > "$TMP_FILE"

gzip -c "$TMP_FILE" > "$FINAL_FILE.tmp"
mv "$FINAL_FILE.tmp" "$FINAL_FILE"

# Verify integrity before declaring success.
gzip -t "$FINAL_FILE"
(cd "$BACKUP_DIR" && sha256sum "$(basename "$FINAL_FILE")" > "$(basename "$FINAL_FILE").sha256")

# Remove backups older than the retention window.
find "$BACKUP_DIR" -name 'db_*.sql.gz' -mtime "+$RETENTION_DAYS" -delete
find "$BACKUP_DIR" -name 'db_*.sql.gz.sha256' -mtime "+$RETENTION_DAYS" -delete

echo "Backup completed: $FINAL_FILE"
echo "Checksum: $FINAL_FILE.sha256"
du -h "$FINAL_FILE" | cut -f1
