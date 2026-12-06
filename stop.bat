@echo off
title Abroadigo - stop local website
rem Stops the local web server and database started by start.bat.
set "SYS=%SystemRoot%\System32"
echo Stopping the web server...
"%SYS%\taskkill.exe" /f /im httpd.exe >nul 2>&1
echo Stopping the database...
"C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqladmin.exe" -uroot --host=127.0.0.1 shutdown >nul 2>&1
if errorlevel 1 "%SYS%\taskkill.exe" /f /im mysqld.exe >nul 2>&1
echo Done. Run start.bat to open the website again.
"%SYS%\timeout.exe" /t 3 >nul
