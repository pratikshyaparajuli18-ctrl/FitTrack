FROM php:8.3-apache

# Install system dependencies and common PHP extensions (e.g., PostgreSQL, MySQL)
RUN apt-get update && apt-get install -y \
    libpq-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo pdo_pgsql pdo_mysql mysqli\
    && docker-php-ext-enable mysqli \
    && rm -rf /var/lib/apt/lists/*
    

RUN a2enmod rewrite

WORKDIR /var/www/html

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

COPY frontend/ frontend/
COPY backend/ backend/

RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/frontend|' \
    /etc/apache2/sites-available/000-default.conf

# Adjust file permissions so Apache can read/write properly
RUN chown -R www-data:www-data /var/www/html

# Document that the container listens on port 80
EXPOSE 80

CMD ["sh", "-c", "php backend/create_workout_tables.php && exec apache2-foreground"]
