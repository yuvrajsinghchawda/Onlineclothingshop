FROM php:8.2-apache

RUN apt-get update && apt-get install -y --no-install-recommends ca-certificates \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install pdo_mysql mysqli
RUN a2enmod rewrite

COPY . /var/www/html/

# Explicitly allow access to the website files and avoid stale/root .htaccess rules.
RUN rm -f /var/www/html/.htaccess \
    && printf '<Directory /var/www/html/>\n    Options FollowSymLinks\n    AllowOverride None\n    Require all granted\n</Directory>\n<Directory /var/www/html/uploads/>\n    <FilesMatch "\\.(php|phtml|php5|phar)$">\n        Require all denied\n    </FilesMatch>\n</Directory>\n' > /etc/apache2/conf-available/app-access.conf \
    && a2enconf app-access \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

RUN sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/:80>/:10000>/' /etc/apache2/sites-available/000-default.conf

EXPOSE 10000
CMD ["apache2-foreground"]
