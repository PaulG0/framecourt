<?php
/**
 * FrameCourt CLI - Gestionnaire Docker, Environnement (Dev/Prod), Live-Reload, BDD, Tests & Mail
 */

$rootDir = dirname(__DIR__);
$cliDir = __DIR__;
chdir($rootDir);

$args = array_slice($argv, 1);
$command = $args[0] ?? 'help';
$subArgs = array_slice($args, 1);

function getEnvValue(string $rootDir, string $key, string $default = ''): string
{
    $envFile = $rootDir . DIRECTORY_SEPARATOR . '.env';
    if (!file_exists($envFile)) {
        return $default;
    }
    $content = file_get_contents($envFile);
    if (preg_match('/^' . preg_quote($key, '/') . '=(.*)$/m', $content, $matches)) {
        return trim($matches[1], " \t\n\r\0\x0B\"'");
    }
    return $default;
}

function openUrlInBrowser(string $url): void
{
    if ($url === '') {
        return;
    }
    info("Ouverture de $url dans le navigateur...");
    if (isWindows()) {
        pclose(popen('start "" "' . $url . '"', 'r'));
    } elseif (isMac()) {
        exec('open ' . escapeshellarg($url) . ' >/dev/null 2>&1 &');
    } else {
        exec('xdg-open ' . escapeshellarg($url) . ' >/dev/null 2>&1 &');
    }
}

function color(string $text, string $code): string
{
    return "\033[{$code}m{$text}\033[0m";
}

function info(string $msg): void
{
    echo color("ℹ ", "36") . $msg . PHP_EOL;
}

function success(string $msg): void
{
    echo color("✔ ", "32") . $msg . PHP_EOL;
}

function warn(string $msg): void
{
    echo color("⚠ ", "33") . $msg . PHP_EOL;
}

function errorMsg(string $msg): void
{
    fwrite(STDERR, color("✖ ", "31") . $msg . PHP_EOL);
}

function runCmd(string $cmd, bool $interactive = false): int
{
    passthru($cmd, $exitCode);
    return (int) $exitCode;
}

function isWindows(): bool
{
    return PHP_OS_FAMILY === 'Windows';
}

function isMac(): bool
{
    return PHP_OS_FAMILY === 'Darwin';
}

function hasFlag(array $args, array $flags): bool
{
    foreach ($args as $arg) {
        if (in_array(strtolower($arg), $flags, true)) {
            return true;
        }
    }
    return false;
}

function askYesNo(string $question, bool $defaultYes = true, bool $autoYes = false): bool
{
    if ($autoYes) {
        info("$question -> Oui (automatique)");
        return true;
    }

    $hint = $defaultYes ? "[O/n]" : "[o/N]";
    echo color("? ", "33") . "$question $hint : ";
    $line = fgets(STDIN);
    if ($line === false) {
        return $defaultYes;
    }
    $answer = trim($line);
    if ($answer === '') {
        return $defaultYes;
    }
    return in_array(strtolower($answer), ['o', 'oui', 'y', 'yes'], true);
}

function commandExists(string $bin): bool
{
    $checkCmd = isWindows() ? "where " . escapeshellarg($bin) . " 2>nul" : "command -v " . escapeshellarg($bin) . " 2>/dev/null";
    $out = [];
    $code = 0;
    exec($checkCmd, $out, $code);
    return $code === 0 && !empty($out);
}

function getCmdVersion(string $cmd): ?string
{
    $out = [];
    $code = 0;
    exec($cmd . " 2>&1", $out, $code);
    if ($code !== 0 || empty($out)) {
        return null;
    }
    return trim($out[0]);
}

function isElevated(): bool
{
    if (isWindows()) {
        $out = [];
        $code = 0;
        exec("net session >nul 2>&1", $out, $code);
        return $code === 0;
    }
    return function_exists('posix_geteuid') && posix_geteuid() === 0;
}

/**
 * Exécute une commande avec élévation des privilèges (UAC sous Windows / sudo sous Unix) après confirmation.
 */
function runElevatedCmd(string $cmd, string $reason, bool $autoYes = false): int
{
    if (isElevated()) {
        return runCmd($cmd);
    }

    warn("Privilèges administrateur requis pour : $reason");
    if (!askYesNo("Autoriser l'élévation des privilèges pour cette action ?", true, $autoYes)) {
        errorMsg("Élévation de privilèges refusée.");
        return 1;
    }

    if (isWindows()) {
        $psCommand = sprintf(
            'powershell -NoProfile -Command "$p = Start-Process -FilePath \'cmd.exe\' -ArgumentList \'/c %s\' -Verb RunAs -Wait -PassThru; exit $p.ExitCode"',
            str_replace("'", "''", $cmd)
        );
        return runCmd($psCommand);
    }

    if (commandExists('sudo')) {
        return runCmd("sudo " . $cmd);
    }

    errorMsg("Impossible d'élever les privilèges ('sudo' introuvable). Relancez en root.");
    return 1;
}

function refreshProcessPathWindows(): void
{
    if (!isWindows()) {
        return;
    }
    $out = [];
    $code = 0;
    exec('powershell -NoProfile -Command "[Environment]::GetEnvironmentVariable(\'Path\',\'Machine\') + \';\' + [Environment]::GetEnvironmentVariable(\'Path\',\'User\')" 2>nul', $out, $code);
    if ($code === 0 && !empty($out[0])) {
        putenv('PATH=' . trim($out[0]));
    }
}

function isDockerDaemonRunning(): bool
{
    $infoOut = [];
    $infoCode = 0;
    exec("docker info >" . (isWindows() ? "nul" : "/dev/null") . " 2>&1", $infoOut, $infoCode);
    return $infoCode === 0;
}

/**
 * Vérifie si les extensions PHP requises sont bien implémentées dans le conteneur framecourt-web.
 */
