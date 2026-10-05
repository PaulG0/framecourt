<?php

namespace Test;

use Exception;

/**
 * Classe de base TestCase pour tous les tests unitaires du projet Framecourt.
 * Fournit un ensemble complet d'assertions et de métriques d'exécution.
 */
abstract class TestCase
{
    protected int $assertionCount = 0;
    protected array $errors = [];
    protected float $startTime = 0;
    protected float $endTime = 0;
    protected int $startMemory = 0;
    protected int $endMemory = 0;

    /**
     * Exécuté avant chaque test.
     */
    protected function setUp(): void
    {
    }

    /**
     * Exécuté après chaque test.
     */
    protected function tearDown(): void
    {
    }

    /**
     * Exécute une méthode de test spécifique et retourne les résultats.
     */
    public function runTest(string $method): array
    {
        $this->assertionCount = 0;
        $this->errors = [];
        $status = 'PASSED';
        $errorMessage = null;
        $errorTrace = null;

        $this->setUp();

        $this->startMemory = memory_get_usage();
        $this->startTime = microtime(true);

        try {
            $this->$method();
        } catch (TestAssertionException $e) {
            $status = 'FAILED';
            $errorMessage = $e->getMessage();
            $errorTrace = $e->getTraceAsString();
        } catch (Exception $e) {
            $status = 'ERROR';
            $errorMessage = $e->getMessage();
            $errorTrace = $e->getTraceAsString();
        } catch (\Throwable $e) {
            $status = 'ERROR';
            $errorMessage = $e->getMessage();
            $errorTrace = $e->getTraceAsString();
        }

        $this->endTime = microtime(true);
        $this->endMemory = memory_get_usage();

        $this->tearDown();

        $durationMs = round(($this->endTime - $this->startTime) * 1000, 3);
        $memoryBytes = max(0, $this->endMemory - $this->startMemory);

        return [
            'method' => $method,
            'status' => $status,
            'assertions' => $this->assertionCount,
            'duration_ms' => $durationMs,
            'memory_bytes' => $memoryBytes,
            'error' => $errorMessage,
            'trace' => $errorTrace
        ];
    }

    // ==========================================
    // ASSERTIONS
    // ==========================================

    protected function assertTrue($condition, string $message = 'Condition attendue: TRUE'): void
    {
        $this->assertionCount++;
        if ($condition !== true) {
            throw new TestAssertionException($message . ' (Obtenu: ' . var_export($condition, true) . ')');
        }
    }

    protected function assertFalse($condition, string $message = 'Condition attendue: FALSE'): void
    {
        $this->assertionCount++;
        if ($condition !== false) {
            throw new TestAssertionException($message . ' (Obtenu: ' . var_export($condition, true) . ')');
        }
    }

    protected function assertEquals($expected, $actual, string $message = ''): void
    {
        $this->assertionCount++;
        if ($expected != $actual) {
            $msg = $message ? $message . ' - ' : '';
            throw new TestAssertionException($msg . 'Attendu: ' . var_export($expected, true) . ', Reçu: ' . var_export($actual, true));
        }
    }

    protected function assertSame($expected, $actual, string $message = ''): void
    {
        $this->assertionCount++;
        if ($expected !== $actual) {
            $msg = $message ? $message . ' - ' : '';
            throw new TestAssertionException($msg . 'Attendu strictement identique: ' . var_export($expected, true) . ', Reçu: ' . var_export($actual, true));
        }
    }

    protected function assertNotEquals($expected, $actual, string $message = ''): void
    {
        $this->assertionCount++;
        if ($expected == $actual) {
            $msg = $message ? $message . ' - ' : '';
            throw new TestAssertionException($msg . 'Valeurs inattendues identiques: ' . var_export($actual, true));
        }
    }

    protected function assertNull($actual, string $message = 'Valeur attendue: NULL'): void
    {
        $this->assertionCount++;
        if ($actual !== null) {
            throw new TestAssertionException($message . ' (Obtenu: ' . var_export($actual, true) . ')');
        }
    }

    protected function assertNotNull($actual, string $message = 'Valeur inattendue: NULL'): void
    {
        $this->assertionCount++;
        if ($actual === null) {
            throw new TestAssertionException($message);
        }
    }

    protected function assertCount(int $expectedCount, $array, string $message = ''): void
    {
        $this->assertionCount++;
        $actualCount = is_countable($array) ? count($array) : 0;
        if ($actualCount !== $expectedCount) {
            $msg = $message ? $message . ' - ' : '';
            throw new TestAssertionException($msg . "Taille attendue: $expectedCount, Obtenue: $actualCount");
        }
    }

    protected function assertArrayHasKey($key, array $array, string $message = ''): void
    {
        $this->assertionCount++;
        if (!array_key_exists($key, $array)) {
            $msg = $message ? $message . ' - ' : '';
            throw new TestAssertionException($msg . "Clé absente du tableau: '$key'");
        }
    }

    protected function assertStringContains(string $needle, string $haystack, string $message = ''): void
    {
        $this->assertionCount++;
        if (strpos($haystack, $needle) === false) {
            $msg = $message ? $message . ' - ' : '';
            throw new TestAssertionException($msg . "La chaîne ne contient pas '$needle'");
        }
    }

    protected function assertMatchesRegularExpression(string $pattern, string $string, string $message = ''): void
    {
        $this->assertionCount++;
        if (!preg_match($pattern, $string)) {
            $msg = $message ? $message . ' - ' : '';
            throw new TestAssertionException($msg . "La chaîne '$string' ne correspond pas au motif '$pattern'");
        }
    }

    protected function assertInstanceOf(string $expectedClass, $object, string $message = ''): void
    {
        $this->assertionCount++;
        if (!($object instanceof $expectedClass)) {
            $type = is_object($object) ? get_class($object) : gettype($object);
            $msg = $message ? $message . ' - ' : '';
            throw new TestAssertionException($msg . "Instance attendue de '$expectedClass', obtenu: '$type'");
        }
    }

    protected function assertGreaterThan($expected, $actual, string $message = ''): void
    {
        $this->assertionCount++;
        if (!($actual > $expected)) {
            $msg = $message ? $message . ' - ' : '';
            throw new TestAssertionException($msg . "Valeur $actual non supérieure à $expected");
        }
    }

    protected function assertLessThan($expected, $actual, string $message = ''): void
    {
        $this->assertionCount++;
        if (!($actual < $expected)) {
            $msg = $message ? $message . ' - ' : '';
            throw new TestAssertionException($msg . "Valeur $actual non inférieure à $expected");
        }
    }
}

/**
 * Exception spécifique levée lors d'un échec d'assertion.
 */
class TestAssertionException extends Exception
{
}
