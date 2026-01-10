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

WORKDIR /var/www/html