function checkDockerPhpExtensions(array $requiredContainerExts): array
{
    if (!isContainerRunning('framecourt-web')) {
        return [];
    }

    $out = [];
    $code = 0;
    exec("docker exec framecourt-web php -m 2>&1", $out, $code);
    if ($code !== 0 || empty($out)) {
        return [];
    }

    $loaded = array_map(fn($line) => strtolower(trim($line)), $out);
    $missing = [];
    foreach ($requiredContainerExts as $ext) {
        if (!in_array(strtolower($ext), $loaded, true)) {
            $missing[] = $ext;
        }
    }
    return $missing;
}

/**
 * Vérifie si docker/Dockerfile contient bien la compilation des extensions demandées (ex: pdo_pgsql, pgsql).
 */
function checkDockerfileExtensions(string $rootDir, array $requiredExts): array
{
    $dockerfile = $rootDir . DIRECTORY_SEPARATOR . 'docker' . DIRECTORY_SEPARATOR . 'Dockerfile';
    if (!file_exists($dockerfile)) {
        return [];
    }

    $content = file_get_contents($dockerfile);
    $missingInFile = [];
    foreach ($requiredExts as $ext) {
        if (!preg_match('/\b' . preg_quote($ext, '/') . '\b/i', $content)) {
            $missingInFile[] = $ext;
        }
    }
    return $missingInFile;
}

/**
 * Ajoute les extensions manquantes (ex: pdo_pgsql, pgsql + libpq-dev) dans docker/Dockerfile et reconstruit web.
 */
function patchDockerfileAndRebuildWeb(string $rootDir, array $missingExts): bool
{
    $dockerfile = $rootDir . DIRECTORY_SEPARATOR . 'docker' . DIRECTORY_SEPARATOR . 'Dockerfile';
    if (!file_exists($dockerfile)) {
        errorMsg("Fichier introuvable : $dockerfile");
        return false;
    }

    $content = file_get_contents($dockerfile);
    $needsPq = in_array('pdo_pgsql', $missingExts, true) || in_array('pgsql', $missingExts, true);
    $extList = implode(' ', array_unique($missingExts));

    $snippet = PHP_EOL . "# Extensions PHP ajoutées par FrameCourt CLI" . PHP_EOL;
    if ($needsPq && stripos($content, 'libpq-dev') === false) {
        $snippet .= "RUN apt-get update && apt-get install -y libpq-dev \\\n    && docker-php-ext-install {$extList} \\\n    && rm -rf /var/lib/apt/lists/*" . PHP_EOL;
    } else {
        $snippet .= "RUN docker-php-ext-install {$extList}" . PHP_EOL;
    }

    if (file_put_contents($dockerfile, rtrim($content) . PHP_EOL . $snippet) === false) {
        errorMsg("Impossible d'écrire dans $dockerfile");
        return false;
    }

    success("Extensions ($extList) ajoutées à docker/Dockerfile.");
    info("Reconstruction du conteneur framecourt-web...");
    return runCmd("docker compose up -d --build web") === 0;
}

/**
 * Active ou installe les extensions PHP manquantes en local (ex: zip, curl, mbstring, pdo_mysql, pdo_pgsql).
 */
function enableMissingPhpExtensions(array $missingExts, bool $autoYes = false): bool
{
    if (!isWindows() && !isMac()) {
        if (commandExists('apt-get')) {
            $pkgs = array_map(fn($e) => 'php-' . escapeshellarg(str_replace('pdo_', '', $e)), $missingExts);
            return runElevatedCmd(
                    "apt-get update && apt-get install -y " . implode(' ', array_unique($pkgs)),
                    "Installation des paquets PHP (" . implode(', ', $missingExts) . ")",
                    $autoYes
                ) === 0;
        }
        if (commandExists('dnf')) {
            $pkgs = array_map(fn($e) => 'php-' . escapeshellarg(str_replace('pdo_', '', $e)), $missingExts);
            return runElevatedCmd(
                    "dnf install -y " . implode(' ', array_unique($pkgs)),
                    "Installation des paquets PHP (" . implode(', ', $missingExts) . ")",
                    $autoYes
                ) === 0;
        }
    }

    $iniPath = php_ini_loaded_file();
    if (!$iniPath || !file_exists($iniPath)) {
        warn("Impossible de localiser php.ini automatiquement.");
        return false;
    }

    $content = file_get_contents($iniPath);
    $modified = false;

    foreach ($missingExts as $ext) {
        $pattern = '/^;\s*(extension\s*=\s*(?:php_)?' . preg_quote($ext, '/') . '(?:\.dll|\.so)?)\s*$/mi';
        if (preg_match($pattern, $content)) {
            $content = preg_replace($pattern, '$1', $content, 1);
            $modified = true;
            success("Extension '$ext' décommentée dans $iniPath");
        } elseif (!preg_match('/^\s*extension\s*=\s*(?:php_)?' . preg_quote($ext, '/') . '(?:\.dll|\.so)?\s*$/mi', $content)) {
            $content .= PHP_EOL . "extension={$ext}" . PHP_EOL;
            $modified = true;
            success("Ligne 'extension={$ext}' ajoutée dans $iniPath");
        }
    }

    if (!$modified) {
        return true;
    }

    if (is_writable($iniPath)) {
        file_put_contents($iniPath, $content);
        return true;
    }

    $tmpIni = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'framecourt_php_' . uniqid() . '.ini';
    file_put_contents($tmpIni, $content);

    $copyCmd = isWindows()
        ? 'copy /Y ' . escapeshellarg($tmpIni) . ' ' . escapeshellarg($iniPath)
        : 'cp ' . escapeshellarg($tmpIni) . ' ' . escapeshellarg($iniPath);

    $res = runElevatedCmd($copyCmd, "Modification de $iniPath pour activer " . implode(', ', $missingExts), $autoYes);
    @unlink($tmpIni);

    return $res === 0;
}

/**
 * Démarre Docker Desktop (Windows/macOS) ou le service systemd docker (Linux) et attend qu'il soit prêt.
 */
