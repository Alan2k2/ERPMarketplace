FROM php:8.4-cli

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libsqlite3-dev \
    libpq-dev \
    libonig-dev \
    && docker-php-ext-install pdo pdo_sqlite pdo_mysql pdo_pgsql bcmath zip mbstring \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/app

# Copy all 41 first-party local Composer path packages and Laravel backend
COPY packages ./packages
COPY backend ./backend

WORKDIR /var/www/app/backend

RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache database \
    && touch database/database.sqlite \
    && chmod -R 775 storage bootstrap/cache database

EXPOSE 10000

CMD sh -c "php artisan config:clear && php artisan migrate --force && php artisan boltoni:bootstrap-admins && php artisan serve --host=0.0.0.0 --port=${PORT:-10000}"
