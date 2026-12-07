# Builds the files a live server needs that are NOT in git:
#   storage/deploy/abroadigo-db-YYYY-MM-DD.sql   database (content, settings, media records; local logs left empty)
#   storage/deploy/abroadigo-media-YYYY-MM-DD.zip public/media (served images) + storage/originals (for re-cropping)
# Usage (Windows, Laragon):  powershell -File scripts\dev\deploy-bundle.ps1
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent (Split-Path -Parent $PSScriptRoot)
$dump = 'C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqldump.exe'
$db = 'abroadigo'
$day = Get-Date -Format 'yyyy-MM-dd'
$out = Join-Path $root 'storage\deploy'
New-Item -ItemType Directory -Force $out | Out-Null
$sql = Join-Path $out "abroadigo-db-$day.sql"
# Tables whose rows are local-only (logs, sessions, test traffic): structure only.
$logTables = 'activity_log', 'login_attempts', 'rate_limits', 'not_found_log', 'admin_remember_tokens', 'password_resets', 'leads', 'lead_notes'
$ignore = $logTables | ForEach-Object { "--ignore-table=$db.$_" }
# mysqldump writes the files itself (exact UTF-8 bytes, no re-encoding by PowerShell).
$tmp = Join-Path $out 'structure-only.sql'
& $dump --default-character-set=utf8mb4 -uroot --single-transaction --routines --skip-comments $ignore "--result-file=$sql" $db
& $dump --default-character-set=utf8mb4 -uroot --no-data --skip-comments "--result-file=$tmp" $db $logTables
[IO.File]::AppendAllText($sql, [IO.File]::ReadAllText($tmp, [Text.UTF8Encoding]::new($false)), [Text.UTF8Encoding]::new($false))
Remove-Item $tmp -Confirm:$false
$zip = Join-Path $out "abroadigo-media-$day.zip"
if (Test-Path $zip) { Remove-Item $zip -Confirm:$false }
Compress-Archive -Path (Join-Path $root 'public\media'), (Join-Path $root 'storage\originals') -DestinationPath $zip
"Database: $sql ($([math]::Round((Get-Item $sql).Length / 1MB, 1)) MB)"
"Media:    $zip ($([math]::Round((Get-Item $zip).Length / 1MB, 1)) MB)"
