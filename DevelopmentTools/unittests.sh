#!/usr/bin/env bash
set -euo pipefail

cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.."

php vendor/bin/phpunit --configuration tests/phpunit.xml "$@"
