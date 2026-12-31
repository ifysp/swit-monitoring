#!/usr/bin/env bash
# =====================================================================
#  SWIT Monitoring — pulihkan data dari file backup .zip (menu Backup)
#  Dipakai untuk memindahkan data dari laptop ke VPS, atau restore darurat.
#  Pakai: bash /var/www/swit-monitoring/deploy/restore.sh /root/backup-2026-12-31-020000.zip
#  PERINGATAN: seluruh isi database di VPS diganti dengan isi backup.
# =====================================================================
set -euo pipefail
APP_DIR=/var/www/swit-monitoring
ZIP=${1:-}
[ -f "$ZIP" ] || { echo "File backup tidak ditemukan: $ZIP"; exit 1; }
command -v unzip >/dev/null || apt-get install -y unzip

DB_NAME=$(grep '^DB_DATABASE=' "$APP_DIR/.env" | cut -d= -f2-)
read -rp "Semua data di database '$DB_NAME' akan diganti dengan isi $ZIP. Ketik YA untuk lanjut: " ok
[ "$ok" = "YA" ] || { echo "Dibatalkan."; exit 1; }

TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT
unzip -q "$ZIP" -d "$TMP"
[ -f "$TMP/database.sql" ] || { echo "database.sql tidak ada di dalam backup."; exit 1; }

cd "$APP_DIR"
php artisan down || true
echo "==> Backup data VPS saat ini (jaga-jaga)"
sudo -u www-data php artisan swit:backup || true

echo "==> Import database"
mysql -e "DROP DATABASE IF EXISTS \`$DB_NAME\`; CREATE DATABASE \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql "$DB_NAME" < "$TMP/database.sql"

echo "==> Salin file upload (lisensi, BA, bukti bayar, dll)"
if [ -d "$TMP/files" ]; then
    mkdir -p storage/app/public
    cp -a "$TMP/files/." storage/app/public/
fi

php artisan migrate --force
php artisan optimize:clear && php artisan optimize
chown -R www-data:www-data "$APP_DIR"
php artisan up
echo "==> Selesai. Login dengan akun yang sama seperti di laptop."