function startDockerDaemon(bool $autoYes = false): bool
{
    info("Démarrage du moteur Docker en cours...");

    if (isWindows()) {
        $candidates = [
            getenv('ProgramFiles') . '\\Docker\\Docker\\Docker Desktop.exe',
            getenv('LOCALAPPDATA') . '\\Programs\\Docker\\Docker\\Docker Desktop.exe',
        ];
        $started = false;
        foreach ($candidates as $exe) {
            if ($exe && file_exists($exe)) {
                pclose(popen('start "" "' . $exe . '"', 'r'));
                $started = true;
                break;
            }
        }
        if (!$started) {
            runElevatedCmd('sc start com.docker.service', "Démarrage du service Windows Docker", $autoYes);
        }
    } elseif (isMac()) {
        exec('open -a Docker 2>/dev/null');
    } else {
        runElevatedCmd('systemctl start docker', "Démarrage du service systemd Docker", $autoYes);
    }

    info("Attente de l'initialisation du démon Docker (jusqu'à 60s)...");
    for ($i = 0; $i < 30; $i++) {
        if (isDockerDaemonRunning()) {
            echo PHP_EOL;
            success("Moteur Docker démarré et prêt !");
            return true;
        }
        echo ".";
        sleep(2);
    }
    echo PHP_EOL;
    errorMsg("Le moteur Docker n'a pas répondu dans le délai imparti.");
    return false;
}

/**
 * Installe un outil système manquant (docker ou node) selon l'OS avec demande d'élévation si requis.
 */
function installMissingTool(string $tool, bool $autoYes = false): bool
{
    if (isWindows()) {
        if (!commandExists('winget')) {
            errorMsg("winget est introuvable. Installez $tool manuellement.");
            return false;
        }
        if ($tool === 'docker') {
            info("Installation de Docker Desktop via winget...");
            $code = runElevatedCmd(
                "winget install -e --id Docker.DockerDesktop --accept-package-agreements --accept-source-agreements",
                "Installation de Docker Desktop",
                $autoYes
            );
            if ($code === 0) {
                refreshProcessPathWindows();
                warn("Docker Desktop a été installé. Un redémarrage ou l'ouverture d'un nouveau terminal peut être nécessaire.");
                return true;
            }
            return false;
        }
        if ($tool === 'node') {
            info("Installation de Node.js LTS via winget...");
            $code = runElevatedCmd(
                "winget install -e --id OpenJS.NodeJS.LTS --accept-package-agreements --accept-source-agreements",
                "Installation de Node.js LTS",
                $autoYes
            );
            if ($code === 0) {
                refreshProcessPathWindows();
                warn("Node.js LTS a été installé.");
                return true;
            }
            return false;
        }
    } elseif (isMac()) {
        if (!commandExists('brew')) {
            errorMsg("Homebrew est introuvable. Installez $tool manuellement.");
            return false;
        }
        if ($tool === 'docker') {
            return runCmd("brew install --cask docker") === 0;
        }
        if ($tool === 'node') {
            return runCmd("brew install node") === 0;
        }
    } else {
        if (commandExists('apt-get')) {
            if ($tool === 'docker') {
                $user = escapeshellarg(getenv('USER') ?: 'root');
                return runElevatedCmd(
                        "apt-get update && apt-get install -y docker.io docker-compose-v2 && usermod -aG docker $user",
                        "Installation de Docker Engine & Docker Compose",
                        $autoYes
                    ) === 0;
            }
            if ($tool === 'node') {
                return runElevatedCmd(
                        "apt-get update && apt-get install -y nodejs npm",
                        "Installation de Node.js et npm",
                        $autoYes
                    ) === 0;
            }
        } elseif (commandExists('dnf')) {
            if ($tool === 'docker') {
                return runElevatedCmd(
                        "dnf install -y docker docker-compose-plugin",
                        "Installation de Docker & Docker Compose",
                        $autoYes
                    ) === 0;
            }
            if ($tool === 'node') {
                return runElevatedCmd(
                        "dnf install -y nodejs npm",
                        "Installation de Node.js et npm",
                        $autoYes
                    ) === 0;
            }
        }
    }
    return false;
}

/**
 * Vérifie tous les prérequis (locaux + conteneur Docker) et propose d'installer/implémenter ce qui manque.
 */
