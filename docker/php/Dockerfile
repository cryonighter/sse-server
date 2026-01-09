FROM php:8.3-fpm-alpine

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

WORKDIR /var/www/html
