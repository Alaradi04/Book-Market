@echo off
setlocal
cd /d "%~dp0.."
if not defined COMPOSE_ENV_FILES set "COMPOSE_ENV_FILES=%USERPROFILE%\bookloop.env"
set "target=bookloop"
if "%~2"=="test" (
    set "target=bookloop_test"
) else if not "%~2"=="" goto usage

set "sqlfile="
if "%~1"=="migrate" set "sqlfile=database\migrations\001_marketplace.sql"
if "%~1"=="seed" set "sqlfile=database\seeders\001_categories.sql"
if "%~1"=="check" if "%target%"=="bookloop_test" set "sqlfile=database\checks.sql"
if not defined sqlfile goto usage

if "%target%"=="bookloop_test" if "%~1"=="migrate" (
    docker compose exec -T db sh -c "MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot -e 'CREATE DATABASE IF NOT EXISTS bookloop_test CHARACTER SET utf8mb4'"
    if errorlevel 1 exit /b 1
)
docker compose exec -T db sh -c "MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot --default-character-set=utf8mb4 %target%" < "%sqlfile%"
if errorlevel 1 exit /b 1
if "%~1"=="migrate" (
    docker compose exec -T db sh -c "MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot --default-character-set=utf8mb4 %target%" < "database\migrations\002_whatsapp.sql"
    if errorlevel 1 exit /b 1
    docker compose exec -T db sh -c "MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot --default-character-set=utf8mb4 %target%" < "database\migrations\003_email_verifications.sql"
    if errorlevel 1 exit /b 1
    docker compose exec -T db sh -c "MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot --default-character-set=utf8mb4 %target%" < "database\migrations\004_registration_verification.sql"
    if errorlevel 1 exit /b 1
)
echo %target% %~1 succeeded
exit /b 0

:usage
echo Usage: database\run.cmd migrate^|seed [test] or database\run.cmd check test
exit /b 1
