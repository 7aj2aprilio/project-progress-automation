#!/bin/bash
set -e

echo "🦴 Caveman Docker starting up... Ooga!"
echo "========================================="

# Wait for database to be ready
echo "⏳ Waiting for database connection..."
max_tries=30
counter=0
until php artisan db:monitor --databases=mysql 2>/dev/null; do
    counter=$((counter + 1))
    if [ $counter -ge $max_tries ]; then
        echo "❌ Database not ready after ${max_tries} attempts. Trying anyway..."
        break
    fi
    echo "   Attempt $counter/$max_tries - Database not ready, waiting 2s..."
    sleep 2
done
echo "✅ Database connection established!"

# Generate app key if not set
if [ -z "$APP_KEY" ] || [ "$APP_KEY" = "base64:" ]; then
    echo "🔑 Generating application key..."
    php artisan key:generate --force
fi

# Cache configuration for production
echo "⚡ Caching configuration..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Create storage symlink
echo "🔗 Creating storage link..."
php artisan storage:link --force 2>/dev/null || true

# Run migrations
echo "📦 Running migrations..."
php artisan migrate --force

# Seed default data if fresh install
echo "🌱 Seeding default data (if needed)..."
php artisan db:seed --force 2>/dev/null || true

echo "========================================="
echo "🚀 App ready! Fire burn bright!"
echo "========================================="

# Execute the CMD
exec "$@"
