FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libicu-dev libzip-dev \
    && docker-php-ext-install intl pdo_mysql zip opcache \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /var/www/html
ENV APP_ENV=dev \
    APP_SECRET=valeur-temporaire-de-build \
    COMPOSER_ALLOW_SUPERUSER=1

COPY . .
RUN composer install --no-interaction --prefer-dist --no-progress --no-scripts \
    && php bin/console assets:install public --no-interaction \
    && mkdir -p var && chown -R www-data:www-data var

EXPOSE 80
ENTRYPOINT ["entrypoint.sh"]