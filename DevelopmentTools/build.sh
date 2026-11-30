#!/usr/bin/env bash
set -euo pipefail

cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.."

composer validate --strict
composer install --prefer-dist

echo 'Outdated:'
composer outdated --direct || true

echo 'Security audit:'
composer audit --locked

echo 'Analyzing PHP types...'
php SourceCode/vendor/bin/phpstan analyse --configuration=Configuration/phpstan.neon --no-progress

echo 'Checking code quality...'
php SourceCode/vendor/bin/phpmd analyze --no-progress --ruleset=Configuration/phpmd.xml --threads=1 SourceCode tests

echo 'Checking source code style...'
php SourceCode/vendor/bin/phpcs --standard=Configuration/ruleset.xml SourceCode

echo 'Checking test code style...'
php SourceCode/vendor/bin/phpcs --standard=Configuration/ruleset.tests.xml tests

echo 'Testing...'
bash DevelopmentTools/unittests.sh
