FROM php:8.3-apache

# Extensiones que usa la web
RUN docker-php-ext-install mysqli \
 && a2enmod rewrite headers expires deflate

# Apache: permitir .htaccess
RUN sed -i 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

COPY . /var/www/html/
COPY docker/config.docker.php /var/www/html/php/config.local.php

RUN mkdir -p /var/www/html/assets/avatares \
 && chown -R www-data:www-data /var/www/html/assets/avatares
