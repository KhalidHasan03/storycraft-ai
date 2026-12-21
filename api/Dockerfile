FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --ignore-platform-reqs --no-scripts

FROM php:8.3-fpm-alpine AS app

RUN apk add --no-cache \
    bash \
    curl \
    icu-libs \
    libpq \
    libzip \
    oniguruma \
    postgresql-client \
    shadow \
    && apk add --no-cache --virtual .build-deps \
    $PHPIZE_DEPS \
    icu-dev \
    libpq-dev \
    libzip-dev \
    oniguruma-dev \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && docker-php-ext-configure intl \
    && docker-php-ext-install -j"$(nproc)" \
    bcmath \
    intl \
    opcache \
    pdo_pgsql \
    zip \
    && apk del .build-deps

COPY --from=vendor /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY --from=vendor /app/vendor /var/www/html/vendor
COPY . .

RUN cp docker/php.ini "$PHP_INI_DIR/conf.d/99-storycraft.ini" \
    && cp docker/php-fpm-healthcheck /usr/local/bin/php-fpm-healthcheck \
    && chmod +x /usr/local/bin/php-fpm-healthcheck docker-entrypoint.sh \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && addgroup -g 1000 app \
    && adduser -D -u 1000 -G app app \
    && chown -R app:app /var/www/html

USER app

RUN php artisan package:discover --ansi || true

EXPOSE 9000

HEALTHCHECK --interval=15s --timeout=5s --start-period=30s --retries=10 \
    CMD php-fpm-healthcheck || exit 1

ENTRYPOINT ["./docker-entrypoint.sh"]
CMD ["php-fpm"]
