# Repository Guidelines

## Project Structure

This Composer library authorizes Google API clients. The PSR-4 namespace `DigitalZenWorks\GoogleApiAuthorization` maps to `SourceCode/`. `Authorizer.php` implements discovery and explicit authorization flows, `Mode.php` defines the available modes, and `GoogleApiAuthorization.php` loads the library and Composer autoloader. See `README.md` for usage examples, `tests/UnitTests.php` for the PHPUnit suite, and `DevelopmentTools/` for Windows and Bash scripts.

## Build and Development Commands

Run these commands from the repository root with Composer and PHP 8.4.1 or later for the locked development tools.

- `composer install --prefer-dist` installs runtime and development dependencies under `SourceCode/vendor/`.
- `composer validate --strict` validates the package metadata and checks that the lock file is current.
- `php SourceCode/vendor/bin/phpcs --standard=Configuration/ruleset.xml SourceCode` checks the library against its custom coding standard.
- `.\DevelopmentTools\build.cmd` runs validation, installation, an outdated-dependency report, a security audit, PHPStan, PHPMD, PHPCS, and PHPUnit.
- `bash DevelopmentTools/build.sh` runs the same checks in Bash.

## Coding Style and Naming

Follow `.editorconfig` and `Configuration/ruleset.xml`. Use UTF-8, LF line endings, a final newline, and tabs displayed at four columns in PHP files. Put opening braces on their own lines and keep one operation per line. Match PascalCase type names to filenames and use descriptive camelCase names made from complete words for methods and variables.

Use long-form script and CLI switches in alphabetical order when the order does not affect behavior.

## Testing

Run PHPUnit 13 with `.\DevelopmentTools\unittests.cmd` or `bash DevelopmentTools/unittests.sh`. Name tests for the authorization path and expected result, such as `testDiscoverServiceAccountFileSuccess`. Cover successful authorization and missing-credential cases for affected paths. The suite sets no numeric coverage threshold.

For live Google Drive checks, set `GOOGLEAPIAUTHORIZER_TEST_DIRECTORY` to a directory containing `credentials.json`, `ServiceAccount.json`, and `tokens.json`. Keep credential and token files outside the checkout.

## Commits and Pull Requests

Fork the repository and create a branch such as `feature/describe-change`. Use short, action-led commit subjects such as `Upgrade to PHPUnit 10` or `Add more discovery tests`. In the pull request, summarize the behavior change, link any related issue, and report which checks ran, including any live tests skipped due to credential availability.
