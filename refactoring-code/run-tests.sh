#!/bin/sh
# Run the same characterization tests against the original and refactored implementations.
set -eu
cd "$(dirname "$0")/.."
PHP_BIN="${PHP_BIN:-/opt/local/bin/php81}"
"$PHP_BIN" vendor/bin/phpunit --bootstrap refactoring-code/before/bootstrap.php tests/Unit/SerialNumberFormatterTest.php --log-junit refactoring-code/before/test-results.xml
"$PHP_BIN" vendor/bin/phpunit tests/Unit/SerialNumberFormatterTest.php --log-junit refactoring-code/after/test-results.xml
