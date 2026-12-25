#!/bin/sh
# Prepares the test database and runs the tests. Arguments go to PHPUnit.
# The tests use the company database and only the files named in files.txt, because reading all files takes long.
set -eu
cd /srv/app
part=/tmp/dataset
mkdir -p "$part/documents"
cp -r "$DATASET_PATH/database" "$part/"
(cd "$DATASET_PATH/documents" && xargs cp --parents -t "$part/documents") <tests/files.txt
export DATASET_PATH="$part"
php artisan migrate --force --no-interaction -q
php artisan demo:prepare -q
php artisan demo:import
vendor/bin/pint --test -q
vendor/bin/phpstan analyse --no-progress --memory-limit=1G -q
exec php vendor/bin/phpunit "$@"
