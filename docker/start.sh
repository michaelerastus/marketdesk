#!/bin/sh
set -eu
: "${APP_KEY:?Set a dedicated MarketDesk app key}"
: "${ATLAS_API_KEY:?Set the Atlas merchant key}"
: "${MARKETDESK_ADMIN_TOKEN:?Set a dedicated merchant console key}"
cd /app
php artisan marketdesk:setup
exec frankenphp run --config /app/docker/Caddyfile --adapter caddyfile
