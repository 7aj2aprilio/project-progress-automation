#!/bin/bash
set -e

echo "========================================="
echo "Starting Telpro Project Monitor container"
echo "========================================="

# Ensure required runtime directories exist & are writable (important with mounted volumes)
mkdir -p \
    storage/framework/sessions \
    storage/framework/views \
    storage/framework/cache/data \
    storage/logs \
    storage/app/private \
    storage/app/public \
    bootstrap/cache \
    public/uploads/logos \
    public/uploads/visuals/originals

chown -R www-data:www-data storage bootstrap/cache public/uploads
chmod -R 775 storage bootstrap/cache public/uploads

# Require APP_KEY in production (no .env file is baked into the image)
if [ -z "$APP_KEY" ] || [ "$APP_KEY" = "base64:" ]; then
    echo "ERROR: APP_KEY environment variable is not set."
    echo "Generate one locally with: php artisan key:generate --show"
    echo "Then set APP_KEY in Coolify Environment Variables and redeploy."
    exit 1
fi

# Wait for database when using a network database driver
DB_CONN="${DB_CONNECTION:-mysql}"
if [ "$DB_CONN" = "mysql" ] || [ "$DB_CONN" = "mariadb" ] || [ "$DB_CONN" = "pgsql" ]; then
    echo "Waiting for database connection (${DB_CONN} @ ${DB_HOST:-127.0.0.1}:${DB_PORT:-3306})..."
    max_tries=30
    counter=0
    until php -r '
        $conn = getenv("DB_CONNECTION") ?: "mysql";
        $host = getenv("DB_HOST") ?: "127.0.0.1";
        $port = getenv("DB_PORT") ?: ($conn === "pgsql" ? "5432" : "3306");
        $db   = getenv("DB_DATABASE") ?: "";
        $user = getenv("DB_USERNAME") ?: "root";
        $pass = getenv("DB_PASSWORD") ?: "";
        $driver = $conn === "mariadb" ? "mysql" : $conn;
        $dsn = "$driver:host=$host;port=$port" . ($db !== "" ? ";dbname=$db" : "");
        new PDO($dsn, $user, $pass, [PDO::ATTR_TIMEOUT => 3]);
    ' 2>/dev/null; do
        counter=$((counter + 1))
        if [ $counter -ge $max_tries ]; then
            echo "WARNING: Database not reachable after ${max_tries} attempts. Continuing..."
            break
        fi
        echo "  Attempt $counter/$max_tries - waiting 2s..."
        sleep 2
    done
fi

# Create storage symlink
php artisan storage:link --force 2>/dev/null || true

# Cache configuration, routes, and views using runtime environment variables
echo "Caching Laravel config, routes, and views..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run migrations unless explicitly disabled
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    echo "Running database migrations..."
    php artisan migrate --force
fi

# Optional seeding (disabled by default to avoid re-seeding on every deploy)
if [ "${RUN_SEED:-false}" = "true" ]; then
    echo "Seeding database..."
    php artisan db:seed --force
fi

echo "========================================="
echo "Container ready! Starting web server..."
echo "========================================="

exec "$@"
