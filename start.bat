@echo off
title Abroadigo - local website
rem Starts the local database + web server and opens the site. Double-click to run.
setlocal
set "MYSQL=C:\laragon\bin\mysql\mysql-8.4.3-winx64"
set "HTTPD=C:\laragon\bin\apache\httpd-2.4.71-261112-Win64-VS18\bin\httpd.exe"
set "SYS=%SystemRoot%\System32"
set "SITE=%~dp0"

if not exist "%MYSQL%\bin\mysqld.exe" (
  echo Laragon was not found in C:\laragon.
  pause
  exit /b 1
)

echo.
echo  Abroadigo Education - starting the local website...
echo.

rem 1. Database (MySQL) - skip if it already answers
"%MYSQL%\bin\mysqladmin.exe" -uroot --host=127.0.0.1 ping >nul 2>&1
if not errorlevel 1 (
  echo  [1/2] Database is already running.
  goto dbok
)
echo  [1/2] Starting the database...
start "Abroadigo MySQL" /min "%MYSQL%\bin\mysqld.exe" --basedir="C:/laragon/bin/mysql/mysql-8.4.3-winx64" --datadir="C:/laragon/data/mysql-8.4" --port=3306 --bind-address=127.0.0.1 --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci
set /a tries=0
:waitdb
"%SYS%\timeout.exe" /t 1 /nobreak >nul
"%MYSQL%\bin\mysqladmin.exe" -uroot --host=127.0.0.1 ping >nul 2>&1
if not errorlevel 1 goto dbok
set /a tries+=1
if %tries% geq 30 (
  echo  The database did not start. Close this window and try again.
  pause
  exit /b 1
)
goto waitdb
:dbok

rem 2. Web server (Apache on port 8080) - skip if it already runs
"%SYS%\tasklist.exe" /fi "imagename eq httpd.exe" | "%SYS%\find.exe" /i "httpd.exe" >nul
if not errorlevel 1 (
  echo  [2/2] Web server is already running.
  goto webok
)
echo  [2/2] Starting the web server...
start "Abroadigo Apache" /min "%HTTPD%" -f "%SITE%scripts\dev\httpd.conf"
"%SYS%\timeout.exe" /t 2 /nobreak >nul
:webok

start "" "http://localhost:8080/"
start "" "http://localhost:8080/admin"

echo.
echo  ------------------------------------------------------------
echo   Website : http://localhost:8080
echo   Admin   : http://localhost:8080/admin   (admin@abroadigo.test)
echo   Forgot the admin password?  Run set-admin-password.bat
echo   When you are done, run stop.bat
echo  ------------------------------------------------------------
echo.
pause