function checkPrerequisites(bool $requireDockerRunning = true, bool $requireNode = true, bool $verbose = false, bool $autoYes = false): bool
{
    global $rootDir;

    if ($verbose) {
        echo PHP_EOL;
        info("=== Diagnostic des prérequis FrameCourt ===");
    }

    // 1. Version PHP
    if (version_compare(PHP_VERSION, '8.1.0', '<')) {
        errorMsg("PHP >= 8.1 requis (version détectée : " . PHP_VERSION . ").");
        return false;
    } elseif ($verbose) {
        success("PHP CLI : " . PHP_VERSION);
    }

    // 2. Extensions PHP locales
    $requiredExts = ['json', 'mbstring', 'curl', 'zip'];
    $missingExts = array_values(array_filter($requiredExts, fn($ext) => !extension_loaded($ext)));
    if (empty($missingExts)) {
        if ($verbose) {
            success("Extensions PHP locales (" . implode(', ', $requiredExts) . ") : OK");
        }
    } else {
        warn("Extensions PHP manquantes en local : " . implode(', ', $missingExts));
    }

    // 3. Docker & Docker Compose
    $hasDocker = commandExists('docker');
    $hasCompose = $hasDocker && (getCmdVersion('docker compose version') !== null);
    $dockerRunning = $hasDocker && $hasCompose && (!$requireDockerRunning || isDockerDaemonRunning());

    if ($hasDocker && $verbose) {
        success("Docker : " . (getCmdVersion('docker --version') ?: 'installé'));
    }
    if ($hasCompose && $verbose) {
        success("Docker Compose : " . (getCmdVersion('docker compose version') ?: 'installé'));
    }
    if ($dockerRunning && $requireDockerRunning && $verbose) {
        success("Daemon Docker : actif et prêt");
    }

    // 4. Extensions PHP dans le conteneur framecourt-web & docker/Dockerfile
    $requiredDockerExts = ['pdo_mysql', 'pdo_pgsql', 'pgsql', 'mbstring', 'curl', 'zip'];
    $missingDockerExts = [];
    if ($dockerRunning && isContainerRunning('framecourt-web')) {
        $missingDockerExts = checkDockerPhpExtensions($requiredDockerExts);
        if (empty($missingDockerExts) && $verbose) {
            success("Extensions PHP conteneur web (" . implode(', ', $requiredDockerExts) . ") : OK");
        }
    } else {
        $missingDockerExts = checkDockerfileExtensions($rootDir, ['pdo_mysql', 'pdo_pgsql', 'pgsql']);
        if (empty($missingDockerExts) && $verbose) {
            success("docker/Dockerfile (pilotes MySQL & PostgreSQL) : OK");
        }
    }

    // 5. Node.js & npm
    $hasNode = commandExists('node') && commandExists('npm');
    if ($hasNode && $verbose) {
        $nodeVer = getCmdVersion('node -v') ?: '?';
        $npmVer = getCmdVersion('npm -v') ?: '?';
        success("Node.js : $nodeVer | npm : v$npmVer");
    }

    // Inventaire des éléments manquants ou arrêtés
    $missingItems = [];
    if (!empty($missingExts)) {
        $missingItems['php_exts'] = "Extensions PHP locales manquantes : " . implode(', ', $missingExts);
    }
    if (!$hasDocker || !$hasCompose) {
        $missingItems['docker_install'] = "Docker / Docker Compose v2 non installé";
    } elseif ($requireDockerRunning && !$dockerRunning) {
        $missingItems['docker_start'] = "Moteur Docker (Docker Desktop / service) arrêté";
    }
    if (!empty($missingDockerExts)) {
        $missingItems['docker_php_exts'] = "Extensions PHP non implémentées dans framecourt-web : " . implode(', ', $missingDockerExts);
    }
    if ($requireNode && !$hasNode) {
        $missingItems['node_install'] = "Node.js / npm non installé";
    }

    if (empty($missingItems)) {
        if ($verbose) {
            echo PHP_EOL;
            success("Tous les outils et extensions PHP sont installés et opérationnels !");
        }
        return true;
    }

    echo PHP_EOL;
    warn("Éléments ou extensions manquants détectés :");
    foreach ($missingItems as $desc) {
        echo "  • " . color($desc, "33") . PHP_EOL;
    }
    echo PHP_EOL;

    // Proposition interactive d'installation / démarrage / implémentation automatique
    if (askYesNo("Voulez-vous installer / implémenter automatiquement tous les éléments manquants ?", true, $autoYes)) {
        if (isset($missingItems['php_exts'])) {
            enableMissingPhpExtensions($missingExts, $autoYes);
        }

        if (isset($missingItems['docker_install'])) {
            if (!installMissingTool('docker', $autoYes)) {
                return false;
            }
            $hasDocker = commandExists('docker');
            $hasCompose = $hasDocker && (getCmdVersion('docker compose version') !== null);
            if (!$hasDocker || !$hasCompose) {
                warn("Rouvrez un nouveau terminal puis relancez la commande.");
                return false;
            }
        }

        if (isset($missingItems['node_install'])) {
            if (!installMissingTool('node', $autoYes)) {
                return false;
            }
            if (!commandExists('node') || !commandExists('npm')) {
                warn("Rouvrez un nouveau terminal puis relancez la commande.");
                return false;
            }
        }

        if ($requireDockerRunning && !isDockerDaemonRunning()) {
            if (!startDockerDaemon($autoYes)) {
                return false;
            }
        }

        if (isset($missingItems['docker_php_exts'])) {
            if (!patchDockerfileAndRebuildWeb($rootDir, $missingDockerExts)) {
                return false;
            }
        }

        echo PHP_EOL;
        success("Environnement et extensions prêts !");
        return true;
    }

    $blocking = isset($missingItems['docker_install'])
        || isset($missingItems['docker_start'])
        || isset($missingItems['node_install']);

    if ($blocking) {
        errorMsg("Installation annulée. Impossible de continuer sans les paquets obligatoires.");
        return false;
    }

    warn("Poursuite sans activer les extensions PHP manquantes.");
    return true;
}

function isContainerRunning(string $containerName): bool
{
    $output = [];
    $code = 0;
    exec("docker ps --filter \"name=^{$containerName}$\" --filter \"status=running\" --format \"{{.Names}}\" 2>&1", $output, $code);
    return $code === 0 && in_array($containerName, $output, true);
}

function updateEnvValue(string $rootDir, string $key, string $value): bool
{
    $envFile = $rootDir . DIRECTORY_SEPARATOR . '.env';
    if (!file_exists($envFile)) {
        $exampleFile = $rootDir . DIRECTORY_SEPARATOR . '.env.example';
        if (file_exists($exampleFile)) {
            copy($exampleFile, $envFile);
            info("Fichier .env créé depuis .env.example.");
        } else {
            errorMsg("Fichier .env introuvable à la racine : $envFile");
            return false;
        }
    }

    $content = file_get_contents($envFile);
    $pattern = "/^" . preg_quote($key, '/') . "=.*$/m";

    if (preg_match($pattern, $content)) {
        $content = preg_replace($pattern, "{$key}={$value}", $content);
    } else {
        $content = rtrim($content) . PHP_EOL . "{$key}={$value}" . PHP_EOL;
    }

    return file_put_contents($envFile, $content) !== false;
}

function isDirInSystemPath(string $targetDir): bool
{
    $normTarget = rtrim(str_replace('\\', '/', realpath($targetDir) ?: $targetDir), '/');
    $pathEnv = getenv('PATH') ?: '';
    $sep = isWindows() ? ';' : ':';
    foreach (explode($sep, $pathEnv) as $entry) {
        $normEntry = rtrim(str_replace('\\', '/', trim($entry)), '/');
        if ($normEntry !== '' && (isWindows() ? strcasecmp($normEntry, $normTarget) === 0 : $normEntry === $normTarget)) {
            return true;
        }
    }
    return false;
}

