<?php

namespace Test;

use Core\ConfigProtect;
use Core\DatabaseConnection;
use Standard\Standard_Format;
use Standard\Standard_statusCode;
use Exception;

class PerformanceRunner
{
    /**
     * Lance l'ensemble des benchmarks de performance du projet.
     */
    public function runAll(): array
    {
        $startTotal = microtime(true);

        $results = [
            'timestamp' => date('Y-m-d H:i:s'),
            'system' => $this->getSystemMetrics(),
            'benchmarks' => [
                'crypto' => $this->benchmarkCrypto(),
                'database' => $this->benchmarkDatabase(),
                'formatting' => $this->benchmarkFormatting(),
                'json_status' => $this->benchmarkJson(),
                'memory_allocation' => $this->benchmarkMemory()
            ],
            'summary' => []
        ];

        $endTotal = microtime(true);
        $totalDurationMs = round(($endTotal - $startTotal) * 1000, 2);

        // Synthèse globale
        $score = 100;
        if ($results['benchmarks']['database']['avg_query_time_ms'] > 15) $score -= 20;
        if ($results['benchmarks']['crypto']['encryptions_per_sec'] < 2000) $score -= 15;
        if ($results['benchmarks']['json_status']['operations_per_sec'] < 10000) $score -= 10;

        $results['summary'] = [
            'total_duration_ms' => $totalDurationMs,
            'performance_score' => max(10, min(100, $score)),
            'status' => $score >= 80 ? 'EXCELLENT' : ($score >= 60 ? 'GOOD' : 'WARNING'),
            'peak_memory_mb' => round(memory_get_peak_usage(true) / (1024 * 1024), 2)
        ];

        $this->saveReport($results);

        return $results;
    }

    /**
     * Récupère les métriques système du serveur.
     */
    private function getSystemMetrics(): array
    {
        return [
            'php_version' => PHP_VERSION,
            'os' => PHP_OS_FAMILY,
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time') . 's',
            'opcache_enabled' => function_exists('opcache_get_status') && opcache_get_status() !== false,
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'current_memory_usage_mb' => round(memory_get_usage(true) / (1024 * 1024), 2),
            'loaded_extensions_count' => count(get_loaded_extensions())
        ];
    }

    /**
     * Benchmark du chiffrement, déchiffrement et hachage HMAC (Core\ConfigProtect).
     */
    private function benchmarkCrypto(int $iterations = 2000): array
    {
        $testPayload = ['user_id' => 42, 'role' => 'admin', 'random' => bin2hex(random_bytes(16))];

        $start = microtime(true);
        $encryptedTokens = [];

        for ($i = 0; $i < $iterations; $i++) {
            $encryptedTokens[] = ConfigProtect::encryptData($testPayload);
        }
        $encryptDuration = microtime(true) - $start;

        $startDecrypt = microtime(true);
        $decryptedCount = 0;
        foreach ($encryptedTokens as $token) {
            try {
                $decrypted = ConfigProtect::decryptData($token);
                if ($decrypted && isset($decrypted['user_id'])) {
                    $decryptedCount++;
                }
            } catch (\Throwable $e) {
                // Ignore decrypt failure
            }
        }
        $decryptDuration = microtime(true) - $startDecrypt;

        return [
            'iterations' => $iterations,
            'encrypt_duration_ms' => round($encryptDuration * 1000, 2),
            'decrypt_duration_ms' => round($decryptDuration * 1000, 2),
            'encryptions_per_sec' => round($iterations / max(0.0001, $encryptDuration)),
            'decryptions_per_sec' => round($iterations / max(0.0001, $decryptDuration)),
            'success_rate_percent' => round(($decryptedCount / $iterations) * 100, 1)
        ];
    }

    /**
     * Benchmark des requêtes et connexions Base de données.
     */
    private function benchmarkDatabase(int $iterations = 50): array
    {
        $connected = false;
        $durations = [];

        try {
            // Test de connectivité
            $pingStart = microtime(true);
            $res = DatabaseConnection::executeQuery("SELECT 1 AS ping", [], 'fetch');
            $pingTimeMs = round((microtime(true) - $pingStart) * 1000, 3);
            $connected = ($res['ping'] ?? 0) == 1;

            if ($connected) {
                for ($i = 0; $i < $iterations; $i++) {
                    $qStart = microtime(true);
                    DatabaseConnection::executeQuery("SELECT NOW() AS server_time, VERSION() AS ver", [], 'fetch');
                    $durations[] = (microtime(true) - $qStart) * 1000;
                }
            }
        } catch (Exception $e) {
            return [
                'status' => 'ERROR',
                'connected' => false,
                'error' => $e->getMessage(),
                'avg_query_time_ms' => 0,
                'min_query_time_ms' => 0,
                'max_query_time_ms' => 0,
                'queries_per_sec' => 0
            ];
        }

        $avg = !empty($durations) ? round(array_sum($durations) / count($durations), 3) : 0;
        $min = !empty($durations) ? round(min($durations), 3) : 0;
        $max = !empty($durations) ? round(max($durations), 3) : 0;

        return [
            'status' => 'OK',
            'connected' => $connected,
            'ping_time_ms' => $pingTimeMs ?? 0,
            'iterations' => $iterations,
            'avg_query_time_ms' => $avg,
            'min_query_time_ms' => $min,
            'max_query_time_ms' => $max,
            'queries_per_sec' => $avg > 0 ? round(1000 / $avg) : 0
        ];
    }

