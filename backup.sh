#!/bin/bash

BACKUP_DIR="./backups"
DATE=$(date +%Y%m%d_%H%M%S)

mkdir -p "$BACKUP_DIR"

echo "Sauvegarde PostgreSQL..."
docker exec skillhub_postgres pg_dump -U skillhub_user -d skillhub > "$BACKUP_DIR/postgres_$DATE.sql"

echo "Sauvegarde MongoDB..."
docker exec skillhub_mongo mongodump -u mongo_user -p mongo_secret_pwd --authenticationDatabase admin --db skillhub_logs --out /tmp/mongo_backup
docker cp skillhub_mongo:/tmp/mongo_backup "$BACKUP_DIR/mongo_$DATE"
docker exec skillhub_mongo rm -rf /tmp/mongo_backup

echo "Sauvegarde terminée dans $BACKUP_DIR"
