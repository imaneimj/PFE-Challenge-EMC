#!/bin/sh
set -e
cd /var/www/html

echo "[entrypoint] Attente de MySQL..."
i=0
until php bin/console dbal:run-sql "SELECT 1" >/dev/null 2>&1; do
  i=$((i+1))
  if [ "$i" -ge 40 ]; then
    echo "[entrypoint] MySQL injoignable apres 80 secondes."
    exit 1
  fi
  sleep 2
done

echo "[entrypoint] Migrations..."
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

if [ "${LOAD_DEMO_DATA:-1}" = "1" ]; then
  N=$(php bin/console dbal:run-sql "SELECT COUNT(*) FROM utilisateur" 2>/dev/null | grep -Eo '[0-9]+' | tail -1)
  if [ "${N:-0}" = "0" ]; then
    echo "[entrypoint] Base vide : chargement des donnees de demonstration..."
    php bin/console doctrine:fixtures:load --no-interaction
  else
    echo "[entrypoint] Donnees deja presentes : chargement ignore."
  fi
fi

chown -R www-data:www-data var
echo "[entrypoint] Application prete sur http://localhost:8080"
exec apache2-foreground