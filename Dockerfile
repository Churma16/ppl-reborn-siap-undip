# ==============================================================================
# Multi-Stage Production Dockerfile for PPL SIAP Reborn (Laravel 9 / PHP 8.2 FPM)
# ==============================================================================

# Stage 1: Build Dependencies via Composer
FROM composer:2.7 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --ignore-platform-reqs \
    --no-scripts

# Stage 2: Production PHP-FPM Runtime (Alpine)
FROM php:8.2-fpm-alpine

# Install PHP extensions and automatically remove build dependencies
COPY --from=ghcr.io/mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/

RUN install-php-extensions \
    pdo_mysql \
    mbstring \
    exif \
    pcntl \
    bcmath \
    gd \
    zip \
    opcache \
    && rm -f /usr/local/bin/install-php-extensions

# Set working directory
WORKDIR /var/www

# Copy vendor from stage 1 with www-data ownership
COPY --from=vendor --chown=www-data:www-data /app/vendor /var/www/vendor

# Copy application source with www-data ownership
COPY --chown=www-data:www-data . /var/www

# Clear stale cached manifests, run production package discovery, and ensure permissions
RUN rm -f /var/www/bootstrap/cache/*.php \
    && php artisan package:discover --ansi \
    && chmod -R 775 /var/www/storage /var/www/bootstrap/cache

EXPOSE 9000

CMD ["php-fpm"]
