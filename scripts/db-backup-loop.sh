#!/bin/sh
# Mentés-loop a compose "backup" service-nek:
# hetente pg_dump -> /backups/fordbonto-YYYYMMDD-HHMM.sql.gz, 30 nap retention.
set -e
mkdir -p /backups
while :; do
    ts=$(date +%Y%m%d-%H%M)
    pg_dump --clean --if-exists "$PGDATABASE" | gzip > "/backups/fordbonto-$ts.sql.gz.tmp"
    mv "/backups/fordbonto-$ts.sql.gz.tmp" "/backups/fordbonto-$ts.sql.gz"
    echo "[backup] kész: fordbonto-$ts.sql.gz" >&2
    find /backups -name 'fordbonto-*.sql.gz' -mtime +"${BACKUP_KEEP_DAYS:-30}" -delete 2>/dev/null || true
    sleep "${BACKUP_INTERVAL:-604800}"
done
