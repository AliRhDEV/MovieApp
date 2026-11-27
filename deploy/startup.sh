#!/usr/bin/env bash
set -euo pipefail

cd /home/site/wwwroot

# Keep Azure's PHP configuration, but serve Laravel's public folder.
sed -i \
    's|root /home/site/wwwroot;|root /home/site/wwwroot/public;|' \
    /etc/nginx/sites-available/default

# Send application routes to Laravel.
sed -i \
    '/location \/ {/,/}/c\    location / {\n        try_files $uri $uri/ /index.php?$query_string;\n    }' \
    /etc/nginx/sites-available/default

mkdir -p storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

php artisan config:clear
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
# Without this, Laravel scans app/Listeners on every request to find the listeners.
php artisan event:cache

nginx -t
service nginx reload