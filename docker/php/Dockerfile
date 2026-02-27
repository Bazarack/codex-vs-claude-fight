FROM php:8.3-fpm-alpine

# System dependencies for PHP extensions
# Note: the base php:8.3-fpm-alpine image already includes:
#   ctype, iconv, dom, xml, simplexml, xmlwriter, xmlreader,
#   mbstring, openssl, curl, sodium, json, phar, tokenizer
RUN apk add --no-cache \
    postgresql-dev \
    icu-dev \
    libzip-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    gmp-dev \
    openssl \
    linux-headers \
    $PHPIZE_DEPS \
    && docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_pgsql \
        intl \
        zip \
        opcache \
        bcmath \
        gd \
        gmp \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

RUN addgroup -g 1000 appgroup && adduser -u 1000 -G appgroup -s /bin/sh -D appuser

COPY docker/php/php.ini /usr/local/etc/php/conf.d/custom.ini

RUN mkdir -p var/cache var/log && chown -R appuser:appgroup var

USER appuser

EXPOSE 9000
CMD ["php-fpm"]
