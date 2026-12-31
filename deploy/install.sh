#!/usr/bin/env bash
# =====================================================================
#  SWIT Monitoring — instalasi otomatis di VPS Ubuntu 22.04 / 24.04
#
#  Cara pakai (lihat deploy/PANDUAN-DEPLOY.md):
#    1. Dari laptop (PowerShell, di folder project):
#         scp deploy\install.sh root@IP_VPS:/root/
#    2. Di VPS (sebagai root):
#         bash /root/install.sh
#
#  Skrip ini menanyakan: domain, email (untuk sertifikat HTTPS) dan
#  APP_KEY lama (opsional, bila memindahkan data dari laptop).
#  Aman dijalankan ulang: langkah yang sudah selesai akan dilewati.
# =====================================================================
set -euo pipefail

APP_DIR=/var/www/swit-monitoring
REPO_SSH=git@github.com:ifysp/swit-monitoring.git
PHP=8.4
DB_NAME=swit_monitoring
DB_USER=swit
CRED_FILE=/root/swit-credentials.txt

hijau() { printf '\n\033[1;32m==> %s\033[0m\n' "$*"; }
kuning() { printf '\033[1;33m%s\033[0m\n' "$*"; }
merah() { printf '\033[1;31m%s\033[0m\n' "$*"; }

[ "$(id -u)" -eq 0 ] || { merah "Jalankan sebagai root (sudo -i)."; exit 1; }
. /etc/os-release
[ "${ID:-}" = "ubuntu" ] || { merah "Skrip ini untuk Ubuntu."; exit 1; }

# ---------- Pertanyaan ----------
read -rp "Domain aplikasi (contoh: swit.beyondmedical.co.id): " DOMAIN
read -rp "Email untuk notifikasi sertifikat HTTPS: " LE_EMAIL
kuning "Bila memindahkan data dari laptop, isi APP_KEY dari file .env laptop (agar password Tricefy tetap terbaca)."
read -rp "APP_KEY lama (kosongkan bila instalasi baru): " OLD_APP_KEY
[ -n "$DOMAIN" ] && [ -n "$LE_EMAIL" ] || { merah "Domain & email wajib diisi."; exit 1; }

export DEBIAN_FRONTEND=noninteractive

# ---------- 1. Sistem dasar ----------
hijau "1/9 Update sistem & zona waktu Asia/Jakarta"
# VPS baru biasanya menjalankan update otomatis dulu → tunggu sampai kunci apt dilepas
while fuser /var/lib/dpkg/lock-frontend /var/lib/dpkg/lock /var/lib/apt/lists/lock >/dev/null 2>&1; do
    echo "   Menunggu update otomatis Ubuntu selesai..."; sleep 10
done
timedatectl set-timezone Asia/Jakarta || true
apt-get -o DPkg::Lock::Timeout=600 update -y
apt-get -o DPkg::Lock::Timeout=600 -o Dpkg::Options::="--force-confdef" -o Dpkg::Options::="--force-confold" upgrade -y
apt-get install -y software-properties-common curl git unzip ufw cron ca-certificates

if ! grep -q swap <<<"$(swapon --show)"; then
    hijau "Membuat swap 2 GB (agar composer tidak kehabisan RAM)"
    fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
    grep -q '/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

# ---------- 2. Firewall ----------
hijau "2/9 Firewall: hanya SSH, HTTP, HTTPS"
ufw allow OpenSSH >/dev/null
ufw allow 'Nginx Full' >/dev/null 2>&1 || { ufw allow 80/tcp >/dev/null; ufw allow 443/tcp >/dev/null; }
ufw --force enable >/dev/null

# ---------- 3. PHP, Nginx, MySQL ----------
hijau "3/9 Install PHP $PHP, Nginx, MySQL, Certbot"
if ! grep -q ondrej/php <<<"$(apt-cache policy)"; then
    add-apt-repository -y ppa:ondrej/php
    apt-get update -y
fi
apt-get install -y nginx mysql-server certbot python3-certbot-nginx \
    php$PHP-fpm php$PHP-cli php$PHP-mysql php$PHP-mbstring php$PHP-xml php$PHP-curl \
    php$PHP-zip php$PHP-gd php$PHP-intl php$PHP-bcmath php$PHP-sqlite3

# Batas upload & memori PHP (file lisensi, BA, bukti bayar)
for ini in /etc/php/$PHP/fpm/php.ini /etc/php/$PHP/cli/php.ini; do
    sed -i 's/^upload_max_filesize.*/upload_max_filesize = 20M/; s/^post_max_size.*/post_max_size = 25M/; s/^memory_limit.*/memory_limit = 512M/' "$ini"
    sed -i 's~^;\?date.timezone.*~date.timezone = Asia/Jakarta~' "$ini"
done
systemctl restart php$PHP-fpm

if ! command -v composer >/dev/null; then
    hijau "Install Composer"
    curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
    php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
fi

# ---------- 4. Database ----------
hijau "4/9 Database MySQL"
if [ -f "$CRED_FILE" ] && grep -q '^DB_PASSWORD=' "$CRED_FILE"; then
    DB_PASS=$(grep '^DB_PASSWORD=' "$CRED_FILE" | cut -d= -f2-)
else
    DB_PASS=$(openssl rand -base64 24 | tr -dc 'A-Za-z0-9' | head -c 24)
    echo "DB_PASSWORD=$DB_PASS" > "$CRED_FILE" && chmod 600 "$CRED_FILE"
fi
mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;
SQL

