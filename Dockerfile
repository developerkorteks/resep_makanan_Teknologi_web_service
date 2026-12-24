FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
    libcurl4-openssl-dev \
    && docker-php-ext-install pdo pdo_mysql curl \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY . /var/www/html

# Konfigurasi Apache: /docs -> docs/, /client -> client/, lainnya -> server/public/index.php
RUN printf '<VirtualHost *:80>\n\
    DocumentRoot /var/www/html/server/public\n\
    Alias /docs /var/www/html/docs\n\
    Alias /client /var/www/html/client\n\
    <Directory /var/www/html/server/public>\n\
        AllowOverride All\n\
        Require all granted\n\
        RewriteEngine On\n\
        RewriteCond %%{REQUEST_FILENAME} !-f\n\
        RewriteCond %%{REQUEST_FILENAME} !-d\n\
        RewriteRule ^ index.php [QSA,L]\n\
    </Directory>\n\
    <Directory /var/www/html/docs>\n\
        Options Indexes FollowSymLinks\n\
        AllowOverride None\n\
        Require all granted\n\
    </Directory>\n\
    <Directory /var/www/html/client>\n\
        Options Indexes FollowSymLinks\n\
        AllowOverride None\n\
        Require all granted\n\
    </Directory>\n\
</VirtualHost>\n' > /etc/apache2/sites-available/000-default.conf

EXPOSE 80
