@echo off
title Abroadigo - set admin password
rem Sets a new password for an admin account (the database must be running: start.bat).
setlocal
set "PHP=C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe"
set "EMAIL=admin@abroadigo.test"
set /p "EMAIL=Admin email [admin@abroadigo.test]: "
set /p "PASS=New password (at least 10 characters): "
"%PHP%" "%~dp0scripts\set_admin_password.php" "%EMAIL%" "%PASS%"
echo.
pause
