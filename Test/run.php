<?php

// CLI Test Runner for Framecourt
define('BASE_DIR', dirname(__DIR__) . '/');

require_once BASE_DIR . 'config.php';
require_once BASE_DIR . 'Test/TestRunner.php';
require_once BASE_DIR . 'Test/PerformanceRunner.php';

echo "\n=======================================================\n";
echo "           FRAMECOURT - TEST & PERF RUNNER             \n";
echo "=======================================================\n\n";

$testRunner = new \Test\TestRunner();
$results = $testRunner->runAll();

echo sprintf("Suites exécutées : %d\n", $results['total_suites']);
echo sprintf("Tests totaux     : %d\n", $results['total_tests']);
echo sprintf("Succès [PASSED]  : %d\n", $results['passed']);
echo sprintf("Échecs [FAILED]  : %d\n", $results['failed']);
echo sprintf("Erreurs [ERROR]  : %d\n", $results['errors']);
echo sprintf("Assertions       : %d\n", $results['total_assertions']);
echo sprintf("Durée totale     : %s ms\n", $results['duration_ms']);
echo sprintf("Pic mémoire      : %s KB\n\n", $results['peak_memory_kb']);

foreach ($results['suites'] as $suite) {
    $statusSymbol = ($suite['failed'] === 0 && $suite['errors'] === 0) ? '✔' : '✖';
    echo sprintf("[%s] %s (%d tests, %d ms)\n", $statusSymbol, $suite['class'], $suite['total_tests'], $suite['duration_ms']);
    foreach ($suite['tests'] as $test) {
        $icon = $test['status'] === 'PASSED' ? '  ✔' : '  ✖';
        echo sprintf("%s %s (%s ms, %d assertions)\n", $icon, $test['method'], $test['duration_ms'], $test['assertions']);
        if ($test['error']) {
            echo sprintf("     Erreur: %s\n", $test['error']);
        }
    }
    echo "\n";
}

echo "Lancement des Benchmarks de Performance...\n";
$perfRunner = new \Test\PerformanceRunner();
$perf = $perfRunner->runAll();

echo sprintf("Score Global Performance : %d/100 [%s]\n", $perf['summary']['performance_score'], $perf['summary']['status']);
echo sprintf("Durée Benchmark Total    : %s ms\n", $perf['summary']['total_duration_ms']);
echo sprintf("Débit Chiffrement/sec    : %d ops/sec\n", $perf['benchmarks']['crypto']['encryptions_per_sec'] ?? 0);
echo sprintf("Latence Moyenne BDD      : %s ms\n", $perf['benchmarks']['database']['avg_query_time_ms'] ?? 0);
echo sprintf("Rapports enregistrés dans Test/Reports/\n\n");