function addCliToPath(string $cliDir, bool $autoYes = false): void
{
    $realCliDir = realpath($cliDir) ?: $cliDir;

    if (isWindows()) {
        $realCliDir = rtrim(str_replace('/', '\\', $realCliDir), '\\');
        $escapedTarget = str_replace("'", "''", $realCliDir);

        $buildPsScript = function (string $scope) use ($escapedTarget): string {
            return <<<PS
\$target = '$escapedTarget'
\$currentPath = [Environment]::GetEnvironmentVariable('Path', '$scope')
if ([string]::IsNullOrEmpty(\$currentPath)) { \$currentPath = '' }

\$parts = \$currentPath -split ';' | ForEach-Object { \$_.Trim() } | Where-Object {
    \$_ -ne '' -and \$_.TrimEnd('\\') -ine \$target
}

\$newPath = (\$parts + \$target) -join ';'
[Environment]::SetEnvironmentVariable('Path', \$newPath, '$scope')

Add-Type -Namespace Win32 -Name NativeMethods -MemberDefinition '[DllImport("user32.dll", SetLastError = true, CharSet = CharSet.Auto)] public static extern IntPtr SendMessageTimeout(IntPtr hWnd, uint Msg, UIntPtr wParam, string lParam, uint fuFlags, uint uTimeout, out UIntPtr lpdwResult);'
\$result = [UIntPtr]::Zero
[Win32.NativeMethods]::SendMessageTimeout([IntPtr]0xffff, 0x001A, [UIntPtr]::Zero, 'Environment', 2, 5000, [ref]\$result) | Out-Null

Write-Output 'OK'
PS;
        };

        $encodedUser = base64_encode(mb_convert_encoding($buildPsScript('User'), 'UTF-16LE', 'UTF-8'));
        $out = [];
        $code = 0;
        exec("powershell -NoProfile -NonInteractive -ExecutionPolicy Bypass -EncodedCommand $encodedUser 2>&1", $out, $code);

        if ($code === 0 && in_array('OK', array_map('trim', $out), true)) {
            refreshProcessPathWindows();
            success("PATH utilisateur Windows mis à jour : $realCliDir");
            return;
        }

        warn("Impossible de modifier le PATH utilisateur (" . implode(' ', $out) . ").");
        $encodedMachine = base64_encode(mb_convert_encoding($buildPsScript('Machine'), 'UTF-16LE', 'UTF-8'));
        $elevCmd = "powershell -NoProfile -NonInteractive -ExecutionPolicy Bypass -EncodedCommand $encodedMachine";

        if (runElevatedCmd($elevCmd, "Ajout de $realCliDir au PATH Système (Machine) Windows", $autoYes) === 0) {
            refreshProcessPathWindows();
            success("PATH Système (Machine) Windows mis à jour avec succès : $realCliDir");
        } else {
            errorMsg("Échec de l'ajout au PATH. Ajoutez manuellement : $realCliDir");
        }
        return;
    }

    $unixPath = str_replace('\\', '/', $realCliDir);
    @chmod($unixPath . '/framecourt', 0755);
    @chmod($unixPath . '/framecourt.php', 0755);

    $exportLine = "export PATH=\"\$PATH:$unixPath\"";
    $home = getenv('HOME') ?: '';
    $rcFiles = array_filter([
        $home ? "$home/.bashrc" : null,
        $home ? "$home/.zshrc" : null,
    ], fn($f) => $f && file_exists($f));

    if (empty($rcFiles) && $home) {
        $rcFiles = ["$home/.bashrc"];
    }

    $updatedRc = false;
    foreach ($rcFiles as $rc) {
        $dirWritable = file_exists($rc) ? is_writable($rc) : is_writable(dirname($rc));
        if ($dirWritable) {
            $content = file_exists($rc) ? file_get_contents($rc) : '';
            $content = preg_replace('/\R?# FrameCourt CLI\Rexport PATH="\$PATH:[^"\r\n]+"/', '', $content);
            file_put_contents($rc, rtrim($content) . PHP_EOL . PHP_EOL . "# FrameCourt CLI" . PHP_EOL . $exportLine . PHP_EOL);
            success("PATH synchronisé dans $rc");
            $updatedRc = true;
        }
    }

    if (!$updatedRc || !file_exists('/usr/local/bin/framecourt')) {
        if (!$updatedRc || askYesNo("Voulez-vous aussi créer un lien global dans /usr/local/bin/framecourt (sudo) ?", false, $autoYes)) {
            $linkCmd = "mkdir -p /usr/local/bin && ln -sf " . escapeshellarg($unixPath . '/framecourt') . " /usr/local/bin/framecourt";
            if (runElevatedCmd($linkCmd, "Création du lien symbolique /usr/local/bin/framecourt", $autoYes) === 0) {
                success("Lien global créé : /usr/local/bin/framecourt");
            }
        }
    }
}

function waitForDatabase(int $maxRetries = 30): bool
{
    info("Attente de la disponibilité de MySQL (framecourt-db)...");
    for ($i = 0; $i < $maxRetries; $i++) {
        $out = [];
        $code = 0;
        exec("docker exec framecourt-db mysqladmin ping -h localhost -uadmin -padmin 2>&1", $out, $code);
        if ($code === 0) {
            return true;
        }
        sleep(2);
    }
    return false;
}

