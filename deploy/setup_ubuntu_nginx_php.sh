#!/usr/bin/env bash
set -euo pipefail

# Usage examples:
# sudo bash deploy/setup_ubuntu_nginx_php.sh --domain yourdomain.com --app-dir /var/www/schoolmanager --php-version 8.2
# sudo bash deploy/setup_ubuntu_nginx_php.sh --domain _ --app-dir /var/www/schoolmanager

DOMAIN="_"
APP_DIR="/var/www/schoolmanager"
PHP_VERSION="8.2"
WEB_USER="www-data"

while [[ $# -gt 0 ]]; do
  case "$1" in
    --domain)
      DOMAIN="$2"
      shift 2
      ;;
    --app-dir)
      APP_DIR="$2"
      shift 2
      ;;
    --php-version)
      PHP_VERSION="$2"
      shift 2
      ;;
    --help|-h)
      echo "Usage: $0 [--domain example.com] [--app-dir /var/www/schoolmanager] [--php-version 8.2]"
      exit 0
      ;;
    *)
      echo "Unknown argument: $1"
      exit 1
      ;;
  esac
done

if [[ $EUID -ne 0 ]]; then
  echo "Run as root: sudo bash $0 ..."
  exit 1
fi

export DEBIAN_FRONTEND=noninteractive

echo "[1/8] Updating apt packages..."
apt-get update -y
apt-get upgrade -y

echo "[2/8] Installing dependencies and PPA..."
apt-get install -y software-properties-common ca-certificates lsb-release apt-transport-https curl gnupg unzip git
add-apt-repository ppa:ondrej/php -y
apt-get update -y

echo "[3/8] Installing Nginx + PHP ${PHP_VERSION} + extensions..."
apt-get install -y \
  nginx \
  php${PHP_VERSION}-fpm \
  php${PHP_VERSION}-cli \
  php${PHP_VERSION}-common \
  php${PHP_VERSION}-mysql \
  php${PHP_VERSION}-mbstring \
  php${PHP_VERSION}-xml \
  php${PHP_VERSION}-curl \
  php${PHP_VERSION}-zip \
  php${PHP_VERSION}-gd \
  php${PHP_VERSION}-intl \
  php${PHP_VERSION}-bcmath \
  php${PHP_VERSION}-opcache

echo "[4/8] Installing Composer..."
EXPECTED_SIGNATURE="$(curl -s https://composer.github.io/installer.sig)"
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
ACTUAL_SIGNATURE="$(php -r "echo hash_file('sha384', 'composer-setup.php');")"
if [ "$EXPECTED_SIGNATURE" != "$ACTUAL_SIGNATURE" ]; then
  >&2 echo "ERROR: Invalid Composer installer signature"
  rm -f composer-setup.php
  exit 1
fi
php composer-setup.php --install-dir=/usr/local/bin --filename=composer
rm -f composer-setup.php

echo "[5/8] Creating app directory and setting permissions..."
mkdir -p "$APP_DIR"
chown -R "$WEB_USER":"$WEB_USER" "$APP_DIR"
find "$APP_DIR" -type d -exec chmod 755 {} \;
find "$APP_DIR" -type f -exec chmod 644 {} \;

echo "[6/8] Writing Nginx site config..."
cat > /etc/nginx/sites-available/schoolmanager <<EOF
server {
    listen 80;
    listen [::]:80;
    server_name ${DOMAIN};

    root ${APP_DIR};
    index index.php index.html;

    client_max_body_size 20M;

    access_log /var/log/nginx/schoolmanager_access.log;
    error_log  /var/log/nginx/schoolmanager_error.log;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php${PHP_VERSION}-fpm.sock;
        fastcgi_read_timeout 60;
    }

    location ~ /\. {
        deny all;
    }
}
EOF

ln -sf /etc/nginx/sites-available/schoolmanager /etc/nginx/sites-enabled/schoolmanager
rm -f /etc/nginx/sites-enabled/default

echo "[7/8] Enabling services..."
systemctl enable php${PHP_VERSION}-fpm
systemctl enable nginx
nginx -t
systemctl restart php${PHP_VERSION}-fpm
systemctl restart nginx

echo "[8/8] Optional: install PHP dependencies if composer.json exists..."
if [[ -f "$APP_DIR/composer.json" ]]; then
  sudo -u "$WEB_USER" sh -lc "cd '$APP_DIR' && composer install --no-interaction --no-dev --prefer-dist --optimize-autoloader"
fi

echo "Done."
echo "Domain: $DOMAIN"
echo "App dir: $APP_DIR"
echo "PHP version: $PHP_VERSION"
