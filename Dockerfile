FROM php:8.2-apache

# Enable Apache modules required by .htaccess
RUN a2enmod rewrite headers

# Install mysqli as optional fallback
RUN docker-php-ext-install mysqli

# Copy application source into Apache DocumentRoot
COPY purchase_order/ /var/www/html/

# Allow .htaccess overrides and prevent Apache from leaking internal $PORT (e.g. :10000) in redirects
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf \
    && echo "UseCanonicalName Off" >> /etc/apache2/apache2.conf \
    && echo "UseCanonicalPhysicalPort Off" >> /etc/apache2/apache2.conf

# Ensure uploads directory is writable by Apache
RUN mkdir -p /var/www/html/uploads && chown -R www-data:www-data /var/www/html/uploads

# Configure Apache to listen on Render's dynamic $PORT (defaults to 10000)
EXPOSE 10000
CMD ["/bin/bash", "-c", "PORT=${PORT:-10000}; sed -i \"s/Listen 80/Listen ${PORT}/\" /etc/apache2/ports.conf && sed -i \"s/:80/:${PORT}/\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
