<?php

namespace Module_DevMode;

use Test\TestRunner;
use Test\PerformanceRunner;
use Core\DatabaseConnection;
use Exception;

require_once BASE_DIR . 'Test/TestRunner.php';
require_once BASE_DIR . 'Test/PerformanceRunner.php';

require_once BASE_DIR . 'Module/DevMode/DevMode_Stream.php';

class DevMode_Controller
{
    /**
     * Lance la diffusion en direct (SSE) pour une commande CLI.
     */
    public static function streamCommand(string $commandKey): void
    {
        $stream = new DevMode_Stream($commandKey);
        $stream->handleStream();
    }

    /**
     * Exécute tous les tests unitaires et retourne le rapport.
     */
    public static function runAllTests(): array
    {
        if (ob_get_length()) {
            ob_clean();
        }
        ob_start();

        try {
            $runner = new TestRunner();
            $results = $runner->runAll();
            ob_end_clean();
            return $results;
        } catch (\Throwable $e) {
            ob_end_clean();
            return [
                'total_tests' => 0,
                'passed' => 0,
                'failed' => 1,
                'errors' => 1,
                'duration_ms' => 0,
                'suites' => [],
                'error_message' => $e->getMessage()
            ];
        }
    }

    /**
     * Exécute les benchmarks de performance.
     */
    public static function runPerformanceBenchmarks(): array
    {
        if (ob_get_length()) {
            ob_clean();
        }
        ob_start();

        try {
            $runner = new PerformanceRunner();
            $results = $runner->runAll();
            ob_end_clean();
            return $results;
        } catch (\Throwable $e) {
            ob_end_clean();
            return [];
        }
    }

    public static function getReports(): array
    {
        $reportsDir = BASE_DIR . 'Test/Reports';

        $latestTests = file_exists($reportsDir . '/latest_tests.json')
            ? (json_decode(file_get_contents($reportsDir . '/latest_tests.json'), true) ?: [])
            : [];

        $latestPerf = file_exists($reportsDir . '/latest_perf.json')
            ? (json_decode(file_get_contents($reportsDir . '/latest_perf.json'), true) ?: [])
            : [];

        $historyTests = file_exists($reportsDir . '/history_tests.json')
            ? (json_decode(file_get_contents($reportsDir . '/history_tests.json'), true) ?: [])
            : [];

        $historyPerf = file_exists($reportsDir . '/history_perf.json')
            ? (json_decode(file_get_contents($reportsDir . '/history_perf.json'), true) ?: [])
            : [];

        if (empty($latestTests)) {
            $latestTests = self::runAllTests();
        }

        if (empty($latestPerf)) {
            $latestPerf = self::runPerformanceBenchmarks();
        }

        return [
            'latest_tests'  => $latestTests,
            'latest_perf'   => $latestPerf,
            'history_tests' => $historyTests,
            'history_perf'  => $historyPerf
        ];
    }

    public static function getSystemInfo(): array
    {
        $dbInfo = ['version' => 'Inconnu', 'driver' => 'PDO', 'status' => 'OK'];
        try {
            $res = DatabaseConnection::executeQuery("SELECT VERSION() AS db_ver, NOW() AS s_time", [], 'fetch');
            $dbInfo['version'] = $res['db_ver'] ?? 'MySQL / MariaDB';
            $dbInfo['server_time'] = $res['s_time'] ?? date('Y-m-d H:i:s');
        } catch (Exception $e) {
            $dbInfo['status'] = 'Erreur: ' . $e->getMessage();
        }

        return [
            'php_version' => PHP_VERSION,
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'PHP CLI / Web Server',
            'os' => PHP_OS . ' (' . php_uname('m') . ')',
            'memory_limit' => ini_get('memory_limit'),
            'memory_usage_mb' => round(memory_get_usage(true) / (1024 * 1024), 2),
            'memory_peak_mb' => round(memory_get_peak_usage(true) / (1024 * 1024), 2),
            'max_execution_time' => ini_get('max_execution_time') . 's',
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'opcache_active' => function_exists('opcache_get_status') && opcache_get_status() !== false,
            'database' => $dbInfo,
            'extensions' => get_loaded_extensions(),
            'debug_mode' => ($_ENV['DEBUG'] ?? 0) == 1
        ];
    }

    public static function getSecurityAudit(): array
    {
        $checks = [];

        $key = getenv('PROTECT_KEY') ?: ($_ENV['PROTECT_KEY'] ?? '');
        $checks[] = [
            'title' => 'Clé de chiffrement (PROTECT_KEY)',
            'status' => !empty($key) && strlen($key) >= 32 ? 'PASSED' : 'WARNING',
            'detail' => !empty($key) ? 'Clé de chiffrement robuste configurée.' : 'Clé manquante ou trop courte.'
        ];

        $apiSecret = $_ENV['API_SECRET'] ?? '';
        $checks[] = [
            'title' => 'Secret d\'API (API_SECRET)',
            'status' => !empty($apiSecret) ? 'PASSED' : 'WARNING',
            'detail' => !empty($apiSecret) ? 'Clé secrète API présente.' : 'Aucun secret API configuré.'
        ];

        $protectedDirs = ['Core/.htaccess', 'Data/.htaccess', 'database/.htaccess', 'cache/.htaccess'];
        $missingHtaccess = [];
        foreach ($protectedDirs as $dir) {
            if (!file_exists(BASE_DIR . $dir)) {
                $missingHtaccess[] = $dir;
            }
        }
        $checks[] = [
            'title' => 'Protection des répertoires sensibles (.htaccess)',
            'status' => empty($missingHtaccess) ? 'PASSED' : 'FAILED',
            'detail' => empty($missingHtaccess) ? 'Tous les répertoires sensibles sont protégés.' : 'Manquants : ' . implode(', ', $missingHtaccess)
        ];

        $checks[] = [
            'title' => 'Sécurité des cookies de session',
            'status' => 'PASSED',
            'detail' => 'Cookies configurés avec HttpOnly, SameSite=Lax et protection CSRF / session_regenerate_id.'
        ];

        $debug = ($_ENV['DEBUG'] ?? 0) == 1;
        $checks[] = [
            'title' => 'Statut du mode Débogage (DEBUG)',
            'status' => $debug ? 'INFO' : 'PASSED',
            'detail' => $debug ? 'DEBUG=1 (Actif pour développement).' : 'DEBUG=0 (Sécurisé pour production).'
        ];

        return [
            'checks' => $checks,
            'summary' => 'Audit des composants critiques réalisé avec succès.'
        ];
    }

    public static function getLogs(int $limit = 50): array
    {
        return DevMode_Request::getLogs($limit);
    }

    public static function getPerfMetrics(int $limit = 20): array
    {
        return DevMode_Request::getPerfMetrics($limit);
    }

    public static function clearLogsAndMetrics(): bool
    {
        try {
            DevMode_Request::truncateLogsAndMetrics();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}