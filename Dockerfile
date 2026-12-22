# Build off the shared production host. No application credentials are build inputs.
FROM composer:2 AS composer
FROM dunglas/frankenphp:1-php8.4-bookworm AS base
WORKDIR /app
RUN install-php-extensions pdo_sqlite curl mbstring opcache
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-marketdesk.ini
FROM base AS build
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY . .
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --classmap-authoritative --no-scripts \
    && composer check-platform-reqs --no-dev
FROM base AS runtime
COPY --from=build /app /app
RUN groupadd -g 10002 marketdesk && useradd -u 10002 -g 10002 -M -d /app -s /usr/sbin/nologin marketdesk \
    && mkdir -p /var/marketdesk storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache \
    && chown -R 10002:10002 /var/marketdesk /app/storage /app/bootstrap/cache \
    && chmod 0755 /app/docker/start.sh
USER 10002:10002
ENV XDG_DATA_HOME=/data XDG_CONFIG_HOME=/config GOMEMLIMIT=48MiB GOMAXPROCS=1
EXPOSE 8082
ENTRYPOINT ["/app/docker/start.sh"]
