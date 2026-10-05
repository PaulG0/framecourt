<?php

namespace Module_DevMode;

class DevMode_Stream
{
    private string $commandKey;
    private string $projectRoot;

    public function __construct(?string $commandKey = null)
    {
        $this->commandKey = $commandKey ?? ($_GET['command'] ?? '');
        $this->projectRoot = realpath(BASE_DIR);
    }

    private function initHeaders(): void
    {
        if (function_exists('apache_setenv')) {
            @apache_setenv('no-gzip', 1);
        }
        @ini_set('zlib.output_compression', 0);
        @ini_set('implicit_flush', 1);

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        while (ob_get_level()) {
            ob_end_flush();
        }
    }

    private function resolveCommand(): ?string
    {
        switch ($this->commandKey) {
            case 'test':
            case 'phpunit':
                return 'vendor/bin/phpunit 2>&1';

            case 'composer_dump':
                return 'composer dump-autoload 2>&1';

            case 'build_prod':
            case 'npm_build_prod':
                return 'npm run build:prod 2>&1';

            case 'npm_build_scss':
                return 'npm run build:scss 2>&1';

            case 'db_save':
            case 'npm_export_db':
                return 'npm run db:export:dev 2>&1';

            case 'npm_update_project':
                return 'powershell -ExecutionPolicy Bypass -File scripts/update-project.ps1 2>&1';

            default:
                return null;
        }
    }

    private function sendEvent(string $data): void
    {
        echo "data: " . trim($data) . "\n\n";
        @flush();
    }

    public function handleStream(): void
    {
        $this->initHeaders();

        if ($this->commandKey === 'clear_db_logs') {
            $this->sendEvent("[OK] Effacement des logs en base...");
            DevMode_Controller::clearLogsAndMetrics();
            $this->sendEvent("[OK] DevMode__logs et DevMode__perf_metrics vidés.");
            $this->sendEvent("[CLOSE]");
            return;
        }

        $cmd = $this->resolveCommand();

        if ($cmd === null) {
            $this->sendEvent("[ERREUR] Commande inconnue reçue : " . htmlspecialchars($this->commandKey));
            $this->sendEvent("[CLOSE]");
            return;
        }

        $descriptors = [
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w']
        ];

        $process = proc_open($cmd, $descriptors, $pipes, $this->projectRoot);

        if (is_resource($process)) {
            while (($line = fgets($pipes[1])) !== false) {
                $this->sendEvent($line);
            }

            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);
        } else {
            $this->sendEvent("[ERREUR] Impossible de lancer le processus.");
        }

        $this->sendEvent("[CLOSE]");
    }
}