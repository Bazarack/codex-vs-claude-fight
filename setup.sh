#!/bin/bash
set -e

echo "=== Paragonator PL - Setup ==="

# Build and start containers
echo ">> Building and starting containers..."
docker compose up -d --build

# Wait for database
echo ">> Waiting for database..."
sleep 5

# Install PHP dependencies
echo ">> Installing Composer dependencies..."
docker compose exec -T php composer install --no-interaction

# Generate JWT keys
echo ">> Generating JWT keys..."
docker compose exec -T php mkdir -p config/jwt
docker compose exec -T php openssl genrsa -out config/jwt/private.pem -passout pass:paragonator-jwt-passphrase 4096
docker compose exec -T php openssl rsa -pubout -in config/jwt/private.pem -out config/jwt/public.pem -passin pass:paragonator-jwt-passphrase

# Create exports directory
docker compose exec -T php mkdir -p var/exports

# Run migrations
echo ">> Running database migrations..."
docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction

# Clear cache
echo ">> Clearing cache..."
docker compose exec -T php php bin/console cache:clear

echo ""
echo "=== Setup complete! ==="
echo ""
echo "Backend API:    http://localhost:8080/api"
echo "Frontend:       http://localhost:5173"
echo "Database:       localhost:5433 (paragonator/paragonator)"
echo "Redis:          localhost:6380"
echo ""
echo "1. Register a user:"
echo '   curl -X POST http://localhost:8080/api/register \'
echo '     -H "Content-Type: application/json" \'
echo '     -d '"'"'{"email":"admin@test.pl","name":"Admin","password":"admin123!"}'"'"''
echo ""
echo "2. Login:"
echo '   curl -X POST http://localhost:8080/api/login \'
echo '     -H "Content-Type: application/json" \'
echo '     -d '"'"'{"username":"admin@test.pl","password":"admin123!"}'"'"''
