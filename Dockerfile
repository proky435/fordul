FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libpng-dev libjpeg62-turbo-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install pdo_pgsql gd exif \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

RUN printf "upload_max_filesize = 25M\npost_max_size = 64M\nmemory_limit = 256M\nmax_file_uploads = 20\n" \
    > /usr/local/etc/php/conf.d/uploads.ini

COPY app/ /var/www/app/
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

ENV APACHE_DOCUMENT_ROOT=/var/www/app/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri -e 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
    && mkdir -p /var/www/app/public/uploads \
    && chown -R www-data:www-data /var/www/app/public/uploads

EXPOSE 80
CMD ["docker-entrypoint.sh"]
