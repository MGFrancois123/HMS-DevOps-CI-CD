
FROM php:8.2-apache

# Install SQLite development library and PHP SQLite database extension
RUN apt-get update && apt-get install -y libsqlite3-dev \
    && docker-php-ext-install pdo_sqlite \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache rewrite module
RUN a2enmod rewrite

# Set application directory
WORKDIR /var/www/html

# Copy HMS application files
COPY . /var/www/html

# Set Apache permissions and create the writable SQLite data directory
RUN mkdir -p /var/www/html/var && chown -R www-data:www-data /var/www/html

EXPOSE 80