# ---------- 5. Ambil kode dari GitHub ----------
hijau "5/9 Ambil kode dari GitHub"
mkdir -p /root/.ssh && chmod 700 /root/.ssh
if [ ! -f /root/.ssh/swit_deploy ]; then
    ssh-keygen -t ed25519 -N '' -C "swit-vps" -f /root/.ssh/swit_deploy >/dev/null
fi
grep -q 'swit_deploy' /root/.ssh/config 2>/dev/null || cat >> /root/.ssh/config <<CFG
Host github.com
    IdentityFile /root/.ssh/swit_deploy
    StrictHostKeyChecking accept-new
CFG
chmod 600 /root/.ssh/config

if [ ! -d "$APP_DIR/.git" ]; then
    echo
    kuning "Tambahkan kunci di bawah ke GitHub: repo swit-monitoring → Settings → Deploy keys → Add deploy key"
    kuning "(Title: VPS IDCloudHost, JANGAN centang 'Allow write access')"
    echo
    cat /root/.ssh/swit_deploy.pub
    echo
    read -rp "Sudah ditambahkan? Tekan Enter untuk lanjut... " _
    until git ls-remote "$REPO_SSH" >/dev/null 2>&1; do
        merah "Belum bisa mengakses repo. Cek lagi Deploy key di GitHub, lalu tekan Enter."
        read -r _
    done
    git clone "$REPO_SSH" "$APP_DIR"
else
    git -C "$APP_DIR" pull --ff-only
fi
cd "$APP_DIR"
git config --global --add safe.directory "$APP_DIR"

# ---------- 6. Konfigurasi aplikasi ----------
hijau "6/9 Konfigurasi .env & dependensi"
export COMPOSER_ALLOW_SUPERUSER=1
composer install --no-dev --optimize-autoloader --no-interaction

if [ ! -f .env ]; then
    cp .env.example .env
    set_env() { grep -q "^$1=" .env && sed -i "s~^$1=.*~$1=$2~" .env || echo "$1=$2" >> .env; }
    set_env APP_NAME '"SWIT Monitoring"'
    set_env APP_ENV production
    set_env APP_DEBUG false
    set_env APP_URL "https://$DOMAIN"
    set_env APP_LOCALE id
    set_env APP_FALLBACK_LOCALE id
    set_env APP_FAKER_LOCALE id_ID
    set_env APP_TIMEZONE Asia/Jakarta
    set_env LOG_LEVEL warning
    set_env DB_CONNECTION mysql
    set_env DB_HOST 127.0.0.1
    set_env DB_PORT 3306
    set_env DB_DATABASE "$DB_NAME"
    set_env DB_USERNAME "$DB_USER"
    set_env DB_PASSWORD "$DB_PASS"
    set_env SESSION_SECURE_COOKIE true
    if [ -n "$OLD_APP_KEY" ]; then
        set_env APP_KEY "$OLD_APP_KEY"
    else
        php artisan key:generate --force
    fi
    chmod 640 .env
fi

php artisan migrate --force
php artisan storage:link 2>/dev/null || true
php artisan optimize
php artisan filament:optimize 2>/dev/null || true

chown -R www-data:www-data "$APP_DIR"
chmod -R ug+rwX storage bootstrap/cache

# ---------- 7. Nginx ----------
hijau "7/9 Web server Nginx"
cat > /etc/nginx/sites-available/swit <<NGINX
server {
    listen 80;
    server_name $DOMAIN;
    root $APP_DIR/public;
    index index.php;
    client_max_body_size 25M;
    charset utf-8;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }
    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    location ~ \.php\$ {
        fastcgi_pass unix:/var/run/php/php$PHP-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }
    location ~ /\.(?!well-known).* { deny all; }
}
NGINX
ln -sf /etc/nginx/sites-available/swit /etc/nginx/sites-enabled/swit
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx

# ---------- 8. HTTPS ----------
hijau "8/9 Sertifikat HTTPS (Let's Encrypt)"
VPS_IP=$(curl -fsS4 https://ifconfig.me || hostname -I | awk '{print $1}')
DNS_IP=$(getent ahostsv4 "$DOMAIN" | awk 'NR==1{print $1}' || true)
if [ "$DNS_IP" = "$VPS_IP" ]; then
    certbot --nginx -d "$DOMAIN" -m "$LE_EMAIL" --agree-tos --no-eff-email --redirect -n
else
    merah "Domain $DOMAIN belum mengarah ke IP VPS ini ($VPS_IP). Sekarang: ${DNS_IP:-belum ada}."
    kuning "Tambahkan record DNS tipe A: $DOMAIN → $VPS_IP, tunggu 5–30 menit, lalu jalankan:"
    kuning "  certbot --nginx -d $DOMAIN -m $LE_EMAIL --agree-tos --no-eff-email --redirect -n"
fi

# ---------- 9. Scheduler (backup harian & pengingat) ----------
hijau "9/9 Scheduler: backup harian & pengingat"
echo "* * * * * www-data cd $APP_DIR && php artisan schedule:run >> /dev/null 2>&1" > /etc/cron.d/swit-monitoring
chmod 644 /etc/cron.d/swit-monitoring

echo
hijau "SELESAI 🎉"
echo "  Alamat aplikasi : https://$DOMAIN/admin"
echo "  Password DB     : tersimpan di $CRED_FILE (hanya root)"
echo
if [ -z "$OLD_APP_KEY" ]; then
    kuning "Buat akun admin pertama dengan perintah:"
    echo "  cd $APP_DIR && sudo -u www-data php artisan make:filament-user"
else
    kuning "Untuk memindahkan data dari laptop, upload file backup .zip lalu jalankan:"
    echo "  bash $APP_DIR/deploy/restore.sh /root/backup-xxxx.zip"
fi
