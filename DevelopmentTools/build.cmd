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

ECHO Checking source code style...
php SourceCode\vendor\bin\phpcs -sp --standard=Configuration/ruleset.xml SourceCode
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
ECHO Checking test code style...
php SourceCode\vendor\bin\phpcs -sp --standard=Configuration/ruleset.tests.xml tests
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO Testing...
CALL DevelopmentTools\unittests.cmd
EXIT /B %ERRORLEVEL%
