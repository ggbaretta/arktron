FROM php:8.4-fpm-alpine AS base

RUN apk add --no-cache postgresql-dev libzip-dev icu-dev oniguruma-dev linux-headers $PHPIZE_DEPS \
    && docker-php-ext-install pdo_pgsql bcmath sockets intl mbstring opcache pcntl \
    && apk del $PHPIZE_DEPS

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html

FROM base AS dev
# Source is bind-mounted in development; dependencies installed by `make setup`.

FROM base AS prod
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist
COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data
