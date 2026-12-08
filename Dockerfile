FROM php:8.2-apache

# Install MySQL driver
RUN docker-php-ext-install mysqli

# Overwrite the active vhost with an explicit DocumentRoot pointing at public/
RUN printf '<VirtualHost *:80>\n\
    ServerName localhost\n\
    DocumentRoot /var/www/html/public\n\
    <Directory /var/www/html/public>\n\
    Options -Indexes +FollowSymLinks\n\
    AllowOverride All\n\
    Require all granted\n\
    </Directory>\n\
    ErrorLog ${APACHE_LOG_DIR}/error.log\n\
    CustomLog ${APACHE_LOG_DIR}/access.log combined\n\
    </VirtualHost>\n' > /etc/apache2/sites-available/000-default.conf

# Re-enable the vhost (recreates the sites-enabled symlink cleanly)
RUN a2ensite 000-default

# Global hardening + AllowOverride All for .htaccess support
RUN sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
    && printf 'ServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/zz-hardening.conf \
    && a2enconf zz-hardening \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf

# PHP hardening
RUN printf 'expose_php = Off\n' > /usr/local/etc/php/conf.d/hardening.ini

# Copy application source into image
COPY src/ /var/www/html/

# Enable rewrite module for front-controller routing
RUN a2enmod rewrite