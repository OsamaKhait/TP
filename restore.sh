#!/bin/bash

POSTGRES_FILE=${1:-"./data/skillhub.sql"}
MONGO_DIR=${2:-""}

echo "Restauration PostgreSQL..."
if [ -f "$POSTGRES_FILE" ]; then
    cat "$POSTGRES_FILE" | docker exec -i skillhub_postgres psql -U skillhub_user -d skillhub
    echo "PostgreSQL restauré"
else
    echo "Fichier $POSTGRES_FILE non trouvé"
fi

if [ -d "$MONGO_DIR" ]; then
    echo "Restauration MongoDB..."
    docker cp "$MONGO_DIR" skillhub_mongo:/tmp/mongo_restore
    docker exec skillhub_mongo mongorestore -u mongo_user -p mongo_secret_pwd --authenticationDatabase admin --db skillhub_logs --drop /tmp/mongo_restore/skillhub_logs
    docker exec skillhub_mongo rm -rf /tmp/mongo_restore
    echo "MongoDB restauré"
fi

echo "Restauration terminée"
