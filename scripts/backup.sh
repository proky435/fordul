#!/bin/sh
# Kézi/cron mentés VPS-en — a futó compose DB-ből tömörített pg_dump.
# Cron-példa (hetente, vasárnap 03:00):
#   0 3 * * 0 /opt/fordul/scripts/backup.sh >> /var/log/fordul-backup.log 2>&1
set -e
DIR="$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)"
cd "$DIR"
mkdir -p backups
TS=$(date +%Y%m%d-%H%M)
docker compose exec -T db pg_dump -U ford --clean --if-exists fordbonto | gzip > "backups/fordbonto-$TS.sql.gz.tmp"
mv "backups/fordbonto-$TS.sql.gz.tmp" "backups/fordbonto-$TS.sql.gz"
find backups -name 'fordbonto-*.sql.gz' -mtime +30 -delete 2>/dev/null || true
echo "Kész: backups/fordbonto-$TS.sql.gz"
