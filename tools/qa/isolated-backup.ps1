# Throwaway MariaDB backup and restore.
# Creates a new container named fs-qa-mariadb-isolated. It does not attach
# to an existing database, publish a port, or keep the volume afterwards.
# Exit 2 when Docker is not running. Exit 1 when the restore check fails.

$ErrorActionPreference = 'Continue'
$name = 'fs-qa-mariadb-isolated'
$dump = Join-Path $env:TEMP 'fs-qa-mariadb-isolated.sql'
$password = -join ((48..57 + 65..90 + 97..122) | Get-Random -Count 24 | ForEach-Object { [char]$_ })

function Remove-Lab {
    param([string]$Container, [string]$DumpPath)
    docker rm -f $Container 2>$null | Out-Null
    if (Test-Path $DumpPath) {
        Remove-Item $DumpPath -Force
    }
}

docker version --format '{{.Server.Version}}' | Out-Null
if ($LASTEXITCODE -ne 0) {
    Write-Output 'BLOCKED docker engine is not running'
    exit 2
}

Remove-Lab -Container $name -DumpPath $dump

docker run -d --name $name `
    -e MARIADB_ROOT_PASSWORD=$password `
    -e MARIADB_DATABASE=qa_gate `
    -e MARIADB_USER=qa_gate `
    -e MARIADB_PASSWORD=$password `
    mariadb:11 | Out-Null
if ($LASTEXITCODE -ne 0) {
    Remove-Lab -Container $name -DumpPath $dump
    Write-Output 'FAIL could not start the isolated MariaDB container'
    exit 1
}

$ready = $false
for ($i = 0; $i -lt 40; $i++) {
    docker exec $name mariadb -uroot "-p$password" -e "SELECT 1" 2>$null | Out-Null
    if ($LASTEXITCODE -eq 0) {
        $ready = $true
        break
    }
    Start-Sleep -Seconds 3
}
if (-not $ready) {
    Remove-Lab -Container $name -DumpPath $dump
    Write-Output 'FAIL isolated MariaDB did not become ready'
    exit 1
}

$sql = @"
CREATE TABLE qa_gate.orders_lab (id INT PRIMARY KEY, label VARCHAR(40));
INSERT INTO qa_gate.orders_lab (id, label) VALUES (1, 'isolated-row');
"@
$sql | docker exec -i $name mariadb -uroot "-p$password"
if ($LASTEXITCODE -ne 0) {
    Remove-Lab -Container $name -DumpPath $dump
    Write-Output 'FAIL could not seed the isolated database'
    exit 1
}

docker exec $name mariadb-dump -uroot "-p$password" --databases qa_gate | Set-Content -Path $dump -Encoding ascii
if ($LASTEXITCODE -ne 0 -or -not (Test-Path $dump)) {
    Remove-Lab -Container $name -DumpPath $dump
    Write-Output 'FAIL dump was not written'
    exit 1
}

'DROP TABLE qa_gate.orders_lab;' | docker exec -i $name mariadb -uroot "-p$password"
Get-Content $dump -Raw | docker exec -i $name mariadb -uroot "-p$password"
$count = docker exec $name mariadb -N -uroot "-p$password" -e "SELECT label FROM qa_gate.orders_lab WHERE id=1;"
Remove-Lab -Container $name -DumpPath $dump

if ($count -ne 'isolated-row') {
    Write-Output "FAIL restore returned [$count]"
    exit 1
}

Write-Output 'PASS isolated MariaDB 11 backup and restore returned the seeded row. The container and dump were removed. No repository database was used.'
exit 0
