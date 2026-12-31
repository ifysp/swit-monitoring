#!/usr/bin/env bash
# =====================================================================
#  SWIT Monitoring — update aplikasi di VPS setelah ada perubahan di GitHub (main)
#  Pakai: bash /var/www/swit-monitoring/deploy/update.sh
# =====================================================================
set -euo pipefail
APP_DIR=/var/www/swit-monitoring
PHP=8.4
cd "$APP_DIR"
export COMPOSER_ALLOW_SUPERUSER=1

echo "==> Mode perawatan"
php artisan down --retry=15 || true
trap 'php artisan up' EXIT

echo "==> Backup sebelum update"
sudo -u www-data php artisan swit:backup || echo "(backup dilewati)"

echo "==> Ambil kode terbaru"
git fetch origin main
git reset --hard origin/main

echo "==> Dependensi & database"
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
php artisan filament:optimize 2>/dev/null || true

chown -R www-data:www-data "$APP_DIR"
systemctl reload php$PHP-fpm

echo "==> Selesai: $(git log --oneline -1)"
