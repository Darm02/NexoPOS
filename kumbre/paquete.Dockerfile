# Solo se usa para armar el paquete de Windows (armar-paquete.sh): compila las pantallas
# e instala las dependencias de PHP, para que en la tienda no haya que hacerlo.
FROM node:24-bookworm-slim AS assets
COPY . /app
WORKDIR /app
RUN npm ci --no-audit --no-fund && rm -rf public/build && npm run build

FROM php:8.3-cli AS app
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY . ./
COPY --from=assets /app/public/build ./public/build
RUN set -eux; \
    rm -rf kumbre tests .github; \
    mkdir -p modules storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache; \
    COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-scripts --no-interaction --prefer-dist --optimize-autoloader --ignore-platform-req='ext-*'; \
    php artisan package:discover --ansi

FROM scratch
COPY --from=app /app /
