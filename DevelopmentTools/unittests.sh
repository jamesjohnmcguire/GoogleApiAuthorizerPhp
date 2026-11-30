#!/usr/bin/env bash
set -euo pipefail

cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.."

php SourceCode/vendor/bin/phpunit --configuration tests/phpunit.xml "$@"
