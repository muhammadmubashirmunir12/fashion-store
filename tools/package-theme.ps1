# Build a WordPress-uploadable zip of the child theme.
$ErrorActionPreference = 'Stop'

$root  = Split-Path -Parent $PSScriptRoot
$theme = Join-Path $root 'wp-content\themes\astra-child'
$dist  = Join-Path $root 'dist'
$zip   = Join-Path $dist 'astra-child.zip'

if ( -not (Test-Path (Join-Path $theme 'style.css')) ) {
    throw "Child theme style.css was not found."
}

New-Item -ItemType Directory -Force -Path $dist | Out-Null
if ( Test-Path $zip ) {
    Remove-Item $zip
}

Compress-Archive -Path $theme -DestinationPath $zip
Write-Output "Created $zip"
