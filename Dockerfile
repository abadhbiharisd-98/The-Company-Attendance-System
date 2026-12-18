FROM php:8.2-apache

# Install system dependencies for GD, Zip, and HTTPS CA certificates
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libzip-dev \
    unzip \
    zip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) mysqli pdo_mysql gd zip \
    && rm -rf /var/lib/apt/lists/*

# Enable required Apache modules (mod_rewrite & mod_headers)
RUN a2enmod rewrite headers

# Configure PHP output buffering and safe error logging for production
RUN printf "output_buffering = 4096\ndisplay_errors = Off\nlog_errors = On\nsession.use_strict_mode = 1\nsession.cookie_httponly = 1\n" > /usr/local/etc/php/conf.d/ears.ini

# Configure Apache for Render reverse proxy & .htaccess support
RUN printf "ServerName localhost\nUseCanonicalName Off\nUseCanonicalPhysicalPort Off\n" > /etc/apache2/conf-available/render-proxy.conf \
    && a2enconf render-proxy \
    && sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/sites-available/000-default.conf

# Set working directory and copy application files
WORKDIR /var/www/html
COPY EARS/ /var/www/html/

# Copy and normalize startup script line endings
COPY start.sh /usr/local/bin/start.sh
RUN sed -i 's/\r$//' /usr/local/bin/start.sh && chmod +x /usr/local/bin/start.sh

# Ensure proper permissions for Apache
RUN chown -R www-data:www-data /var/www/html

EXPOSE 10000

CMD ["/usr/local/bin/start.sh"]
