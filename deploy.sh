#!/usr/bin/env bash
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

git config core.filemode false

echo "==> [1/5] Pulling latest code from origin/main..."
git pull --ff-only origin main

echo "==> [2/5] Installing PHP dependencies..."
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction

echo "==> [3/5] Running database migrations..."
php artisan migrate --force

echo "==> [4/5] Rebuilding Laravel caches..."
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart || true

echo "==> [5/5] Fixing storage & cache permissions..."
chown -R www:www storage bootstrap/cache 2>/dev/null || true
find storage bootstrap/cache -type d -exec chmod 775 {} +

echo "==> Deploy jx2main completed!"
