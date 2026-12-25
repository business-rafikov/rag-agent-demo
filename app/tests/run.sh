#!/bin/sh
# Prepares the test database with the sample dataset and runs the tests. Arguments go to PHPUnit.
set -eu
cd /srv/app
php artisan migrate --force --no-interaction -q
php artisan demo:prepare -q
php artisan demo:import
vendor/bin/pint --test -q
vendor/bin/phpstan analyse --no-progress --memory-limit=1G -q
exec php vendor/bin/phpunit "$@"
