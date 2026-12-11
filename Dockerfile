FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends \
      libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev libonig-dev unzip \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" gd pdo_mysql mbstring \
 && rm -rf /var/lib/apt/lists/* \
 && a2enmod headers rewrite \
 && { echo 'upload_max_filesize = 8M'; \
      echo 'post_max_size = 12M'; \
      echo 'memory_limit = 256M'; \
      echo 'max_execution_time = 60'; \
      echo 'expose_php = Off'; } > /usr/local/etc/php/conf.d/rockbottom.ini \
 && { echo '<VirtualHost *:80>'; \
      echo '    DocumentRoot /var/www/html/public'; \
      echo '    <Directory /var/www/html/public>'; \
      echo '        AllowOverride All'; \
      echo '        Require all granted'; \
      echo '    </Directory>'; \
      echo '</VirtualHost>'; } > /etc/apache2/sites-available/000-default.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY . /var/www/html

RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader --no-scripts \
 && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
      public/assets/images/products public/assets/images/profiles \
 && chown -R www-data:www-data storage bootstrap/cache public/assets/images/products public/assets/images/profiles \
 && chmod -R ug+rwX storage bootstrap/cache public/assets/images/products public/assets/images/profiles

COPY docker-entrypoint.sh /usr/local/bin/rockbottom-entrypoint
RUN chmod +x /usr/local/bin/rockbottom-entrypoint

EXPOSE 80

CMD ["rockbottom-entrypoint"]
