FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip default-mysql-client libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --optimize-autoloader --no-dev

COPY . .
COPY docker/app/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/app/entrypoint.sh /usr/local/bin/app-entrypoint

RUN composer dump-autoload --optimize \
    && sed -i 's/\r$//' /usr/local/bin/app-entrypoint bin/console \
    && chmod +x /usr/local/bin/app-entrypoint bin/console \
    && mkdir -p var/cache var/log var/temp \
    && chown -R www-data:www-data var

ENTRYPOINT ["app-entrypoint"]
CMD ["apache2-foreground"]
