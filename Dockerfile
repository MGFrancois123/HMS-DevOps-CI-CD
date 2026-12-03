
FROM php:8.2-apache

# Install PHP MySQL database extension
RUN docker-php-ext-install pdo_mysql

# Enable Apache rewrite module
RUN a2enmod rewrite

# Set application directory
WORKDIR /var/www/html

# Copy HMS application files
COPY . /var/www/html

# Set Apache permissions
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
