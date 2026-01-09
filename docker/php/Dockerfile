FROM php:8.5-fpm-alpine

RUN apk add --no-cache \
    libmemcached-dev \
    zlib-dev \
    cyrus-sasl-dev \
    autoconf \
    gcc \
    g++ \
    make

RUN pecl install memcached \
    && docker-php-ext-enable memcached

RUN pecl install redis \
    && docker-php-ext-enable redis

WORKDIR /var/www/html
