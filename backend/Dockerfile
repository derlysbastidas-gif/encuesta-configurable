# Dos etapas:
#   desarrollo -> la usa docker-compose.yml; el código se monta desde la carpeta backend.
#   produccion -> la construye el CI; lleva el código dentro y se configura con variables al ejecutarla.

FROM php:8.4-cli AS base

# pdo_sqlite ya viene incluido en la imagen oficial.
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /app
EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]


FROM base AS desarrollo


FROM base AS produccion

# Primero solo las dependencias, para reutilizar esta capa si el código cambia pero ellas no.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader

COPY . .
RUN composer dump-autoload --no-dev --optimize \
    && chown -R www-data:www-data storage bootstrap/cache

USER www-data
