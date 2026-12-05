#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
unset CRATER_TEST_USE_PREFIX
PHP_BIN="${PHP_BIN:-/opt/local/bin/php81}"
for VERSION in before refactoring reengineering; do
 "$PHP_BIN" reengineering/initialize.php "$VERSION"
done
