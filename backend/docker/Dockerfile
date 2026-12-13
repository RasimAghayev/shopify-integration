# Stage 1: Base
FROM php:8.6-fpm-alpine AS base

RUN apk add --no-cache \
    bash \
    curl \
    libzip-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    oniguruma-dev \
    postgresql-dev \
    git \
    unzip \
    && apk add --no-cache --virtual .build-deps \
    autoconf \
    g++ \
    make

# Note: mbstring is built-in since PHP 8.4
# Note: opcache is intentionally not listed here. The official
# php:8.6-fpm-alpine base image already ships OPcache (loaded via
# conf.d), and re-installing it via docker-php-ext-install fails the
# whole multi-extension install at the install step:
#   cp: can't stat 'modules/*': No such file or directory
#   make: *** [Makefile:89: install-modules] Error 1
# (php-prod.ini only sets [opcache] directives, no zend_extension line,
# consistent with opcache coming from the base image.)
RUN docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_pgsql \
        zip \
        exif \
        pcntl \
        bcmath

# gd is configured and installed separately: combining a pre-configured gd
# with a parallel multi-extension install fails at the install step with
# "cp: can't stat 'modules/*': No such file or directory".
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd

RUN pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Stage 2: Development
FROM base AS development

RUN apk add --no-cache --virtual .build-deps autoconf g++ make linux-headers \
    && pecl install xdebug \
    && docker-php-ext-enable xdebug \
    && apk del .build-deps

COPY docker/php-fpm/php-dev.ini /usr/local/etc/php/conf.d/custom.ini
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]

# Stage 3: Production
FROM base AS production

COPY --chown=www-data:www-data . .

RUN composer install \
    --no-dev \
    --optimize-autoloader \
    --no-interaction

COPY docker/php-fpm/php-prod.ini /usr/local/etc/php/conf.d/custom.ini

RUN chown -R www-data:www-data storage bootstrap/cache

USER www-data

EXPOSE 9000

CMD ["php-fpm"]
