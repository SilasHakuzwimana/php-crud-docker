FROM php:8.2-apache

RUN docker-php-ext-install mysqli

# Serve only src/public; app/, views/ and init.sql stay outside the web root.
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    # Disable directory listings (e.g. /assets/) and hide the server version.
    && sed -ri -e 's!Options Indexes FollowSymLinks!Options -Indexes +FollowSymLinks!' /etc/apache2/apache2.conf \
    && printf 'ServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/zz-hardening.conf \
    && a2enconf zz-hardening

RUN printf 'expose_php = Off\n' > /usr/local/etc/php/conf.d/hardening.ini

COPY src/ /var/www/html/

RUN a2enmod rewrite
