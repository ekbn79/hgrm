# syntax=docker/dockerfile:1
# HGRM MIS application image (PHP-FPM). Nginx, MySQL and Redis run as separate containers (see docker-compose.yml).

FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev

FROM php:8.4-fpm-alpine AS app
RUN apk add --no-cache icu-libs libzip libpng freetype libjpeg-turbo mysql-client \
 && apk add --no-cache --virtual .build $PHPIZE_DEPS icu-dev libzip-dev libpng-dev freetype-dev libjpeg-turbo-dev linux-headers \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql intl zip gd bcmath opcache pcntl \
 && pecl install redis && docker-php-ext-enable redis \
 && apk del .build
COPY --from=vendor /app /var/www/html
COPY --from=assets /app/public/build /var/www/html/public/build
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-hgrm.ini
COPY docker/entrypoint.sh /usr/local/bin/hgrm-entrypoint
WORKDIR /var/www/html
RUN chmod +x /usr/local/bin/hgrm-entrypoint \
 && rm -f database/database.sqlite .env \
 && chown -R www-data:www-data storage bootstrap/cache
USER www-data
ENTRYPOINT ["hgrm-entrypoint"]
CMD ["php-fpm"]

# Web server image: nginx serving the same public/ files, proxying PHP to the app container.
FROM nginx:1.27-alpine AS web
COPY --from=vendor /app/public /var/www/html/public
COPY --from=assets /app/public/build /var/www/html/public/build
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
