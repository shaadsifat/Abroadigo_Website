# Starts MySQL (Laragon) and Apache with the dev config → http://localhost:8080
$mysql = 'C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqld.exe'
$httpd = 'C:\laragon\bin\apache\httpd-2.4.71-261112-Win64-VS18\bin\httpd.exe'
$conf  = Join-Path $PSScriptRoot 'httpd.conf'
if (-not (Get-Process mysqld -ErrorAction SilentlyContinue)) {
  Start-Process $mysql -ArgumentList '--basedir=C:/laragon/bin/mysql/mysql-8.4.3-winx64','--datadir=C:/laragon/data/mysql-8.4','--port=3306','--bind-address=127.0.0.1' -WindowStyle Hidden
}
Start-Process $httpd -ArgumentList '-f', $conf -WindowStyle Hidden
Write-Host 'Site: http://localhost:8080   Admin: http://localhost:8080/admin'
