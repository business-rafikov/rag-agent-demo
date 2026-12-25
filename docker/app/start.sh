#!/bin/sh
set -eu
cd /srv/app

# The key that protects sessions. Taken from .env, or created once and kept in the volume "state".
if [ -z "${APP_KEY:-}" ]; then
    if [ "$1" = worker ] && [ ! -s /state/app.key ]; then
        php -r 'echo "base64:".base64_encode(random_bytes(32));' > /state/app.key.new
        mv /state/app.key.new /state/app.key
    fi
    until [ -s /state/app.key ]; do sleep 1; done
    APP_KEY=$(cat /state/app.key)
    export APP_KEY
fi

if [ "$1" = worker ]; then
    php artisan migrate --force --no-interaction
    php artisan demo:prepare
    touch /state/ready
    # The import runs beside the queue, so that exports work while documents are still being read.
    php artisan demo:import || echo "The import ended with errors, see above" &
    exec php artisan queue:work --tries=1 --timeout=300 --sleep=2
fi

until [ -e /state/ready ]; do sleep 1; done
exec php-fpm
