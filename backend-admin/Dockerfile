FROM node:22-alpine AS assets
WORKDIR /app
RUN corepack enable
COPY package.json pnpm-lock.yaml ./
RUN pnpm config set strict-dep-builds false \
    && pnpm install --frozen-lockfile
COPY resources ./resources
COPY vite.config.js postcss.config.js tailwind.config.js ./
RUN pnpm run build

FROM node:22-alpine AS driver_pwa_assets
WORKDIR /app
COPY driver-pwa/package.json driver-pwa/package-lock.json ./
RUN npm ci
COPY driver-pwa ./
RUN npm run build

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-scripts

FROM php:8.2-apache

# Allow OTA bundle uploads
RUN printf "upload_max_filesize=50M\npost_max_size=55M\n" \
    > /usr/local/etc/php/conf.d/99-uploads.ini

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libpq-dev \
        libzip-dev \
        unzip \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_pgsql pgsql gd zip \
    && a2enmod rewrite \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' \
        /etc/apache2/sites-available/*.conf \
        /etc/apache2/apache2.conf \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY --from=vendor /app ./
COPY --from=assets /app/public/build ./public/build
COPY --from=driver_pwa_assets /app/dist ./public/driver-pwa

RUN php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80
