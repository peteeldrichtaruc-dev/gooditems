#!/usr/bin/env bash
# Nightly database backup (docs/DEPLOYMENT-EC2.md, "Backups").
# Cron:  15 3 * * * /home/ubuntu/gooditems/scripts/backup-db.sh >> /home/ubuntu/backups/backup.log 2>&1
#
# Writes a gzipped mysqldump to /home/ubuntu/backups, keeps 7 days, and copies it
# off the server with rclone when BACKUP_RCLONE_REMOTE is set in .env.
set -euo pipefail

cd "$(dirname "$0")/.."

BACKUP_DIR="${BACKUP_DIR:-/home/ubuntu/backups}"
KEEP_DAYS="${KEEP_DAYS:-7}"
env_value() { grep -E "^$1=" .env | tail -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }

DB_NAME="$(env_value DB_DATABASE)"
REMOTE="$(env_value BACKUP_RCLONE_REMOTE || true)"
FILE="${BACKUP_DIR}/${DB_NAME}-$(date -u +%Y%m%d-%H%M%S).sql.gz"

mkdir -p "${BACKUP_DIR}"

# The password stays inside the mysql container (its own MYSQL_ROOT_PASSWORD).
docker compose -f compose.prod.yaml exec -T mysql sh -c \
    'exec mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" --single-transaction --quick --routines --triggers --no-tablespaces "$MYSQL_DATABASE"' \
    | gzip -9 > "${FILE}.part"
mv "${FILE}.part" "${FILE}"
echo "$(date -u +%FT%TZ) saved ${FILE} ($(du -h "${FILE}" | cut -f1))"

find "${BACKUP_DIR}" -name "${DB_NAME}-*.sql.gz" -mtime +"$((KEEP_DAYS - 1))" -delete

if [ -n "${REMOTE}" ]; then
    if command -v rclone > /dev/null; then
        rclone copy "${FILE}" "${REMOTE}" && echo "copied to ${REMOTE}"
    else
        echo "BACKUP_RCLONE_REMOTE is set but rclone isn't installed; kept on the server only." >&2
    fi
fi
