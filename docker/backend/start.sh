#!/bin/sh
set -e

[ -f vendor/autoload.php ] || composer install --no-interaction

if [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate --no-interaction
fi

php artisan migrate --force --seed --no-interaction

exec php artisan serve --host=0.0.0.0 --port=8000
