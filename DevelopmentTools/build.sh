#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"
cd ..

echo
printf '\033[36mChecking Composer...\033[0m\n'
composer install --prefer-dist
composer validate --strict

echo
printf '\033[36mOutdated:\033[0m\n'
composer outdated --direct || true

echo
printf '\033[36mSecurity Audit:\033[0m\n'
composer audit --locked

echo
printf '\033[36mChecking Code Syntax...\033[0m\n'
vendor/bin/parallel-lint SourceCode Tests DevelopmentTools

echo
printf '\033[36mCode Analysis...\033[0m\n'
vendor/bin/phpstan.phar analyse --configuration=Configuration/phpstan.neon

echo
printf '\033[36mChecking Code Quality - SourceCode...\033[0m\n'
vendor/bin/phpmd analyze --ruleset Configuration/phpmd.xml --threads=1 SourceCode
printf '\033[36mChecking Code Quality - Tests...\033[0m\n'
vendor/bin/phpmd analyze --ruleset=Configuration/phpmd.tests.xml --threads=1 Tests

echo
printf '\033[36mChecking Code Styles - SourceCode...\033[0m\n'
vendor/bin/phpcs --standard=Configuration/ruleset.xml SourceCode
printf '\033[36mChecking Code Styles - Tests...\033[0m\n'
vendor/bin/phpcs --standard=Configuration/ruleset.tests.xml Tests

echo
printf '\033[36mRunning Automated Tests...\033[0m\n'
rm -f Tests/coverage/summary.txt
XDEBUG_MODE=coverage vendor/bin/phpunit --configuration Tests/phpunit.xml --coverage-text=Tests/coverage/summary.txt --only-summary-for-coverage-text
test -s Tests/coverage/summary.txt
awk '/Lines:/ {sub(/.*Lines:[[:space:]]*/, ""); printf "Line coverage: %s\n", $1}' Tests/coverage/summary.txt

echo
echo Generating Documentation...
vendor/bin/phpdoc --setting=graphs.enabled=false --title ApiTest -d SourceCode -t Documentation --ignore "SourceCode/stubs/**"

if [[ ${1:-} == "publish" ]]; then
	[[ $(git branch --show-current) == "main" ]] || exit 1
	changes=$(git status --porcelain)
	[[ -z $changes ]] || exit 1
	versionFile="SourceCode/Authorizer.php"
	version=$(awk '$2 == "@version" { sub(/\r$/, "", $3); print $3; exit }' "$versionFile")
	[[ $version =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || exit 1

	printf '\033[36mPublishing v$version...\033[0m\n'
	git tag --annotate --message "Release $version" "v$version"
	git push --atomic --no-follow-tags origin HEAD:refs/heads/main "refs/tags/$version"
	gh release create "$version" --notes-file Support/releaseNotes.md --verify-tag
fi
