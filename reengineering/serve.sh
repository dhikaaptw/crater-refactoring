#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
case "${1:-}" in
 before) PROJECT=before; PORT=8101 ;;
 refactoring) PROJECT=after-refactoring; PORT=8102 ;;
 reengineering) PROJECT=after-reengineering; PORT=8103 ;;
 *) echo 'Gunakan: sh reengineering/serve.sh before|refactoring|reengineering'; exit 1 ;;
esac
PHP_BIN="${PHP_BIN:-/opt/local/bin/php81}"
export CRATER_DEMO_PROJECT="$PROJECT"
export CRATER_DEMO_PORT="$PORT"
export CRATER_DEMO_PREFIX=0
ROOT="$PWD"
cd "comparison/$PROJECT"
echo "Versi $PROJECT: http://127.0.0.1:$PORT"
exec "$PHP_BIN" -S "127.0.0.1:$PORT" -t public "$ROOT/reengineering/router.php"
