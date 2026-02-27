#!/usr/bin/env bash
set -e

until pg_isready -h database -p 5432 -U app; do
  echo "Waiting for database..."
  sleep 2
done

until [ -f vendor/autoload.php ]; do
  echo "Waiting for app dependencies..."
  sleep 2
done

until php bin/console doctrine:migrations:migrate --no-interaction; do
  echo "Waiting for migrations..."
  sleep 3
done

while true; do
  php bin/console app:verify-vat-daily || true
  php bin/console app:generate-monthly-reports || true
  sleep 86400
done
