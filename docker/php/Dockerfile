FROM php:8.5-fpm-alpine

RUN apk add --no-cache \
    libmemcached-dev \
    zlib-dev \
    cyrus-sasl-dev \
    autoconf \
    gcc \
    g++ \
    make \
    sqlite-dev

RUN pecl install memcached \
    && docker-php-ext-enable memcached

RUN pecl install redis \
    && docker-php-ext-enable redis

RUN docker-php-ext-install pdo_sqlite

RUN pecl install apcu \
    && docker-php-ext-enable apcu

RUN echo "apc.enabled=1" >> /usr/local/etc/php/conf.d/docker-php-ext-apcu.ini
RUN echo "apc.enable_cli=1" >> /usr/local/etc/php/conf.d/docker-php-ext-apcu.ini

WORKDIR /var/www/html
