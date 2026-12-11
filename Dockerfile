FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends \
      libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev libonig-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" gd pdo_mysql mbstring \
 && rm -rf /var/lib/apt/lists/* \
 && a2enmod headers rewrite \
 && { echo '<Directory /var/www/html>'; echo '    AllowOverride All'; echo '</Directory>'; } > /etc/apache2/conf-available/allowoverride.conf \
 && a2enconf allowoverride

COPY . /var/www/html/
COPY docker-entrypoint.sh /usr/local/bin/rockbottom-entrypoint

RUN chmod +x /usr/local/bin/rockbottom-entrypoint \
 && mkdir -p /var/www/html/assets/images/products /var/www/html/assets/images/profiles \
 && chown -R www-data:www-data /var/www/html/assets/images/products /var/www/html/assets/images/profiles

EXPOSE 80

CMD ["rockbottom-entrypoint"]
