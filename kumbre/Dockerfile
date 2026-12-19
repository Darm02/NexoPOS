# NexoPOS 6.3.0 con los cambios de esta rama. Se construye desde la raíz del repositorio.
FROM node:24-bookworm-slim AS assets
COPY . /app
WORKDIR /app
RUN npm ci --no-audit --no-fund && rm -rf public/build && npm run build

FROM php:8.3-apache
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends unzip libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev; \
    docker-php-ext-configure gd --with-jpeg --with-freetype --with-webp; \
    docker-php-ext-install -j"$(nproc)" gd intl zip pdo_mysql bcmath pcntl opcache exif; \
    rm -rf /var/lib/apt/lists/*; \
    a2enmod rewrite proxy proxy_http; \
    cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY kumbre/php.ini "$PHP_INI_DIR/conf.d/zz-nexopos.ini"
COPY kumbre/apache.conf /etc/apache2/sites-available/000-default.conf
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . ./
COPY --from=assets /app/public/build ./public/build
COPY kumbre/scripts /opt/kumbre/scripts
COPY kumbre/branding /opt/kumbre/branding
COPY --chmod=755 kumbre/entrypoint.sh /usr/local/bin/nexopos-entrypoint
RUN set -eux; \
    sed -i 's/\r$//' /usr/local/bin/nexopos-entrypoint; \
    rm -rf kumbre; \
    mkdir -p modules storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache; \
    COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-scripts --no-interaction --prefer-dist --optimize-autoloader; \
    php artisan package:discover --ansi; \
    ln -s storage/app/nexopos.env .env; \
    chown -R www-data:www-data /var/www/html

ENTRYPOINT ["nexopos-entrypoint"]
CMD ["web"]
