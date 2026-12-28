# Stage 1: Base
FROM php:8.6-fpm-alpine@sha256:c4b07d9447585a52c9a8436ef86b416be68c9ba69cc6cfc174ad5a274be76499 AS base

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

# pecl/PEAR is no longer bundled in the php:8.6 images ("pecl: not found"),
# so fetch the extension tarball from pecl.php.net and build it directly.
# (The unversioned redis.tgz URL returns 404; pin a version instead.
# redis 6.3.0 fails to compile on PHP 8.6 — removed APIs such as
# XtOffsetOf/ZEND_WRONG_PARAM_COUNT — despite declaring no PHP upper
# bound. 6.4.0RC3 explicitly adds PHP 8.6 compatibility fixes, so it is
# pinned here until 6.4.0 stable ships.)
RUN curl -fsSL https://pecl.php.net/get/redis-6.4.0RC3.tgz -o /tmp/redis.tgz \
    && mkdir -p /usr/src/php/ext/redis \
    && tar -xzf /tmp/redis.tgz -C /usr/src/php/ext/redis --strip-components=1 \
    && docker-php-ext-install redis \
    && docker-php-ext-enable redis \
    && rm -f /tmp/redis.tgz \
    && apk del .build-deps

COPY --from=composer:2@sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Stage 2: Development
FROM base AS development

# Xdebug is not installed in this stage: pecl is gone from the php:8.6
# images, and the latest stable xdebug (3.5.3) declares php <= 8.5.99 in
# its package.xml, so no PHP 8.6-compatible Xdebug release exists yet.
# Re-add via the pecl.php.net tarball method above once Xdebug supports
# PHP 8.6.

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

HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
    CMD php -r "exit(@fsockopen('127.0.0.1', 9000) ? 0 : 1);"

CMD ["php-fpm"]
