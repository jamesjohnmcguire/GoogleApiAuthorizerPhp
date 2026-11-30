@ECHO OFF
SETLOCAL

CD /D "%~dp0.."
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

CALL composer validate --strict
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
CALL composer install --prefer-dist
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO Outdated:
CALL composer outdated --direct

ECHO Security audit:
CALL composer audit --locked
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO Analyzing PHP types...
php SourceCode\vendor\bin\phpstan analyse --configuration=Configuration/phpstan.neon --no-progress
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO Checking code quality...
php SourceCode\vendor\bin\phpmd analyze --no-progress --ruleset=Configuration/phpmd.xml --threads=1 SourceCode tests
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO Checking source code style...
php SourceCode\vendor\bin\phpcs --standard=Configuration/ruleset.xml SourceCode
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
ECHO Checking test code style...
php SourceCode\vendor\bin\phpcs --standard=Configuration/ruleset.tests.xml tests
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO Testing...
CALL DevelopmentTools\unittests.cmd
EXIT /B %ERRORLEVEL%
