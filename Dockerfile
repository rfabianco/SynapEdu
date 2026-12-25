FROM php:8.4-fpm-alpine

# Argumentos de usuario
ARG WWWGROUP=1000
ARG WWWUSER=1000

# Instalar dependencias del sistema, PostgreSQL, GD, Zip, Intl, Node.js 22 y Composer
RUN apk add --no-cache \
    bash \
    curl \
    git \
    unzip \
    zip \
    libpq-dev \
    libzip-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libwebp-dev \
    icu-dev \
    oniguruma-dev \
    sqlite-dev \
    nodejs \
    npm \
    supervisor

# Configurar e instalar extensiones PHP requeridas por Laravel 13 + PostgreSQL + Livewire + Excel/Imágenes
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_pgsql \
        pgsql \
        pdo_sqlite \
        pdo_mysql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
        intl \
        opcache

# Instalar Composer 2 oficial
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Configuración optimizada de PHP para producción y desarrollo (subidas multimedia y OPcache)
COPY docker/php/local.ini /usr/local/etc/php/conf.d/local.ini

WORKDIR /var/www/html

# Copiar entrypoint
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]
