<?php

namespace Test;

use DirectoryIterator;
use ReflectionClass;
use ReflectionMethod;

require_once __DIR__ . '/TestCase.php';

class TestRunner
{
    private string $testDir;
    private array $results = [];
    private float $startTime = 0;
    private float $endTime = 0;

    public function __construct(?string $testDir = null)
    {
        $this->testDir = $testDir ?? __DIR__;
    }

    /**
     * Lance tous les tests découverts dans le répertoire de tests.
     */
    public function runAll(): array
    {
        $this->startTime = microtime(true);
        $testFiles = $this->discoverTestFiles($this->testDir);

        $suiteResults = [
            'total_suites' => 0,
            'total_tests' => 0,
            'passed' => 0,
            'failed' => 0,
            'errors' => 0,
            'total_assertions' => 0,
            'duration_ms' => 0,
            'peak_memory_kb' => 0,
            'suites' => []
        ];

        foreach ($testFiles as $file) {
            require_once $file;
            $classes = $this->getClassesInFile($file);

            foreach ($classes as $className) {
                if (is_subclass_of($className, TestCase::class)) {
                    $suiteResults['total_suites']++;
                    $suiteData = $this->runSuite($className, $file);
                    
                    $suiteResults['total_tests'] += $suiteData['total_tests'];
                    $suiteResults['passed'] += $suiteData['passed'];
                    $suiteResults['failed'] += $suiteData['failed'];
                    $suiteResults['errors'] += $suiteData['errors'];
                    $suiteResults['total_assertions'] += $suiteData['total_assertions'];
                    $suiteResults['suites'][] = $suiteData;
                }
            }
        }

        $this->endTime = microtime(true);
        $suiteResults['duration_ms'] = round(($this->endTime - $this->startTime) * 1000, 3);
        $suiteResults['peak_memory_kb'] = round(memory_get_peak_usage() / 1024, 2);
        $suiteResults['timestamp'] = date('Y-m-d H:i:s');

        $this->saveReport($suiteResults);

        return $suiteResults;
    }

    /**
     * Exécute une suite de tests spécifique.
     */
    public function runSuite(string $className, string $filePath): array
    {
        $reflection = new ReflectionClass($className);
        $methods = $reflection->getMethods(ReflectionMethod::IS_PUBLIC);

        $suite = [
            'class' => $className,
            'file' => str_replace('\\', '/', str_replace(dirname(__DIR__) . DIRECTORY_SEPARATOR, '', $filePath)),
            'category' => $this->detectCategory($filePath),
            'total_tests' => 0,
            'passed' => 0,
            'failed' => 0,
            'errors' => 0,
            'total_assertions' => 0,
            'duration_ms' => 0,
            'tests' => []
        ];

        $suiteStart = microtime(true);

        foreach ($methods as $method) {
            if (strpos($method->name, 'test') === 0) {
                $suite['total_tests']++;
                $instance = new $className();
                $testResult = $instance->runTest($method->name);

                $suite['total_assertions'] += $testResult['assertions'];

                if ($testResult['status'] === 'PASSED') {
                    $suite['passed']++;
                } elseif ($testResult['status'] === 'FAILED') {
                    $suite['failed']++;
                } else {
                    $suite['errors']++;
                }

                $suite['tests'][] = $testResult;
            }
        }

        $suite['duration_ms'] = round((microtime(true) - $suiteStart) * 1000, 3);

        return $suite;
    }

    /**
     * Détecte la catégorie de test basée sur le sous-dossier (ex: Core, Module, Standard).
     */
    private function detectCategory(string $filePath): string
    {
        $normalized = str_replace('\\', '/', $filePath);
        if (strpos($normalized, '/Test/Core/') !== false) return 'Core';
        if (strpos($normalized, '/Test/Module/') !== false) return 'Module';
        if (strpos($normalized, '/Test/Standard/') !== false) return 'Standard';
        return 'General';
    }

    /**
     * Recherche récursivement tous les fichiers *Test.php.
     */
    private function discoverTestFiles(string $dir): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir));

        foreach ($iterator as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), 'Test.php')) {
                $files[] = $file->getPathname();
            }
        }

        sort($files);
        return $files;
    }

    /**
     * Récupère le nom complet de la classe définie dans un fichier PHP.
     */
    private function getClassesInFile(string $file): array
    {
        $content = file_get_contents($file);
        $tokens = token_get_all($content);
        $classes = [];
        $namespace = '';

        for ($i = 0; $i < count($tokens); $i++) {
            if ($tokens[$i][0] === T_NAMESPACE) {
                $namespace = '';
                $i += 2;
                while (isset($tokens[$i]) && is_array($tokens[$i]) && in_array($tokens[$i][0], [T_STRING, T_NAME_QUALIFIED, T_NS_SEPARATOR])) {
                    $namespace .= $tokens[$i][1];
                    $i++;
                }
            }

            if ($tokens[$i][0] === T_CLASS) {
                if (isset($tokens[$i - 2]) && $tokens[$i - 2][0] === T_ABSTRACT) {
                    continue;
                }
                $className = $tokens[$i + 2][1] ?? null;
                if ($className) {
                    $classes[] = $namespace ? $namespace . '\\' . $className : $className;
                }
            }
        }

        return $classes;
    }

    /**
     * Sauvegarde le rapport au format JSON dans Test/Reports.
     */
    private function saveReport(array $results): void
    {
        $reportsDir = dirname(__DIR__) . '/Test/Reports';
        if (!is_dir($reportsDir)) {
            @mkdir($reportsDir, 0777, true);
        }

        // Sauvegarder le dernier rapport
        file_put_contents($reportsDir . '/latest_tests.json', json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        // Sauvegarder dans l'historique
        $historyFile = $reportsDir . '/history_tests.json';
        $history = [];
        if (file_exists($historyFile)) {
            $history = json_decode(file_get_contents($historyFile), true) ?: [];
        }

        // Garder les 30 derniers runs
        $history[] = [
            'timestamp' => $results['timestamp'],
            'total_tests' => $results['total_tests'],
            'passed' => $results['passed'],
            'failed' => $results['failed'],
            'errors' => $results['errors'],
            'duration_ms' => $results['duration_ms']
        ];

        if (count($history) > 30) {
            $history = array_slice($history, -30);
        }

        file_put_contents($historyFile, json_encode($history, JSON_PRETTY_PRINT));
    }
}
