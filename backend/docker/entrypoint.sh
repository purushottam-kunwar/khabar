#!/bin/sh
set -e

# Caches that must be built from the *runtime* environment, not baked into the
# image: they capture env values, and an image is built before those are known.
php artisan config:cache
php artisan route:cache
php artisan event:cache

# Only the web role owns migrations — the compose file sets this on that one
# service. That single-writer guarantee is what keeps them safe, rather than a
# lock: `--isolated` would take its lock in the `cache_locks` table, which does
# not exist until the very migrations it is guarding have run.
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
  echo "Running migrations..."
  php artisan migrate --force
fi

exec "$@"
