@ECHO OFF
SETLOCAL
FOR /F %%E IN ('echo prompt $E ^| cmd /d /q') DO SET "escape=%%E"

CD /D "%~dp0.."
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO.
ECHO %escape%[36mChecking Composer...%escape%[0m
CALL composer install --prefer-dist
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
CALL composer validate --strict
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO.
ECHO %escape%[36mOutdated:%escape%[0m
CALL composer outdated --direct

ECHO.
ECHO %escape%[36mSecurity audit:%escape%[0m
CALL composer audit --locked --abandoned=report
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO.
ECHO %escape%[36mChecking code syntax...%escape%[0m
CALL vendor\bin\parallel-lint.bat SourceCode Tests DevelopmentTools
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO.
ECHO %escape%[36mCode Analysis...%escape%[0m
CALL vendor\bin\phpstan.phar.bat analyse --configuration=Configuration/phpstan.neon
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO.
ECHO %escape%[36mChecking Code Quality - SourceCode...%escape%[0m
CALL vendor\bin\phpmd.bat analyze --ruleset Configuration/phpmd.xml --threads=1 SourceCode
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
ECHO %escape%[36mChecking Code Quality - Tests...%escape%[0m
CALL vendor\bin\phpmd.bat analyze --ruleset Configuration/phpmd.tests.xml --threads=1 Tests
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO.
ECHO %escape%[36mChecking Code Styles - SourceCode...%escape%[0m
CALL vendor\bin\phpcs.bat --standard=Configuration/ruleset.xml SourceCode
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
ECHO %escape%[36mChecking Code Styles - Tests...%escape%[0m
CALL vendor\bin\phpcs.bat --standard=Configuration/ruleset.tests.xml Tests
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO.
ECHO %escape%[36mRunning Automated Tests...%escape%[0m
IF EXIST Tests\coverage\summary.txt DEL /Q Tests\coverage\summary.txt
SET "XDEBUG_MODE=coverage"
CALL vendor\bin\phpunit.bat --configuration Tests\phpunit.xml --coverage-text=Tests/coverage/summary.txt --only-summary-for-coverage-text
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
IF NOT EXIST Tests\coverage\summary.txt EXIT /B 1

ECHO.
FOR /F "tokens=2 delims=:" %%C IN ('findstr /C:"Lines:" Tests\coverage\summary.txt') DO FOR /F %%P IN ("%%C") DO ECHO %escape%[36mLine coverage: %%P%escape%[0m

ECHO.
ECHO %escape%[36mGenerating Documentation...%escape%[0m
php vendor\bin\phpdoc --setting=graphs.enabled=false --title ApiTest -d SourceCode -t Documentation --ignore "SourceCode/stubs/**"
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

IF /I NOT "%~1"=="publish" EXIT /B 0

SET "branch="
FOR /F "delims=" %%B IN ('git branch --show-current') DO SET "branch=%%B"
IF NOT "%branch%"=="main" EXIT /B 1
FOR /F "delims=" %%S IN ('git status --porcelain 2^>^&1') DO (
    ECHO Commit all changes before publishing.
    EXIT /B 1
)

SET "version="
SET "versionFile=SourceCode\Authorizer.php"

FOR /F "tokens=3" %%V IN ('findstr /C:"@version" %versionFile%') DO IF NOT DEFINED version SET "version=%%V"
SET version | FINDSTR /R /X /C:"version=[0-9][0-9]*\.[0-9][0-9]*\.[0-9][0-9]*" >NUL
IF ERRORLEVEL 1 EXIT /B 1

ECHO Publishing v%version%...
git tag --annotate --message "Release %version%" "%version%"
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
git push --atomic --no-follow-tags origin HEAD:refs/heads/main "refs/tags/v%version%"
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
CALL gh release create "v%version%" --notes-file Support/releaseNotes.md --verify-tag
EXIT /B %ERRORLEVEL%
