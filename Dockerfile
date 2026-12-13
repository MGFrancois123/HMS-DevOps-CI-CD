
FROM php:8.2-apache

# Install PHP SQLite database extension
RUN docker-php-ext-install pdo_sqlite

# Enable Apache rewrite module
RUN a2enmod rewrite

# Set application directory
WORKDIR /var/www/html

# Copy HMS application files
COPY . /var/www/html

# Set Apache permissions and create the writable SQLite data directory
RUN mkdir -p /var/www/html/var && chown -R www-data:www-data /var/www/html

EXPOSE 80
