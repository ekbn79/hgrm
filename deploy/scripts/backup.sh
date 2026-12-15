#!/bin/sh
# Daily database + uploaded-files backup (TOR: routine daily back-ups, archived and mirrored).
# Cron example (02:00 every day):  0 2 * * * /opt/hgrm/deploy/scripts/backup.sh >> /var/log/hgrm-backup.log 2>&1
# Set BACKUP_MIRROR (e.g. user@backup-server:/srv/hgrm) to copy each backup to a second server with rsync.
set -eu
cd "$(dirname "$0")/../.."
. ./.env
STAMP=$(date +%Y%m%d-%H%M%S)
DEST=${BACKUP_DIR:-/var/backups/hgrm}
KEEP_DAYS=${BACKUP_KEEP_DAYS:-30}
mkdir -p "$DEST"

docker compose exec -T db sh -c 'exec mysqldump --single-transaction --routines --triggers -u root -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' \
  | gzip > "$DEST/hgrm-db-$STAMP.sql.gz"
docker compose exec -T app tar -C /var/www/html/storage/app -czf - . > "$DEST/hgrm-files-$STAMP.tar.gz"

# Encrypt at rest when a passphrase file is provided
if [ -n "${BACKUP_PASSPHRASE_FILE:-}" ]; then
  for f in "$DEST/hgrm-db-$STAMP.sql.gz" "$DEST/hgrm-files-$STAMP.tar.gz"; do
    openssl enc -aes-256-cbc -pbkdf2 -salt -in "$f" -out "$f.enc" -pass file:"$BACKUP_PASSPHRASE_FILE" && rm "$f"
  done
fi

find "$DEST" -name 'hgrm-*' -mtime +"$KEEP_DAYS" -delete
[ -n "${BACKUP_MIRROR:-}" ] && rsync -a "$DEST/" "$BACKUP_MIRROR/"
echo "$(date) backup $STAMP done"
