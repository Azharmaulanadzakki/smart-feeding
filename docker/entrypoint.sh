#!/bin/sh
set -e

cd /app

# Render menjalankan container dengan filesystem ephemeral.
# Pastikan direktori yang perlu ditulis tersedia setiap kali boot.
mkdir -p \
    bootstrap/cache \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs

# Package manifest harus ada sebelum config:cache dijalankan.
php artisan package:discover --ansi

php artisan config:cache
php artisan view:cache

# Migrasi sel aman; seeder punya guard "skip bila data sudah ada",
# sehingga restart/redeploy tidak menggandakan akun demo.
php artisan migrate --force
php artisan db:seed --force

exec frankenphp run --config /etc/caddy/Caddyfile
