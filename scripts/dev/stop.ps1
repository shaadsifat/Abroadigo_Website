Get-Process httpd -ErrorAction SilentlyContinue | Stop-Process -Force
Write-Host 'Apache stopped (MySQL keeps running; stop it from Laragon or Task Manager).'
