FROM php:8.3-apache

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN apt-get update && apt-get install -y --no-install-recommends git unzip default-mysql-client && rm -rf /var/lib/apt/lists/* \
 && install-php-extensions pdo_mysql gd intl zip bcmath calendar exif imap opcache pcntl \
 && a2enmod rewrite headers
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY docker/php/site.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-crm.ini
WORKDIR /var/www/html
