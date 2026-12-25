#!/bin/sh
# Prepares the test database with the sample dataset and runs the tests. Arguments go to PHPUnit.
set -eu
cd /srv/app
php artisan migrate --force --no-interaction -q
php artisan demo:prepare -q
php artisan demo:import
exec php vendor/bin/phpunit "$@"
