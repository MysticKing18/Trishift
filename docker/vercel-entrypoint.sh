#!/bin/sh
set -eu

storage_path="${LARAVEL_STORAGE_PATH:-/tmp/trishift-storage}"
mkdir -p \
    "$storage_path/app/private" \
    "$storage_path/app/public" \
    "$storage_path/framework/cache/data" \
    "$storage_path/framework/sessions" \
    "$storage_path/framework/views" \
    "$storage_path/logs"

exec frankenphp run --config /etc/caddy/Caddyfile
