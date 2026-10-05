<?php

namespace Module_DevMode;

class DevLogger
{
    private static ?float $startTime = null;
    private static ?int $startMemory = null;

    public static function startBenchmark(): void
    {
        self::$startTime = microtime(true);
        self::$startMemory = memory_get_usage();
    }

    public static function endBenchmark(string $route, int $queriesCount = 0): void
    {
        if (self::$startTime === null) {
            return;
        }

        $executionTime = (microtime(true) - self::$startTime) * 1000;
        $memoryUsage = memory_get_usage() - self::$startMemory;

        DevMode_Request::savePerfMetric($route, round($executionTime, 2), max(0, $memoryUsage), $queriesCount);
    }

    public static function log(string $level, string $category, string $message, ?array $context = null): void
    {
        DevMode_Request::addLog($level, $category, $message, $context);
    }
}