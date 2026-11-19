# ============================================================
#  Ujianku - image PHP + Apache untuk hosting (Render/VPS)
#  Deploy: docker build -t ujianku . && docker run -p 8080:8080 \
#            -e SUPABASE_URL=... -e SUPABASE_KEY=... ujianku
# ============================================================
FROM php:8.2-apache

# ekstensi yang dipakai kode: mbstring (mb_strlen/mb_strtolower).
# curl sudah aktif bawaan image resmi php.
RUN apt-get update \
 && apt-get install -y --no-install-recommends libonig-dev \
 && docker-php-ext-install mbstring \
 && rm -rf /var/lib/apt/lists/*

# modul apache: rewrite + kompresi + header (dipakai .htaccess)
RUN a2enmod rewrite deflate expires headers

# .htaccess harus dibaca; DocumentRoot tetap /var/www/html
RUN printf '%s\n' \
    '<Directory /var/www/html>' \
    '    AllowOverride All' \
    '    Require all granted' \
    '</Directory>' \
    > /etc/apache2/conf-available/ujianku.conf \
 && a2enconf ujianku

# batas upload foto soal (default 2M terlalu kecil)
RUN printf '%s\n' \
    'upload_max_filesize = 12M' \
    'post_max_size = 14M' \
    'memory_limit = 256M' \
    'max_execution_time = 60' \
    'date.timezone = Asia/Jakarta' \
    > /usr/local/etc/php/conf.d/ujianku.ini

WORKDIR /var/www/html
COPY . /var/www/html/

# folder tulis lokal untuk rate-limit login (ephemeral di hosting, tidak masalah)
RUN mkdir -p /var/www/html/data && chown -R www-data:www-data /var/www/html/data

EXPOSE 8080

# Render memberi port lewat $PORT. Apache dipindah ke port itu saat start.
CMD ["sh", "-c", "PORT=${PORT:-8080}; sed -i \"s/Listen 80/Listen ${PORT}/\" /etc/apache2/ports.conf; sed -i \"s/:80>/:${PORT}>/\" /etc/apache2/sites-available/000-default.conf; apache2-foreground"]
