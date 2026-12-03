# syntax=docker/dockerfile:1

# ---------- Dependências PHP ----------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader --ignore-platform-req=ext-*
COPY src ./src
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative

# ---------- Runtime ----------
FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends supervisor unzip \
    && docker-php-ext-install pdo_mysql opcache \
    && a2enmod headers proxy proxy_wstunnel \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

ENV PHP_OPCACHE_VALIDATE_TIMESTAMPS=0 \
    STORAGE_PATH=/var/www/html/storage

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY supervisord.conf /etc/supervisor/supervisord.conf
COPY entrypoint.sh /usr/local/bin/entrypoint.sh

WORKDIR /var/www/html
COPY --from=vendor /app/vendor ./vendor
COPY composer.json ./
COPY src ./src
COPY public ./public
COPY bin ./bin
COPY routes ./routes
COPY database ./database

RUN mkdir -p storage && chown -R www-data:www-data storage \
    && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80
VOLUME ["/var/www/html/storage"]

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1/api/health") === false ? 1 : 0);'

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/supervisord.conf"]
