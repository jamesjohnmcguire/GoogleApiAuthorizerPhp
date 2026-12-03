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
CALL SourceCode\vendor\bin\parallel-lint.bat --exclude SourceCode/vendor SourceCode tests DevelopmentTools
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO.
ECHO %escape%[36mCode Analysis...%escape%[0m
CALL SourceCode\vendor\bin\phpstan.phar.bat analyse --configuration=Configuration/phpstan.neon --no-progress
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO.
ECHO %escape%[36mChecking Code Quality...%escape%[0m
CALL SourceCode\vendor\bin\phpmd.bat analyze --no-progress --ruleset=Configuration/phpmd.xml --threads=1 SourceCode tests
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO.
ECHO %escape%[36mChecking Code Styles...%escape%[0m
CALL SourceCode\vendor\bin\phpcs.bat --standard=Configuration/ruleset.xml SourceCode
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
CALL SourceCode\vendor\bin\phpcs.bat --standard=Configuration/ruleset.tests.xml tests
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO.
ECHO %escape%[36mRunning Automated Tests...%escape%[0m
CALL SourceCode\vendor\bin\phpunit.bat --configuration tests\phpunit.xml
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

IF NOT "%~1"=="publish" EXIT /B 0

SET "branch="
FOR /F "delims=" %%B IN ('git branch --show-current') DO SET "branch=%%B"
IF NOT "%branch%"=="main" EXIT /B 1
FOR /F "delims=" %%S IN ('git status --porcelain 2^>^&1') DO (
    ECHO Commit all changes before publishing.
    EXIT /B 1
)

SET "version="
FOR /F "tokens=2" %%V IN ('FINDSTR /B /C:"## " Support\releaseNotes.md') DO IF NOT DEFINED version SET "version=%%V"
SET version | FINDSTR /R /X /C:"version=[0-9][0-9]*\.[0-9][0-9]*\.[0-9][0-9]*" >NUL
IF ERRORLEVEL 1 EXIT /B 1

ECHO Publishing %version%...
git tag --annotate --message "Release %version%" "%version%"
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
git push --atomic --no-follow-tags origin HEAD:refs/heads/main "refs/tags/%version%"
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
CALL gh release create "%version%" --notes-file Support/releaseNotes.md --verify-tag
EXIT /B %ERRORLEVEL%
