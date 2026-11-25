<?php
/**
 * FrameCourt CLI - Gestionnaire Docker, Environnement (Dev/Prod), BDD, Tests & Mail
 */

$rootDir = dirname(__DIR__);
chdir($rootDir);

$args = array_slice($argv, 1);
$command = $args[0] ?? 'help';
$subArgs = array_slice($args, 1);

// Couleurs ANSI (supportées par Windows Terminal / PowerShell / Bash)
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
    if ($interactive) {
        passthru($cmd, $exitCode);
        return (int) $exitCode;
    }
    passthru($cmd, $exitCode);
    return (int) $exitCode;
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
        errorMsg("Fichier .env introuvable à la racine : $envFile");
        return false;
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

function showHelp(): void
{
    echo PHP_EOL;
    echo color("=======================================================", "36") . PHP_EOL;
    echo color("               FRAMECOURT CLI MANAGER                  ", "1;36") . PHP_EOL;
    echo color("=======================================================", "36") . PHP_EOL;
    echo PHP_EOL;
    echo color("Utilisation :", "1;33") . " framecourt <commande> [options]" . PHP_EOL . PHP_EOL;

    $commands = [
        "Docker & Services" => [
            "start"               => "Construit et démarre l'environnement Docker (Apache, MySQL, DNS, Mailpit, phpMyAdmin)",
            "stop"                => "Arrête tous les conteneurs Docker du projet",
            "restart"             => "Redémarre les conteneurs Docker",
            "status"              => "Affiche l'état des conteneurs Docker",
            "logs [service]"      => "Affiche les logs en temps réel (ex: web, db, dns, mailpit)",
            "shell [service]"     => "Ouvre un terminal bash dans le conteneur (défaut: web)",
        ],
        "Environnement (Dev / Prod)" => [
            "dev"                 => "Passe le projet en mode DEV (DEBUG=1 dans .env)",
            "prod"                => "Passe le projet en mode PROD (DEBUG=0 + compilation CSS/SCSS)",
            "build"               => "Compile les assets CSS/SCSS (npm run build:prod)",
        ],
        "Base de données" => [
            "db:export [type]"    => "Exporte la BDD via Docker (type: dev | prod | save | all). Défaut: all",
            "db:import [fichier]" => "Importe un fichier SQL dans MySQL (défaut: database/dev.sql)",
        ],
        "Tests & Diagnostics" => [
            "test"                => "Exécute les tests unitaires et benchmarks (php Test/run.php)",
            "mail:test [email]"   => "Envoie un email de test vers Mailpit (http://localhost:8025)",
            "help"                => "Affiche cette aide",
        ],
    ];

    foreach ($commands as $section => $items) {
        echo color("[$section]", "1;32") . PHP_EOL;
        foreach ($items as $cmd => $desc) {
            echo "  " . color(str_pad($cmd, 22), "36") . " $desc" . PHP_EOL;
        }
        echo PHP_EOL;
    }
}

switch ($command) {
    case 'start':
    case 'up':
        info("Démarrage de la stack Docker FrameCourt...");
        $code = runCmd("docker compose up -d --build");
        if ($code === 0) {
            echo PHP_EOL;
            success("Environnement FrameCourt démarré !");
            echo "  • " . color("Application HTTP :", "1") . "  http://framecourt.dev.local" . PHP_EOL;
            echo "  • " . color("Application HTTPS :", "1") . " https://framecourt.dev.local" . PHP_EOL;
            echo "  • " . color("Mailpit (Emails) :", "1") . "  http://localhost:8025" . PHP_EOL;
            echo "  • " . color("phpMyAdmin :", "1") . "        http://localhost:8081" . PHP_EOL;
            echo "  • " . color("MySQL :", "1") . "             127.0.0.1:3306 (user: admin / pass: admin / db: framecourt)" . PHP_EOL;
            echo "  • " . color("DNS Dnsmasq :", "1") . "       127.0.0.1:53 (*.dev.local)" . PHP_EOL;
        } else {
            errorMsg("Échec du démarrage Docker. Vérifiez si les ports (80, 443, 3306, 53, 8025, 8081) ne sont pas déjà utilisés.");
            exit($code);
        }
        break;

    case 'stop':
    case 'down':
        info("Arrêt des conteneurs FrameCourt...");
        exit(runCmd("docker compose down"));

    case 'restart':
        info("Redémarrage des conteneurs FrameCourt...");
        exit(runCmd("docker compose restart"));

    case 'status':
    case 'ps':
        exit(runCmd("docker compose ps"));

    case 'logs':
        $service = $subArgs[0] ?? '';
        $cmd = "docker compose logs -f" . ($service ? " " . escapeshellarg($service) : "");
        exit(runCmd($cmd, true));

    case 'shell':
    case 'bash':
        $service = $subArgs[0] ?? 'web';
        $shellBin = ($service === 'dns' || $service === 'mailpit') ? 'sh' : 'bash';
        info("Connexion au shell du service '$service'...");
        exit(runCmd("docker compose exec " . escapeshellarg($service) . " $shellBin", true));

    case 'dev':
        info("Activation du mode DEV...");
        if (updateEnvValue($rootDir, 'DEBUG', '1')) {
            success(".env mis à jour : DEBUG=1");
        }
        info("Vous pouvez lancer 'npm run build:dev' pour le watch CSS/SCSS si nécessaire.");
        success("Mode DEV activé !");
        break;

    case 'prod':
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
        info("Compilation des assets CSS/SCSS...");
        exit(runCmd("npm run build:prod"));

    case 'db:export':
    case 'db-export':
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
                // Filtrer l'éventuel warning de mot de passe mysqldump sur stderr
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
