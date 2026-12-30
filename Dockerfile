FROM php:8.2-apache

# Enable Apache rewrite and headers modules
RUN a2enmod rewrite headers

# Configure Apache DocumentRoot AllowOverride for .htaccess
RUN printf '<Directory /var/www/html>\n\tOptions Indexes FollowSymLinks\n\tAllowOverride All\n\tRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/allow-override.conf \
    && a2enconf allow-override

# Configure PHP for production on Render
RUN printf 'display_errors = Off\nlog_errors = On\nerror_reporting = E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING\nupload_max_filesize = 20M\npost_max_size = 25M\ndate.timezone = Asia/Manila\n' > /usr/local/etc/php/conf.d/app.ini

WORKDIR /var/www/html

# Copy application source
COPY ["Merch online shop system/vloggers_merch/", "/var/www/html/"]

# Ensure uploads directory and about.html are writable by Apache
RUN mkdir -p /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html/uploads /var/www/html/about.html

# Entrypoint to bind Apache to Render's dynamic $PORT
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