function printServiceUrls(): void
{
    echo PHP_EOL;
    success("Environnement FrameCourt démarré !");
    echo "  • " . color("Application HTTP :", "1") . "  http://framecourt.dev.local" . PHP_EOL;
    echo "  • " . color("Application HTTPS :", "1") . " https://framecourt.dev.local" . PHP_EOL;
    echo "  • " . color("Mailpit (Emails) :", "1") . "  http://localhost:8025" . PHP_EOL;
    echo "  • " . color("phpMyAdmin (MySQL) :", "1") . " http://localhost:8081" . PHP_EOL;
    echo "  • " . color("Adminer (PgSQL) :", "1") . "   http://localhost:8082" . PHP_EOL;
    echo "  • " . color("MySQL (PC) :", "1") . "        127.0.0.1:3307 (user: admin / pass: admin / db: framecourt)" . PHP_EOL;
    echo "  • " . color("PostgreSQL (PC) :", "1") . "   127.0.0.1:5433 (user: data_admin / pass: data_admin / db: framecourt_data)" . PHP_EOL;
    echo "  • " . color("DNS Dnsmasq :", "1") . "       127.0.0.1:53 (*.dev.local)" . PHP_EOL;
}

function showHelp(): void
{
    echo PHP_EOL;
    echo color("=======================================================", "36") . PHP_EOL;
    echo color("               FRAMECOURT CLI MANAGER                  ", "1;36") . PHP_EOL;
    echo color("=======================================================", "36") . PHP_EOL;
    echo PHP_EOL;
    echo color("Utilisation :", "1;33") . " framecourt <commande> [options]" . PHP_EOL . PHP_EOL;

    $commands = [
        "Initialisation & Démarrage" => [
            "init [-dev|-prod] [-y]" => "Vérifie/installe les paquets & extensions, ajoute au PATH, configure .env, monte Docker et la BDD",
            "doctor [-y]"            => "Vérifie les prérequis (local + extensions Docker) et propose d'installer ce qui manque",
            "path [-y]"              => "Ajoute la commande 'framecourt' au PATH système (avec élévation de privilèges si besoin)",
            "start"                  => "Démarre les conteneurs Docker en arrière-plan",
            "start -dev"             => "Démarre Docker + Live Reload complet (SCSS, Tailwind CSS et rechargement navigateur)",
            "stop"                   => "Arrête tous les conteneurs Docker du projet",
            "restart"                => "Redémarre les conteneurs Docker",
            "status"                 => "Affiche l'état des conteneurs Docker",
            "logs [service]"         => "Affiche les logs en temps réel (ex: web, db, db-data, dns, mailpit)",
            "shell [service]"        => "Ouvre un terminal bash dans le conteneur (défaut: web)",
        ],
        "Environnement (Dev / Prod)" => [
            "dev"                    => "Passe le projet en mode DEV (DEBUG=1 dans .env)",
            "prod"                   => "Passe le projet en mode PROD (DEBUG=0 + compilation CSS/SCSS)",
            "build"                  => "Compile les assets CSS/SCSS (npm run build:prod)",
        ],
        "Base de données" => [
            "db:export [type]"       => "Exporte la BDD via Docker (type: dev | prod | save | all). Défaut: all",
            "db:import [fichier]"    => "Importe un fichier SQL dans MySQL (défaut: database/dev.sql)",
        ],
        "Tests & Diagnostics" => [
            "test"                   => "Exécute les tests unitaires et benchmarks (php Test/run.php)",
            "mail:test [email]"      => "Envoie un email de test vers Mailpit (http://localhost:8025)",
            "help"                   => "Affiche cette aide",
        ],
    ];

    foreach ($commands as $section => $items) {
        echo color("[$section]", "1;32") . PHP_EOL;
        foreach ($items as $cmd => $desc) {
            echo "  " . color(str_pad($cmd, 25), "36") . " $desc" . PHP_EOL;
        }
        echo PHP_EOL;
    }
}

$autoYes = hasFlag($subArgs, ['-y', '--yes']);

if (!in_array($command, ['init', 'path', 'help', '--help', '-h'], true) && !isDirInSystemPath($cliDir)) {
    warn("Le dossier CLI ($cliDir) n'est pas encore enregistré dans votre PATH.");
    if (askYesNo("Voulez-vous l'ajouter au PATH maintenant pour appeler 'framecourt' depuis n'importe où ?", true, $autoYes)) {
        addCliToPath($cliDir, $autoYes);
    }
}

