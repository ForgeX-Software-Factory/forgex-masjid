#!/bin/sh
# Starts the API in the role given by CONTAINER_ROLE. Configuration comes only
# from the environment (and mounted secret files); nothing is baked in.
set -eu

cd /var/www/html

if [ "$#" -gt 0 ]; then
    # One-off commands, e.g. `php artisan migrate --force`.
    exec "$@"
fi

php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan event:cache --no-interaction

case "${CONTAINER_ROLE:-web}" in
    web)
        exec apache2-foreground
        ;;
    worker)
        exec php artisan queue:work --tries=3 --backoff=30 --max-time=3600 --sleep=3 --no-interaction
        ;;
    scheduler)
        exec php artisan schedule:work --no-interaction
        ;;
    *)
        echo "Unknown CONTAINER_ROLE '${CONTAINER_ROLE}'; expected web, worker or scheduler." >&2
        exit 64
        ;;
esac