    /**
     * Benchmark de formatage Standard_Format.
     */
    private function benchmarkFormatting(int $iterations = 5000): array
    {
        $start = microtime(true);

        for ($i = 0; $i < $iterations; $i++) {
            Standard_Format::formatPhoneNumber('0612345678');
            Standard_Format::formatPostalCode('75001');
            Standard_Format::formatNumber(125000, 2, 'fr');
        }

        $duration = microtime(true) - $start;

        return [
            'iterations' => $iterations * 4,
            'duration_ms' => round($duration * 1000, 2),
            'operations_per_sec' => round(($iterations * 4) / max(0.0001, $duration))
        ];
    }

    /**
     * Benchmark de sérialisation JSON & Standard_statusCode.
     */
    private function benchmarkJson(int $iterations = 5000): array
    {
        $start = microtime(true);
        $payload = [
            'status' => 'success',
            'data' => [
                'users' => [
                    ['id' => 1, 'name' => 'Alice', 'role' => 'admin'],
                    ['id' => 2, 'name' => 'Bob', 'role' => 'editor'],
                    ['id' => 3, 'name' => 'Charlie', 'role' => 'user']
                ],
                'pagination' => ['page' => 1, 'limit' => 20, 'total' => 3]
            ]
        ];

        for ($i = 0; $i < $iterations; $i++) {
            $code = new Standard_statusCode(200, $payload);
            $json = $code->toJson();
            json_decode($json, true);
        }

        $duration = microtime(true) - $start;

        return [
            'iterations' => $iterations,
            'duration_ms' => round($duration * 1000, 2),
            'operations_per_sec' => round($iterations / max(0.0001, $duration))
        ];
    }

    /**
     * Benchmark de gestion de la mémoire et garbage collection.
     */
    private function benchmarkMemory(int $iterations = 1000): array
    {
        $startMemory = memory_get_usage();
        $start = microtime(true);

        $tempArrays = [];
        for ($i = 0; $i < $iterations; $i++) {
            $tempArrays[] = array_fill(0, 100, 'benchmark_data_item_' . $i);
        }

        $peakMemory = memory_get_usage() - $startMemory;
        unset($tempArrays);

        $endMemory = memory_get_usage() - $startMemory;
        $duration = microtime(true) - $start;

        return [
            'allocated_kb' => round($peakMemory / 1024, 2),
            'retained_kb' => round($endMemory / 1024, 2),
            'duration_ms' => round($duration * 1000, 2)
        ];
    }

    /**
     * Sauvegarde le rapport de performance dans Test/Reports.
     */
    private function saveReport(array $results): void
    {
        $reportsDir = dirname(__DIR__) . '/Test/Reports';
        if (!is_dir($reportsDir)) {
            @mkdir($reportsDir, 0777, true);
        }

        file_put_contents($reportsDir . '/latest_perf.json', json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $historyFile = $reportsDir . '/history_perf.json';
        $history = [];
        if (file_exists($historyFile)) {
            $history = json_decode(file_get_contents($historyFile), true) ?: [];
        }

        $history[] = [
            'timestamp' => $results['timestamp'],
            'score' => $results['summary']['performance_score'],
            'total_duration_ms' => $results['summary']['total_duration_ms'],
            'db_query_time_ms' => $results['benchmarks']['database']['avg_query_time_ms'] ?? 0,
            'crypto_ops_sec' => $results['benchmarks']['crypto']['encryptions_per_sec'] ?? 0,
            'json_ops_sec' => $results['benchmarks']['json_status']['operations_per_sec'] ?? 0,
            'memory_mb' => $results['summary']['peak_memory_mb']
        ];

        if (count($history) > 30) {
            $history = array_slice($history, -30);
        }

        file_put_contents($historyFile, json_encode($history, JSON_PRETTY_PRINT));
    }
}
