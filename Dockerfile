FROM php:8.1-apache

# Install system dependencies and PHP extensions (gd, mysqli, curl)
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libcurl4-openssl-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd mysqli \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache mod_rewrite
RUN a2enmod rewrite

# Configure PHP for production & legacy AppGini compatibility
RUN printf "error_reporting = E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING\ndisplay_errors = Off\nlog_errors = On\nupload_max_filesize = 20M\npost_max_size = 25M\n" > /usr/local/etc/php/conf.d/app.ini

WORKDIR /var/www/html

# Copy application source
COPY ["school administator/fantasticschooladmin/", "/var/www/html/"]

# Remove local .env if present in build context and ensure writable directories
RUN rm -f /var/www/html/.env \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# Block access to sensitive files (.env, INSTALL/*.sql)
RUN printf '<FilesMatch "^(\\.env|.*\\.sql)$">\n    Require all denied\n</FilesMatch>\n' > /etc/apache2/conf-available/security-custom.conf \
    && a2enconf security-custom

# Render sets $PORT dynamically (default 80 locally)
EXPOSE 80
CMD ["/bin/bash", "-c", "PORT=${PORT:-80}; sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf && sed -i \"s/:80/:${PORT}/g\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
