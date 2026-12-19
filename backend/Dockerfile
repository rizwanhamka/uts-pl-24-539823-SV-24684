# syntax=docker/dockerfile:1

FROM dunglas/frankenphp:1.14.2-php8.4.29-alpine AS base

# Perbarui paket OS Alpine (tambal CVE yang sudah memiliki fix) dan pasang ekstensi PHP
RUN apk upgrade --no-cache \
    && install-php-extensions pdo_mysql opcache zip

# ---- Tahap 1: pasang dependensi Composer (tidak ikut ke image runtime) ----
FROM base AS deps
COPY --from=composer:2.8.12 /usr/bin/composer /usr/bin/composer
WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY . .
RUN composer dump-autoload --optimize --no-dev

# ---- Tahap 2: image runtime non-root ----
FROM base AS runtime

LABEL org.opencontainers.image.source="https://github.com/rizwanhamka/uts-pl-24-539823-sv-24684"

RUN addgroup -S -g 10001 app \
    && adduser -S -D -H -u 10001 -G app app \
    && mkdir -p /app /data/caddy /config/caddy \
    && chown -R app:app /app /data/caddy /config/caddy

WORKDIR /app

COPY --chown=app:app . .
COPY --from=deps --chown=app:app /app/vendor ./vendor
COPY --from=deps --chown=app:app /app/bootstrap/cache ./bootstrap/cache

RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R app:app storage bootstrap/cache \
    && chmod -R ug+rwx storage bootstrap/cache

COPY --chown=app:app Caddyfile /etc/frankenphp/Caddyfile
COPY --chown=app:app docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod 755 /usr/local/bin/docker-entrypoint.sh

USER app

EXPOSE 8000

HEALTHCHECK --interval=10s --timeout=5s --start-period=40s --retries=10 \
  CMD curl -fsS http://localhost:8000/up || exit 1

ENTRYPOINT ["docker-entrypoint.sh"]
