# ==============================================================================
# Dockerfile สำหรับ CS-DocProject (Laravel Web App)
# ใช้งานบน PHP 8.2-Apache พร้อมติดตั้ง Extension ที่จำเป็นครบถ้วน:
# pdo_pgsql, pgsql, pdo_mysql, gd, zip, bcmath
# ==============================================================================
FROM php:8.2-apache

# 1. ติดตั้ง System Dependencies ที่จำเป็นสำหรับ Laravel & Collabora Conversion
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpq-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    zip \
    unzip \
    git \
    curl \
    && rm -rf /var/lib/apt/lists/*

# 2. ติดตั้งและตั้งค่า PHP Extensions (รองรับ PostgreSQL, MySQL, GD, Zip)
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_pgsql \
        pgsql \
        pdo_mysql \
        gd \
        zip \
        bcmath \
        opcache

# 2.1 ตั้งค่า PHP Production (OPcache + Upload/Memory Limits)
RUN { \
    echo 'upload_max_filesize=100M'; \
    echo 'post_max_size=110M'; \
    echo 'memory_limit=512M'; \
    echo 'max_execution_time=120'; \
    echo 'opcache.enable=1'; \
    echo 'opcache.memory_consumption=128'; \
    echo 'opcache.interned_strings_buffer=16'; \
    echo 'opcache.max_accelerated_files=10000'; \
    echo 'opcache.validate_timestamps=0'; \
    echo 'opcache.save_comments=1'; \
} > /usr/local/etc/php/conf.d/99-production.ini

# 3. เปิดใช้งาน Apache mod_rewrite สำหรับระบบ Route ของ Laravel
RUN a2enmod rewrite

# 3.1 ตั้งค่า Apache KeepAlive ให้รองรับ Cloudflare Tunnel / Reverse Proxy (กัน ERR_HTTP2_PROTOCOL_ERROR)
RUN { \
    echo 'KeepAlive On'; \
    echo 'KeepAliveTimeout 75'; \
    echo 'MaxKeepAliveRequests 0'; \
} > /etc/apache2/conf-available/keepalive-proxy.conf \
    && a2enconf keepalive-proxy

# 4. ตั้งค่า DocumentRoot ของ Apache ให้ชี้ไปที่โฟลเดอร์ /public ของ Laravel
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# 5. กำหนด Working Directory
WORKDIR /var/www/html

# 6. คัดลอก Composer จาก Image ทางการ
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# 7. คัดลอกไฟล์โปรเจกต์ทั้งหมดเข้าสู่ Container
COPY . /var/www/html

# 8. ติดตั้ง Composer Dependencies (สำหรับ Production: ปิด dev dependencies และทำ autoloader optimize)
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# 9. ปรับสิทธิ์การเขียนไฟล์สำหรับ storage, bootstrap/cache, document และ profile_image
RUN mkdir -p /var/www/html/public/document /var/www/html/public/profile_image \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public/document /var/www/html/public/profile_image \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public/document /var/www/html/public/profile_image

# 10. พอร์ตที่ Apache ให้บริการภายใน Container
EXPOSE 80

CMD ["apache2-foreground"]
