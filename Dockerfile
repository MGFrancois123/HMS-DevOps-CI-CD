
FROM php:8.3-apache

# Enable FFI for the Turso client under Apache.
RUN sed -i 's|http://deb.debian.org|https://deb.debian.org|g' /etc/apt/sources.list.d/debian.sources \
    && apt-get update \
    && apt-get install -y --no-install-recommends libffi-dev unzip \
    && docker-php-ext-install ffi \
    && rm -rf /var/lib/apt/lists/*
RUN echo "ffi.enable=true" > /usr/local/etc/php/conf.d/ffi.ini

# Enable Apache rewrite module
RUN a2enmod rewrite

# Set application directory
WORKDIR /var/www/html

# Install the Turso PHP client.
COPY composer.json composer.lock ./
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# Copy HMS application files
COPY . /var/www/html

# Set Apache permissions and create the writable SQLite data directory
RUN mkdir -p /var/www/html/var && chown -R www-data:www-data /var/www/html

EXPOSE 80
