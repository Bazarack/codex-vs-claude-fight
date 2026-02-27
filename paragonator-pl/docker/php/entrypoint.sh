#!/usr/bin/env bash
set -e

until pg_isready -h database -p 5432 -U app; do
  echo "Waiting for database..."
  sleep 2
done

if [ ! -f composer.lock ]; then
  echo "composer.lock is missing. Generate it once using: composer update -W"
  exit 1
fi

composer install --no-interaction --prefer-dist --no-progress
php bin/console doctrine:database:create --if-not-exists || true
php bin/console doctrine:migrations:migrate --no-interaction
php -S 0.0.0.0:8000 -t public
