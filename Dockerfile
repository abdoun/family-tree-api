FROM php:8.4.28-apache

# PHP extensions required by Laravel 13 and the JWT package.
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libicu-dev \
        libonig-dev \
        libzip-dev \
    && docker-php-ext-install pdo_mysql mbstring intl bcmath zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Serve Laravel's public directory and allow its .htaccess rewrites.
# This vhost also forwards the Authorization header for Bearer JWT tokens.
COPY family-tree-api.vhost.conf /etc/apache2/sites-available/000-default.conf
RUN sed -i 's|/var/www/html/family-tree-api/public|/var/www/html/public|g' /etc/apache2/sites-available/000-default.conf \
    && sed -i 's|ServerName family-tree-api|ServerName localhost|g' /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

COPY . .

RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
