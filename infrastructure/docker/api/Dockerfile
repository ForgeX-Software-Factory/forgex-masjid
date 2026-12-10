# syntax=docker/dockerfile:1
# ForgeX Masjid Laravel API. One image, three roles chosen at run time with
# CONTAINER_ROLE: web (Apache + PHP), worker (queue) and scheduler.
# Build from the repository root:
#   docker build -f infrastructure/docker/api/Dockerfile -t forgex-api .

FROM composer:2.9 AS vendor
WORKDIR /app
COPY apps/api/composer.json apps/api/composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader
COPY apps/api/ ./
RUN composer dump-autoload --no-dev --classmap-authoritative --no-scripts

FROM php:8.5.13-apache AS runtime

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pcntl \
    && apt-get purge -y --auto-remove libpq-dev \
    && apt-get install -y --no-install-recommends libpq5 \
    && rm -rf /var/lib/apt/lists/*

COPY infrastructure/docker/api/php.ini /usr/local/etc/php/conf.d/zz-forgex.ini
COPY infrastructure/docker/api/apache.conf /etc/apache2/sites-available/000-default.conf
RUN a2enmod rewrite headers remoteip \
    && sed -i 's/^ServerTokens .*/ServerTokens Prod/; s/^ServerSignature .*/ServerSignature Off/' /etc/apache2/conf-available/security.conf \
    && sed -ri 's/Listen 80$/Listen 8080/' /etc/apache2/ports.conf

WORKDIR /var/www/html
COPY --from=vendor --chown=www-data:www-data /app ./
RUN rm -rf tests .env .env.* storage/logs/* bootstrap/cache/*.php \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
    && chown -R www-data:www-data storage bootstrap/cache

COPY infrastructure/docker/api/entrypoint.sh /usr/local/bin/forgex-entrypoint
RUN chmod 0755 /usr/local/bin/forgex-entrypoint

USER www-data
ENV CONTAINER_ROLE=web \
    LOG_CHANNEL=stderr \
    APP_ENV=production \
    APP_DEBUG=false
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD if [ "$CONTAINER_ROLE" = web ]; then php -r 'exit(@file_get_contents("http://127.0.0.1:8080/up") === false ? 1 : 0);'; else exit 0; fi
ENTRYPOINT ["forgex-entrypoint"]
