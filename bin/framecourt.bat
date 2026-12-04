@echo off
setlocal EnableDelayedExpansion

where php >nul 2>&1
if %ERRORLEVEL% NEQ 0 (
    if exist "C:\xampp\php\php.exe" (
        set "PATH=%PATH%;C:\xampp\php"
    )
)

where php >nul 2>&1
if %ERRORLEVEL% NEQ 0 (
    echo [ATTENTION] PHP est introuvable dans votre PATH Windows.
    set /p INSTALL_PHP="Voulez-vous installer PHP 8.3 automatiquement via winget ? [O/n] : "
    if /I "!INSTALL_PHP!"=="" set INSTALL_PHP=O
    if /I "!INSTALL_PHP!"=="O" (
        net session >nul 2>&1
        if !ERRORLEVEL! NEQ 0 (
            set /p ELEVATE_PHP="Des privileges Administrateur peuvent etre requis pour winget. Elever les privileges ? [O/n] : "
            if /I "!ELEVATE_PHP!"=="" set ELEVATE_PHP=O
            if /I "!ELEVATE_PHP!"=="O" (
                powershell -NoProfile -Command "Start-Process -FilePath 'winget' -ArgumentList 'install -e --id PHP.PHP.8.3 --accept-package-agreements --accept-source-agreements' -Verb RunAs -Wait"
            ) else (
                winget install -e --id PHP.PHP.8.3 --accept-package-agreements --accept-source-agreements
            )
        ) else (
            winget install -e --id PHP.PHP.8.3 --accept-package-agreements --accept-source-agreements
        )
        for /f "usebackq tokens=*" %%P in (`powershell -NoProfile -Command "[Environment]::GetEnvironmentVariable('Path','Machine') + ';' + [Environment]::GetEnvironmentVariable('Path','User')"`) do set "PATH=%%P"
    ) else (
        echo [ERREUR] Installez PHP ^(^>= 8.1^) ou ajoutez C:\xampp\php au PATH systeme.
        exit /b 1
    )
)

php "%~dp0framecourt.php" %*
set EXIT_CODE=%ERRORLEVEL%

endlocal & (
    if %EXIT_CODE% EQU 0 (
        if /I "%~1"=="init" set "PATH=%PATH%;%~dp0"
        if /I "%~1"=="path" set "PATH=%PATH%;%~dp0"
    )
    exit /b %EXIT_CODE%
)