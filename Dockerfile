FROM php:8.2-apache
RUN apt-get update \
 && apt-get install -y --no-install-recommends libonig-dev \
 && docker-php-ext-install mbstring \
 && rm -rf /var/lib/apt/lists/*
RUN a2enmod rewrite deflate expires headers
RUN printf '%s\n' \
    '<Directory /var/www/html>' \
    '    AllowOverride All' \
    '    Require all granted' \
    '</Directory>' \
    > /etc/apache2/conf-available/ujianku.conf \
 && a2enconf ujianku
RUN printf '%s\n' \
    'upload_max_filesize = 12M' \
    'post_max_size = 14M' \
    'memory_limit = 256M' \
    'max_execution_time = 60' \
    'date.timezone = Asia/Jakarta' \
    > /usr/local/etc/php/conf.d/ujianku.ini
WORKDIR /var/www/html
COPY . /var/www/html/
RUN mkdir -p /var/www/html/data && chown -R www-data:www-data /var/www/html/data
EXPOSE 8080
CMD ["sh", "-c", "PORT=${PORT:-8080}; sed -i \"s/Listen 80/Listen ${PORT}/\" /etc/apache2/ports.conf; sed -i \"s/:80>/:${PORT}>/\" /etc/apache2/sites-available/000-default.conf; apache2-foreground"]
