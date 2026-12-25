#!/usr/bin/env bash
set -euo pipefail

# Deploy / update Aplika di cPanel (AnyMhost Developer Hosting - SSH)
# Jalankan dari root folder aplikasi (mis. ~/aplika)

echo "==> 1. Install dependensi PHP production"
composer install --no-dev --optimize-autoloader --no-interaction

echo "==> 2. Pastikan struktur storage & permission"
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chmod -R 775 storage bootstrap/cache

echo "==> 3. Migrasi database"
php artisan migrate --force

echo "==> 4. Link storage publik"
php artisan storage:link || true

echo "==> 5. Optimize cache production"
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> Selesai! Aplika siap digunakan."
