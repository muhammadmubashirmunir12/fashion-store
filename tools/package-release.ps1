# Single packaging process for the child theme and the two project plugins.
# Holds an exclusive lock so two agents cannot write dist at the same time.
# Zip entry names use forward slashes. Files are written to a partial name
# and renamed only after the archive is closed.
$ErrorActionPreference = 'Stop'

Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$root = Split-Path -Parent $PSScriptRoot
$dist = Join-Path $root 'dist'
New-Item -ItemType Directory -Force -Path $dist | Out-Null

$lockPath = Join-Path $dist '.pack.lock'
$lock = $null
try {
    $lock = [System.IO.File]::Open(
        $lockPath,
        [System.IO.FileMode]::OpenOrCreate,
        [System.IO.FileAccess]::ReadWrite,
        [System.IO.FileShare]::None
    )
} catch {
    throw "Another packaging process holds $lockPath. Wait for it to finish and run this script again."
}

function Test-DeployTree {
    param([string]$Path)
    $problems = @()
    $oneMb = 1MB
    $tenKb = 10KB
    $tenMb = 10MB
    Get-ChildItem -Path $Path -Recurse -File -Force | ForEach-Object {
        $ext = $_.Extension.ToLowerInvariant()
        if ($ext -in @('.php', '.html', '.htm', '.js')) {
            if ($_.Length -ge $oneMb) {
                $problems += ("OVER_1MB {0} ({1} bytes)" -f $_.FullName, $_.Length)
            }
        } elseif ($_.Name -eq '.htaccess') {
            if ($_.Length -ge $tenKb) {
                $problems += ("OVER_10KB {0} ({1} bytes)" -f $_.FullName, $_.Length)
            }
        } elseif ($_.Length -ge $tenMb) {
            $problems += ("OVER_10MB {0} ({1} bytes)" -f $_.FullName, $_.Length)
        }
    }
    return $problems
}

function Write-ForwardSlashZip {
    param(
        [string]$SourceDir,
        [string]$ZipPath,
        [string]$FolderName
    )
    $partial = "$ZipPath.partial"
    if (Test-Path $partial) {
        Remove-Item $partial -Force
    }
    $archive = [System.IO.Compression.ZipFile]::Open($partial, [System.IO.Compression.ZipArchiveMode]::Create)
    try {
        Get-ChildItem -Path $SourceDir -Recurse -File -Force | ForEach-Object {
            $relative = $_.FullName.Substring($SourceDir.Length).TrimStart('\', '/')
            $entry = ($FolderName + '/' + ($relative -replace '\\', '/'))
            [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, $_.FullName, $entry) | Out-Null
        }
    } finally {
        $archive.Dispose()
    }
    if (Test-Path $ZipPath) {
        Remove-Item $ZipPath -Force
    }
    Move-Item -Path $partial -Destination $ZipPath -Force
}

$packages = @(
    @{ Name = 'astra-child'; Path = Join-Path $root 'wp-content\themes\astra-child' },
    @{ Name = 'fs-checkout'; Path = Join-Path $root 'wp-content\plugins\fs-checkout' },
    @{ Name = 'fashion-store-catalogue'; Path = Join-Path $root 'wp-content\plugins\fashion-store-catalogue' },
    @{ Name = 'fs-operations'; Path = Join-Path $root 'wp-content\plugins\fs-operations' }
)

$failed = $false
$written = @()

try {
    Get-ChildItem -Path $dist -Filter '*.partial' -File -ErrorAction SilentlyContinue | Remove-Item -Force

    foreach ($package in $packages) {
        if (-not (Test-Path $package.Path)) {
            Write-Output ("MISSING {0}" -f $package.Path)
            $failed = $true
            continue
        }
        $problems = Test-DeployTree -Path $package.Path
        if ($problems.Count -gt 0) {
            $failed = $true
            Write-Output ("REJECT {0}" -f $package.Name)
            $problems | ForEach-Object { Write-Output $_ }
            continue
        }
        $zip = Join-Path $dist ($package.Name + '.zip')
        Write-ForwardSlashZip -SourceDir $package.Path -ZipPath $zip -FolderName $package.Name
        $item = Get-Item $zip
        if ($item.Length -eq 0 -or $item.Length -ge 10MB) {
            $failed = $true
            Write-Output ("REJECT_ZIP {0} is {1} bytes" -f $item.Name, $item.Length)
            Remove-Item $zip -Force
            continue
        }
        $written += $item.FullName
        Write-Output ("ZIP {0} {1} bytes" -f $item.FullName, $item.Length)
    }

    $sums = Join-Path $dist 'SHA256SUMS.txt'
    $lines = @()
    foreach ($file in ($written | Sort-Object)) {
        $hash = Get-FileHash -Path $file -Algorithm SHA256
        $lines += ("{0}  {1}" -f $hash.Hash.ToLowerInvariant(), (Split-Path $file -Leaf))
    }
    if ($lines.Count -gt 0) {
        Set-Content -Path $sums -Value ($lines -join "`n") -Encoding ascii
        Write-Output ("SUMS {0}" -f $sums)
    }
} finally {
    if ($null -ne $lock) {
        $lock.Dispose()
    }
    if (Test-Path $lockPath) {
        Remove-Item $lockPath -Force -ErrorAction SilentlyContinue
    }
}

if ($failed) {
    exit 1
}
exit 0
