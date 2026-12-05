#!/bin/sh
set -u
cd "$(dirname "$0")/.."
PHP_BIN="${PHP_BIN:-/opt/local/bin/php81}"
for VERSION in before refactoring reengineering; do
 echo "=== $VERSION ==="
 "$PHP_BIN" reengineering/test-workflow.php "$VERSION"
 # Versi lama diharapkan gagal memenuhi persyaratan atomicity baru.
done