switch ($command) {
    case 'doctor':
    case 'check':
        exit(checkPrerequisites(true, true, true, $autoYes) ? 0 : 1);

    case 'path':
        addCliToPath($cliDir, $autoYes);
        break;

    case 'init':
        if (!checkPrerequisites(true, true, true, $autoYes)) {
            exit(1);
        }

        $isProd = hasFlag($subArgs, ['-prod', '--prod', 'prod']);
        $mode = $isProd ? 'prod' : 'dev';

        echo PHP_EOL;
        info("=== Initialisation de FrameCourt en mode " . strtoupper($mode) . " ===");

        info("1/6 Configuration du PATH système...");
        addCliToPath($cliDir, $autoYes);

        info("2/6 Configuration du fichier .env...");
        updateEnvValue($rootDir, 'DEBUG', $mode === 'dev' ? '1' : '0');
        updateEnvValue($rootDir, 'DB_HOST', 'db');
        updateEnvValue($rootDir, 'DB_PORT', '3306');
        success(".env configuré (DEBUG=" . ($mode === 'dev' ? '1' : '0') . ", DB_HOST=db).");

        foreach (['cache', 'cache/js', 'cache/css', 'database'] as $dir) {
            $fullDir = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $dir);
            if (!is_dir($fullDir)) {
                mkdir($fullDir, 0775, true);
            }
        }

        info("3/6 Construction et démarrage des conteneurs Docker...");
        $dockerCode = runCmd("docker compose up -d --build");
        if ($dockerCode !== 0) {
            errorMsg("Échec de la création/démarrage des conteneurs Docker.");
            exit($dockerCode);
        }
        success("Conteneurs Docker créés et démarrés.");

        // Vérification post-build des extensions dans framecourt-web
        $missingWebExts = checkDockerPhpExtensions(['pdo_mysql', 'pdo_pgsql', 'pgsql', 'mbstring', 'curl', 'zip']);
        if (!empty($missingWebExts)) {
            warn("Extensions PHP manquantes dans framecourt-web : " . implode(', ', $missingWebExts));
            if (askYesNo("Voulez-vous les ajouter à docker/Dockerfile et reconstruire framecourt-web ?", true, $autoYes)) {
                patchDockerfileAndRebuildWeb($rootDir, $missingWebExts);
            }
        }

        info("4/6 Installation des dépendances Composer & NPM...");
        if (file_exists($rootDir . '/composer.json')) {
            if (askYesNo("Installer / mettre à jour les paquets Composer dans le conteneur web ?", true, $autoYes)) {
                runCmd("docker exec framecourt-web composer install --no-interaction");
            }
        }
        if (file_exists($rootDir . '/package.json')) {
            if (askYesNo("Installer / mettre à jour les paquets NPM (Tailwind, Sass, BrowserSync) ?", true, $autoYes)) {
                runCmd("npm install");
                if ($mode === 'dev') {
                    $pkg = json_decode(file_get_contents($rootDir . '/package.json'), true);
                    if (empty($pkg['devDependencies']['browser-sync']) && empty($pkg['dependencies']['browser-sync'])) {
                        info("Installation de browser-sync pour le live-reload complet...");
                        runCmd("npm install -D browser-sync");
                    }
                }
            }
        }

        info("5/6 Vérification et initialisation de la base de données...");
        if (waitForDatabase()) {
            $tablesOut = [];
            exec("docker exec framecourt-db mysql -uadmin -padmin -N -e \"SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='framecourt';\" 2>&1", $tablesOut);
            $tableCount = (int) trim(end($tablesOut) ?: '0');
            $seedFile = $mode === 'dev' ? 'database/dev.sql' : 'database/prod.sql';

            if ($tableCount === 0 && file_exists($rootDir . '/' . $seedFile)) {
                info("Base vide détectée — import de $seedFile...");
                runCmd("docker exec -i framecourt-db mysql -uadmin -padmin framecourt < " . escapeshellarg($rootDir . DIRECTORY_SEPARATOR . $seedFile));
                success("Base de données initialisée depuis $seedFile.");
            } else {
                success("Base de données opérationnelle ($tableCount tables détectées).");
            }
        } else {
            warn("MySQL met plus de temps que prévu à démarrer. Vérifiez avec 'framecourt logs db'.");
        }

        info("6/6 Compilation initiale des assets SCSS/Tailwind...");
        if (file_exists($rootDir . '/package.json')) {
            runCmd("npm run build:prod");
        }

        printServiceUrls();
        echo PHP_EOL;
        success("Initialisation terminée !");
        info("Commandes disponibles : 'framecourt start' ou 'framecourt start -dev' (avec live-reload).");
        break;

    case 'start':
    case 'up':
        $isDev = hasFlag($subArgs, ['-dev', '--dev', 'dev']);
        if (!checkPrerequisites(true, $isDev, false, $autoYes)) {
            exit(1);
        }

        info("Démarrage de la stack Docker FrameCourt...");
        $code = runCmd("docker compose up -d");
        if ($code !== 0) {
            errorMsg("Échec du démarrage Docker. Vérifiez si les ports (80, 443, 3307, 5433, 53, 8025, 8081, 8082) ne sont pas déjà utilisés.");
            exit($code);
        }

        $missingWebExts = checkDockerPhpExtensions(['pdo_mysql', 'pdo_pgsql', 'pgsql', 'mbstring', 'curl', 'zip']);
        if (!empty($missingWebExts)) {
            warn("Extensions PHP manquantes dans framecourt-web : " . implode(', ', $missingWebExts));
            if (askYesNo("Voulez-vous les ajouter à docker/Dockerfile et reconstruire framecourt-web ?", true, $autoYes)) {
                patchDockerfileAndRebuildWeb($rootDir, $missingWebExts);
            }
        }

        if ($isDev) {
            updateEnvValue($rootDir, 'DEBUG', '1');
            printServiceUrls();
            echo PHP_EOL;
            info("Démarrage du mode LIVE-RELOAD (SCSS + Tailwind CSS + PHP/JS/HTML)...");
            info("Appuyez sur Ctrl+C pour arrêter le live-reload (les conteneurs Docker resteront actifs).");
            echo PHP_EOL;

            foreach (['cache/js', 'cache/css'] as $cacheSub) {
                $dir = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cacheSub);
                if (is_dir($dir)) {
                    foreach (glob($dir . DIRECTORY_SEPARATOR . '*') as $f) {
                        if (is_file($f)) @unlink($f);
                    }
                }
            }

            $baseUrl = getEnvValue($rootDir, 'BASE_URL', 'https://framecourt.dev.local/');
            openUrlInBrowser($baseUrl);

            exit(runCmd("npm run dev:live", true));
        }

        printServiceUrls();
        break;

    case 'stop':
    case 'down':
        if (!checkPrerequisites(true, false, false, $autoYes)) {
            exit(1);
        }
        info("Arrêt des conteneurs FrameCourt...");
        exit(runCmd("docker compose down"));

    case 'restart':
        if (!checkPrerequisites(true, false, false, $autoYes)) {
            exit(1);
        }
        info("Redémarrage des conteneurs FrameCourt...");
        exit(runCmd("docker compose restart"));

    case 'status':
    case 'ps':
        if (!checkPrerequisites(true, false, false, $autoYes)) {
            exit(1);
        }
        exit(runCmd("docker compose ps"));

    case 'logs':
        if (!checkPrerequisites(true, false, false, $autoYes)) {
            exit(1);
        }
        $service = $subArgs[0] ?? '';
        $cmd = "docker compose logs -f" . ($service ? " " . escapeshellarg($service) : "");
        exit(runCmd($cmd, true));

    case 'shell':
    case 'bash':
        if (!checkPrerequisites(true, false, false, $autoYes)) {
            exit(1);
        }
        $service = $subArgs[0] ?? 'web';
        $shellBin = ($service === 'dns' || $service === 'mailpit') ? 'sh' : 'bash';
        info("Connexion au shell du service '$service'...");
        exit(runCmd("docker compose exec " . escapeshellarg($service) . " $shellBin", true));

    case 'dev':
        info("Activation du mode DEV...");
        if (updateEnvValue($rootDir, 'DEBUG', '1')) {
            success(".env mis à jour : DEBUG=1");
        }
        info("Astuce : lancez 'framecourt start -dev' pour démarrer avec le live-reload complet.");
        success("Mode DEV activé !");
        break;

    case 'prod':
        if (!checkPrerequisites(false, true, false, $autoYes)) {
            exit(1);
        }
        info("Passage en mode PRODUCTION...");
        if (updateEnvValue($rootDir, 'DEBUG', '0')) {
            success(".env mis à jour : DEBUG=0");
        }
        if (file_exists($rootDir . '/package.json')) {
            info("Compilation des assets de production (npm run build:prod)...");
            $buildCode = runCmd("npm run build:prod");
            if ($buildCode !== 0) {
                warn("La compilation npm a retourné le code $buildCode (vérifiez Node.js/npm).");
            } else {
                success("Assets CSS/SCSS compilés et minifiés.");
            }
        }
        success("Projet configuré pour la PRODUCTION (DEBUG=0) !");
        break;

    case 'build':
        if (!checkPrerequisites(false, true, false, $autoYes)) {
            exit(1);
        }
        info("Compilation des assets CSS/SCSS...");
        exit(runCmd("npm run build:prod"));

    case 'db:export':
    case 'db-export':
        if (!checkPrerequisites(true, false, false, $autoYes)) {
            exit(1);
        }
        $type = $subArgs[0] ?? 'all';
        if (!isContainerRunning('framecourt-db')) {
            errorMsg("Le conteneur 'framecourt-db' n'est pas démarré. Lancez 'framecourt start' d'abord.");
            exit(1);
        }

        $dbDir = $rootDir . DIRECTORY_SEPARATOR . 'database';
        if (!is_dir($dbDir)) {
            mkdir($dbDir, 0775, true);
        }

        $exportTasks = [];
        if ($type === 'dev' || $type === 'all') {
            $exportTasks['dev.sql'] = "docker exec framecourt-db mysqldump -uadmin -padmin --no-tablespaces framecourt";
        }
        if ($type === 'prod' || $type === 'all') {
            $exportTasks['prod.sql'] = "docker exec framecourt-db mysqldump -uadmin -padmin --no-tablespaces --no-data framecourt";
        }
        if ($type === 'save') {
            $exportTasks['save.sql'] = "docker exec framecourt-db mysqldump -uadmin -padmin --no-tablespaces framecourt";
        }

        if (empty($exportTasks)) {
            errorMsg("Type d'export inconnu '$type'. Utilisez : dev, prod, save ou all.");
            exit(1);
        }

        foreach ($exportTasks as $filename => $cmd) {
            $target = $dbDir . DIRECTORY_SEPARATOR . $filename;
            info("Export vers database/$filename...");
            $out = [];
            $ret = 0;
            exec($cmd . " 2>&1", $out, $ret);
            if ($ret === 0) {
                $clean = array_filter($out, fn($line) => strpos($line, 'Using a password on the command line') === false);
                file_put_contents($target, implode(PHP_EOL, $clean) . PHP_EOL);
                success("database/$filename généré (" . round(filesize($target) / 1024, 2) . " Ko).");
            } else {
                errorMsg("Erreur lors de l'export $filename : " . implode(PHP_EOL, $out));
                exit($ret);
            }
        }
        break;

    case 'db:import':
    case 'db-import':
        if (!checkPrerequisites(true, false, false, $autoYes)) {
            exit(1);
        }
        $file = $subArgs[0] ?? 'database/dev.sql';
        $fullPath = (strpos($file, ':') !== false || str_starts_with($file, '/')) ? $file : $rootDir . DIRECTORY_SEPARATOR . $file;
        if (!file_exists($fullPath)) {
            errorMsg("Fichier SQL introuvable : $fullPath");
            exit(1);
        }
        if (!isContainerRunning('framecourt-db')) {
            errorMsg("Le conteneur 'framecourt-db' n'est pas démarré. Lancez 'framecourt start' d'abord.");
            exit(1);
        }
        info("Import de $file dans la base 'framecourt'...");
        $cmd = "docker exec -i framecourt-db mysql -uadmin -padmin framecourt < " . escapeshellarg($fullPath);
        $code = runCmd($cmd);
        if ($code === 0) {
            success("Import SQL terminé avec succès.");
        } else {
            errorMsg("Échec de l'import SQL.");
            exit($code);
        }
        break;

    case 'test':
        if (isContainerRunning('framecourt-web')) {
            info("Exécution des tests dans le conteneur framecourt-web...");
            exit(runCmd("docker exec framecourt-web php Test/run.php"));
        } else {
            info("Conteneur arrêté — exécution des tests en local...");
            exit(runCmd("php Test/run.php"));
        }

    case 'mail:test':
    case 'mail-test':
        if (!checkPrerequisites(true, false, false, $autoYes)) {
            exit(1);
        }
        $to = $subArgs[0] ?? 'test@framecourt.dev.local';
        if (!isContainerRunning('framecourt-web')) {
            errorMsg("Le conteneur 'framecourt-web' n'est pas démarré. Lancez 'framecourt start' d'abord.");
            exit(1);
        }
        info("Envoi d'un email de test à $to via msmtp -> Mailpit...");
        $phpCode = sprintf(
            'var_dump(mail(%s, "Test FrameCourt Mailpit", "Ceci est un email de test envoyé depuis FrameCourt Docker.", "From: dev@framecourt.dev.local"));',
            var_export($to, true)
        );
        $code = runCmd("docker exec framecourt-web php -r " . escapeshellarg($phpCode));
        if ($code === 0) {
            success("Email envoyé ! Consultez l'interface Mailpit : http://localhost:8025");
        }
        exit($code);

    case 'help':
    case '--help':
    case '-h':
        showHelp();
        break;

    default:
        errorMsg("Commande inconnue : '$command'");
        showHelp();
        exit(1);
}