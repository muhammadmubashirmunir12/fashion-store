# Child-theme packaging goes through the single locked release script.
# That script also builds the plugin archives and refuses a second writer.
& (Join-Path $PSScriptRoot 'package-release.ps1')
exit $LASTEXITCODE
