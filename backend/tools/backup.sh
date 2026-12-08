#!/bin/sh
# Linux / hosting backup.  Usage:  DB_USER=user DB_PASS=pass DB_NAME=dbname sh tools/backup.sh
# Keeps the last 14 backups in ~/lankabus_backups (outside public_html).
set -e
DIR="${BACKUP_DIR:-$HOME/lankabus_backups}"; mkdir -p "$DIR"
F="$DIR/lankabus_$(date +%F_%H%M).sql.gz"
mysqldump -u "${DB_USER:-root}" ${DB_PASS:+-p"$DB_PASS"} --single-transaction --routines "${DB_NAME:-lankabus}" | gzip > "$F"
ls -1t "$DIR"/lankabus_*.sql.gz | tail -n +15 | xargs -r rm --
echo "Backup saved: $F"
# Restore:  gunzip < FILE.sql.gz | mysql -u USER -p DBNAME
# Weekly cron (cPanel > Cron Jobs):  0 2 * * 0  DB_USER=u DB_PASS=p DB_NAME=d sh $HOME/public_html/lankabus-finder/backend/tools/backup.sh
