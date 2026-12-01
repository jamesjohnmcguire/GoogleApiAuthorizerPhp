#!/usr/bin/env bash
set -euo pipefail

cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.."

printf '\033[36mChecking Composer...\033[0m\n'
composer install --prefer-dist
composer validate --strict
printf '\033[36mOutdated:\033[0m\n'
composer outdated --direct || true
printf '\033[36mSecurity audit:\033[0m\n'
composer audit --locked

echo
echo Checking code syntax...
SourceCode/vendor/bin/parallel-lint --exclude SourceCode/vendor SourceCode tests DevelopmentTools

echo
echo Code Analysis...
SourceCode/vendor/bin/phpstan.phar analyse --configuration=Configuration/phpstan.neon --no-progress

echo
echo Checking Code Quality...
SourceCode/vendor/bin/phpmd analyze --no-progress --ruleset=Configuration/phpmd.xml --threads=1 SourceCode tests

echo
echo Checking Code Styles...
SourceCode/vendor/bin/phpcs --standard=Configuration/ruleset.xml SourceCode
SourceCode/vendor/bin/phpcs --standard=Configuration/ruleset.tests.xml tests

echo
echo Running Automated Tests...
SourceCode/vendor/bin/phpunit --configuration tests/phpunit.xml

if [[ ${1:-} == "publish" ]]; then
	[[ $(git branch --show-current) == "main" ]] || exit 1
	changes=$(git status --porcelain)
	[[ -z $changes ]] || exit 1
	version=$(awk '$1 == "##" { sub(/\r$/, "", $2); print $2; exit }' Support/releaseNotes.md)
	[[ $version =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || exit 1

	echo "Publishing $version..."
	git tag --annotate --message "Release $version" "$version"
	git push --atomic --no-follow-tags origin HEAD:refs/heads/main "refs/tags/$version"
	gh release create "$version" --notes-file Support/releaseNotes.md --verify-tag
fi
