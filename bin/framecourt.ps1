$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
& php "$scriptDir\framecourt.php" @args
exit $LASTEXITCODE
