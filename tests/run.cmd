@echo off
setlocal
cd /d "%~dp0.." || exit /b 1
set "BOOKLOOP_TEST_PASSWORD="
for /f %%i in ('powershell.exe -NoProfile -Command "[guid]::NewGuid().ToString('N')"') do set "BOOKLOOP_TEST_PASSWORD=%%i"
if not defined BOOKLOOP_TEST_PASSWORD exit /b 1
set "project=bookloop-tests-%RANDOM%-%RANDOM%"
docker compose -p %project% -f tests/compose.yaml up --build --abort-on-container-exit --exit-code-from tests --attach tests
set "result=%errorlevel%"
docker compose -p %project% -f tests/compose.yaml down
if errorlevel 1 exit /b 1
exit /b %result%
