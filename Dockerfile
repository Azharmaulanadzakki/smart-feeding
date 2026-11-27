# ============================================================
# Smart Feeding — image produksi (FrankenPHP + PHP 8.3)
# Multistage: aset dibangun dengan Node, composer dipasang di
# image runtime yang sama dengan PHP yang dipakai saat produksi.
# ============================================================

FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM dunglas/frankenphp:1-php8.3-bookworm
RUN install-php-extensions \
        pdo_mysql \
        bcmath \
        intl \
        zip \
        gd \
        opcache

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --prefer-dist \
        --no-interaction \
        --no-scripts \
        --optimize-autoloader

COPY . .
COPY --from=assets /app/public/build /app/public/build

# FrankenPHP membaca Caddyfile ini; port diambil dari env PORT (Render).
COPY docker/Caddyfile /etc/caddy/Caddyfile
RUN chmod +x docker/entrypoint.sh

ENV SERVER_ROOT=public/ \
    APP_ENV=production \
    APP_DEBUG=false

ENTRYPOINT ["/app/docker/entrypoint.sh"]
