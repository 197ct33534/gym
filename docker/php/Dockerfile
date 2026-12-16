FROM node:22-bookworm-slim AS assets
WORKDIR /src
COPY package*.json ./
RUN npm ci
COPY resources resources
COPY vite.config.js .
RUN npm run build

FROM php:8.3-fpm-bookworm AS app
RUN apt-get update && apt-get install -y --no-install-recommends libzip-dev libicu-dev libpng-dev libjpeg62-turbo-dev libwebp-dev unzip git \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install gd pdo_mysql intl zip pcntl opcache \
    && rm -rf /var/lib/apt/lists/*
RUN printf 'upload_max_filesize=5M\npost_max_size=8M\nmemory_limit=256M\n' > /usr/local/etc/php/conf.d/fit90.ini
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader
COPY . .
COPY --from=assets /src/public/build public/build
RUN mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && composer dump-autoload --optimize && chown -R www-data:www-data storage bootstrap/cache
USER www-data

FROM nginx:stable-alpine AS web
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY public /var/www/html/public
COPY --from=assets /src/public/build /var/www/html/public/build
