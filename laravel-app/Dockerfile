FROM php:8.2-fpm

# Install system dependencies and PHP extensions
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    nodejs \
    npm \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Get latest Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www

# Copy application files
COPY . .

# Create required directories and set initial permissions
RUN mkdir -p bootstrap/cache storage/logs storage/framework/{cache,sessions,views} \
    && chmod -R 777 bootstrap/cache storage \
    && chown -R www-data:www-data bootstrap/cache storage

# Install composer dependencies (as root to avoid permission issues)
RUN composer install --optimize-autoloader --no-interaction --no-dev

# Install npm dependencies and build assets
RUN npm install && npm run build

# Create .env and generate key
RUN cp .env.example .env \
    && php artisan key:generate

# Final permission setup
RUN chown -R www-data:www-data /var/www \
    && chmod -R 755 /var/www \
    && chmod -R 777 bootstrap/cache storage

# Create entrypoint script to ensure proper permissions on startup
RUN echo '#!/bin/bash\n\
mkdir -p /var/www/bootstrap/cache\n\
chmod -R 777 /var/www/bootstrap/cache /var/www/storage\n\
chown -R www-data:www-data /var/www/bootstrap/cache /var/www/storage\n\
exec "$@"' > /entrypoint.sh \
    && chmod +x /entrypoint.sh

ENTRYPOINT ["/entrypoint.sh"]

# Expose port 8000
EXPOSE 8000

# Start the Laravel application
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]