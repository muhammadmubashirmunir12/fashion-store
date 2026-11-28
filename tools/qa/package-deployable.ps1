# Owner: Agent E.
# Packaging writes go through tools/package-release.ps1 so this script
# cannot create a second zip at the same time.
& (Join-Path (Split-Path -Parent $PSScriptRoot) 'package-release.ps1')
exit $LASTEXITCODE
