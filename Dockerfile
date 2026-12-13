
FROM php:8.3-apache

# Installation du pilote PDO MySQL
RUN docker-php-ext-install pdo pdo_mysql

# Configurer Apache pour utiliser public/
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' \
    /etc/apache2/sites-available/000-default.conf

# Copier le projet
COPY . /var/www/html/

# Permissions
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
