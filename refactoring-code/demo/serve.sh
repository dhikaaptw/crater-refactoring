#!/bin/sh
# Contoh: sh refactoring-code/demo/serve.sh before
set -eu
cd "$(dirname "$0")/../.."
case "${1:-}" in
    before) DEMO_PORT=8001 ;;
    after) DEMO_PORT=8002 ;;
    *) echo 'Gunakan: sh refactoring-code/demo/serve.sh before|after'; exit 1 ;;
esac
PHP_BIN="${PHP_BIN:-/opt/local/bin/php81}"
export CRATER_DEMO_VERSION="$1"
export APP_URL="http://127.0.0.1:$DEMO_PORT"
export SANCTUM_STATEFUL_DOMAINS="127.0.0.1:$DEMO_PORT"
export SESSION_DOMAIN=127.0.0.1
# Nama cookie berbeda agar login kedua versi tidak saling menimpa.
export SESSION_COOKIE="crater_demo_$1"
echo "DEMO $1: $APP_URL"
echo 'Gunakan data yang sama. Untuk perbandingan nomor, jangan simpan invoice dahulu.'
exec "$PHP_BIN" -S "127.0.0.1:$DEMO_PORT" -t public refactoring-code/demo/router.php
