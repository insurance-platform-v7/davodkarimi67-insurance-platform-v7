FROM php:8.3-cli AS base

WORKDIR /var/www/html

RUN printf 'expose_php=Off\n' > /usr/local/etc/php/conf.d/99-security.ini

RUN sed -i 's|http://deb.debian.org/debian-security|https://mirror.netcologne.de/debian-security|g; s|http://deb.debian.org/debian|https://mirror.netcologne.de/debian|g' /etc/apt/sources.list.d/debian.sources \
    && apt-get update \
    && apt-get install -y --no-install-recommends \
        libpq-dev \
        postgresql-client-17 \
        libzip-dev \
        libicu-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_pgsql bcmath zip intl gd \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

FROM base AS dependencies

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts

FROM base AS production

COPY . .
COPY --from=dependencies /var/www/html/vendor ./vendor

RUN rm -f bootstrap/cache/packages.php bootstrap/cache/services.php \
    && php artisan package:discover --ansi

EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]