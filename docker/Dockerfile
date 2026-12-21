FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends \
    libjpeg62-turbo-dev libpng-dev libwebp-dev unzip \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install gd pdo_mysql \
    && php -r 'foreach (["mbstring","fileinfo","pdo_mysql","gd"] as $ext) if (!extension_loaded($ext)) exit(1);' \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/uploads.ini /usr/local/etc/php/conf.d/bookloop-uploads.ini
COPY docker/security.ini /usr/local/etc/php/conf.d/bookloop-security.ini
WORKDIR /var/www/html
CMD ["sh", "-c", "umask 077 && mkdir -p storage/uploads/books storage/uploads/profiles && chown www-data:www-data storage/uploads/books storage/uploads/profiles && chmod 700 storage/uploads/books storage/uploads/profiles && exec apache2-foreground"]
