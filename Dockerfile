FROM ubuntu:22.04

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update && apt-get install -y software-properties-common ca-certificates lsb-release apt-transport-https curl gnupg unzip nginx && \
    add-apt-repository ppa:ondrej/php -y && \
    apt-get update && \
    apt-get install -y \
      php8.2-fpm php8.2-cli php8.2-common php8.2-mysql php8.2-mbstring php8.2-xml \
      php8.2-curl php8.2-zip php8.2-gd php8.2-intl php8.2-bcmath php8.2-opcache && \
    rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY . /var/www/html

RUN chown -R www-data:www-data /var/www/html

RUN rm -f /etc/nginx/sites-enabled/default && \
    printf '%s\n' \
    'server {' \
    '    listen 80;' \
    '    server_name _;' \
    '    root /var/www/html;' \
    '    index index.php index.html;' \
    '    location / { try_files $uri $uri/ /index.php?$query_string; }' \
    '    location ~ \\.php$ {' \
    '        include snippets/fastcgi-php.conf;' \
    '        fastcgi_pass unix:/run/php/php8.2-fpm.sock;' \
    '    }' \
    '    location ~ /\\. { deny all; }' \
    '}' > /etc/nginx/sites-available/schoolmanager && \
    ln -sf /etc/nginx/sites-available/schoolmanager /etc/nginx/sites-enabled/schoolmanager

EXPOSE 80

CMD service php8.2-fpm start && nginx -g 'daemon off;'
