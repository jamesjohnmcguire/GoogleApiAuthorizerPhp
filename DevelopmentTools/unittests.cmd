@ECHO OFF
SETLOCAL
PUSHD "%~dp0.." || EXIT /B 1

php vendor\bin\phpunit --configuration tests\phpunit.xml %*
SET "testExitCode=%ERRORLEVEL%"

POPD
EXIT /B %testExitCode%
