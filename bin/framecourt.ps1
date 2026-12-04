$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    if (Test-Path "C:\xampp\php\php.exe") {
        $env:Path += ";C:\xampp\php"
    }
}

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    Write-Host "[ATTENTION] PHP est introuvable dans votre PATH Windows." -ForegroundColor Yellow
    $rep = Read-Host "Voulez-vous installer PHP 8.3 automatiquement via winget ? [O/n]"
    if ([string]::IsNullOrWhiteSpace($rep) -or $rep -match '^[OoYy]$') {
        if (Get-Command winget -ErrorAction SilentlyContinue) {
            $isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
            if (-not $isAdmin) {
                $elevate = Read-Host "Des privileges Administrateur peuvent etre requis pour installer PHP. Elever les privileges ? [O/n]"
                if ([string]::IsNullOrWhiteSpace($elevate) -or $elevate -match '^[OoYy]$') {
                    Start-Process -FilePath "winget" -ArgumentList "install -e --id PHP.PHP.8.3 --accept-package-agreements --accept-source-agreements" -Verb RunAs -Wait
                } else {
                    winget install -e --id PHP.PHP.8.3 --accept-package-agreements --accept-source-agreements
                }
            } else {
                winget install -e --id PHP.PHP.8.3 --accept-package-agreements --accept-source-agreements
            }
            $env:Path = [System.Environment]::GetEnvironmentVariable("Path", "Machine") + ";" + [System.Environment]::GetEnvironmentVariable("Path", "User")
        } else {
            Write-Host "[ERREUR] winget est introuvable. Installez PHP (>= 8.1) ou ajoutez C:\xampp\php au PATH." -ForegroundColor Red
            exit 1
        }
    } else {
        Write-Host "[ERREUR] PHP (>= 8.1) est requis." -ForegroundColor Red
        exit 1
    }
}

& php "$scriptDir\framecourt.php" @args
$code = $LASTEXITCODE

if ($args.Count -gt 0 -and ($args[0] -eq "init" -or $args[0] -eq "path") -and $code -eq 0) {
    $env:Path = [System.Environment]::GetEnvironmentVariable("Path", "Machine") + ";" + [System.Environment]::GetEnvironmentVariable("Path", "User")
    Write-Host "[OK] PATH de la session PowerShell recharge : la commande 'framecourt' est prete." -ForegroundColor Green
}

exit $code