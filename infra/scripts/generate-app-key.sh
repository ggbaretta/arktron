#!/usr/bin/env sh
# Generates APP_KEY into the root .env and restarts the PHP containers so they pick it up.
set -eu
key=$(docker compose exec -T app php artisan key:generate --show)
sed -i.bak "s|^APP_KEY=.*|APP_KEY=${key}|" .env && rm -f .env.bak
docker compose up -d --force-recreate app worker
echo "APP_KEY generated."
