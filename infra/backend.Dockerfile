FROM php:8.5.8-fpm-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev libonig-dev libzip-dev libicu-dev libsqlite3-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j2 pdo_pgsql pdo_sqlite mbstring bcmath intl zip gd \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-plugins --no-scripts
COPY backend/ ./
RUN composer dump-autoload --no-scripts --optimize \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && php artisan package:discover \
    && chown -R www-data:www-data storage bootstrap/cache
COPY infra/php.ini /usr/local/etc/php/conf.d/application.ini
CMD ["php-fpm"]
