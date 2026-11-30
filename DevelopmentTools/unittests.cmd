@ECHO OFF
SETLOCAL
PUSHD "%~dp0.." || EXIT /B 1

php SourceCode\vendor\bin\phpunit -c tests\phpunit.xml %*
SET "testExitCode=%ERRORLEVEL%"

POPD
EXIT /B %testExitCode%
