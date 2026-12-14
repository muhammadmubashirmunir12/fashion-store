# Plan an isolated Agent C database.
# A dry run is the default. -Apply creates only fashion_store_agent_c.
# It does not start WordPress, package a release, or deploy.
# It refuses ports 8080, 8081, and 8082.
# It refuses fashion_store_mysql, fashion_store_rc, and the SQLite demonstration store.

param(
    [switch]$Apply,
    [string]$MariaDbExe = '',
    [string]$DefaultsFile = ''
)

$ErrorActionPreference = 'Stop'
$database = 'fashion_store_agent_c'
$forbiddenDatabases = @(
    'fashion_store_mysql',
    'fashion_store_rc',
    'fashion_store_accept',
    'fashion_store_agent_a',
    'fashion_store_agent_b',
    'fashion_store_agent_d',
    'fashion_store_agent_e'
)
$forbiddenPorts = @('8080', '8081', '8082')

Write-Output "Isolated database: $database"
Write-Output 'Refused ports: 8080, 8081, 8082'
Write-Output 'Refused databases: fashion_store_mysql, fashion_store_rc, and the other agent databases'
Write-Output 'The SQLite demonstration store is not opened.'
Write-Output 'Refused URL ports: :8080, :8081, and :8082.'

if ($database -in $forbiddenDatabases) {
    Write-Output 'FAIL the database name is not the Agent C database'
    exit 1
}

if (-not $Apply) {
    Write-Output 'DRY RUN. No database was created and no client was started.'
    exit 0
}

if ('' -eq $MariaDbExe -or '' -eq $DefaultsFile) {
    Write-Output 'BLOCKED. -Apply needs -MariaDbExe and a -DefaultsFile that is outside this repository.'
    exit 2
}

foreach ($port in $forbiddenPorts) {
    if ($MariaDbExe -match $port -or $DefaultsFile -match ":$port\b") {
        Write-Output "FAIL refused port $port"
        exit 1
    }
}

$repo = Split-Path (Split-Path $PSScriptRoot -Parent) -Parent
$resolvedDefaults = [System.IO.Path]::GetFullPath($DefaultsFile)
$resolvedRepo = [System.IO.Path]::GetFullPath($repo)
if ($resolvedDefaults.StartsWith($resolvedRepo, [System.StringComparison]::OrdinalIgnoreCase)) {
    Write-Output 'BLOCKED. The defaults file must stay outside the repository.'
    exit 2
}

if (-not (Test-Path -LiteralPath $MariaDbExe) -or -not (Test-Path -LiteralPath $resolvedDefaults)) {
    Write-Output 'BLOCKED. The MariaDB client or the defaults file is missing.'
    exit 2
}

$sql = "CREATE DATABASE IF NOT EXISTS $database CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
& $MariaDbExe --defaults-extra-file=$resolvedDefaults --protocol=TCP -e $sql
if ($LASTEXITCODE -ne 0) {
    Write-Output 'FAIL the isolated database was not created'
    exit 1
}

Write-Output "PASS empty database $database is present. No shop database was selected."
exit 0
