# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# Laravel + Filament, served by FrankenPHP.
#
# One image runs all three roles — web, queue worker, scheduler — because they
# are the same application with different entrypoints. Keeping them identical
# means a deploy cannot leave a worker running last week's code.
# ---------------------------------------------------------------------------

FROM dunglas/frankenphp:1-php8.4-alpine AS base

# pdo_mysql to talk to the database; opcache because interpreting the same
# framework on every request is the single biggest avoidable cost. Installed in
# a shared base so dependencies are resolved against exactly the extension set
# they will run on — a composer image with a different one can satisfy the
# lockfile and still be wrong.
RUN install-php-extensions pdo_mysql opcache intl zip bcmath pcntl


FROM base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY composer.json composer.lock ./

# No dev dependencies and no scripts: artisan is not available yet at this
# point, so package discovery has to wait until the full source is present.
RUN composer install \
      --no-dev \
      --no-scripts \
      --no-autoloader \
      --prefer-dist \
      --no-interaction

COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev


FROM base AS app

# Production php.ini, plus a JIT-less opcache tuned for a long-lived process.
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf '%s\n' \
      'opcache.enable=1' \
      'opcache.memory_consumption=192' \
      'opcache.max_accelerated_files=20000' \
      'opcache.validate_timestamps=0' \
      'expose_php=Off' \
      > "$PHP_INI_DIR/conf.d/khabar.ini"

WORKDIR /app

COPY --from=vendor /app /app

# Uploaded media and the framework's own scratch space must be writable, and
# public/storage is how uploads become reachable over HTTP.
RUN mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache \
 && ln -sfn /app/storage/app/public /app/public/storage \
 && chown -R www-data:www-data storage bootstrap/cache public/storage

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

ENV SERVER_NAME=:8000
EXPOSE 8000

HEALTHCHECK --interval=15s --timeout=5s --start-period=30s --retries=5 \
  CMD wget -qO- http://127.0.0.1:8000/up >/dev/null 2>&1 || exit 1

ENTRYPOINT ["entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
