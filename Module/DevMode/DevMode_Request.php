<?php

namespace Module_DevMode;

use PDO;
use Exception;
use Core\DatabaseConnection;

class DevMode_Request
{
    /**
     * Récupère la liste des logs filtrés depuis DevMode__logs
     */
    public static function getLogs(int $limit = 50, string $level = ''): array
    {
        $sql = "SELECT 
                    Id_DevMode__logs AS id,
                    level,
                    category,
                    message,
                    context,
                    DATE_FORMAT(created_at, '%d/%m/%Y %H:%i:%s') AS date_formatted,
                    created_at
                FROM DevMode__logs";

        $params = [];

        if (!empty($level)) {
            $sql .= " WHERE level = :level";
            $params[':level'] = [$level, PDO::PARAM_STR];
        }

        $sql .= " ORDER BY created_at DESC LIMIT :limit";
        $params[':limit'] = [$limit, PDO::PARAM_INT];

        $result = DatabaseConnection::executeQuery($sql, $params, 'fetchAll');
        return $result ?: [];
    }

    /**
     * Enregistre une entrée de log système dans DevMode__logs
     */
    public static function addLog(string $level, string $category, string $message, ?array $context = null): bool
    {
        $sql = "INSERT INTO DevMode__logs (level, category, message, context, created_at)
                VALUES (:level, :category, :message, :context, NOW())";

        $params = [
            ':level'    => [$level, PDO::PARAM_STR],
            ':category' => [$category, PDO::PARAM_STR],
            ':message'  => [$message, PDO::PARAM_STR],
            ':context'  => [$context ? json_encode($context) : null, $context ? PDO::PARAM_STR : PDO::PARAM_NULL]
        ];

        return (bool) DatabaseConnection::executeQuery($sql, $params);
    }

    /**
     * Récupère les métriques de performance enregistrées dans DevMode__perf_metrics
     */
    public static function getPerfMetrics(int $limit = 20): array
    {
        $sql = "SELECT 
                    Id_DevMode__perf_metrics AS id,
                    route,
                    execution_time_ms,
                    memory_usage_bytes,
                    queries_count,
                    DATE_FORMAT(created_at, '%d/%m/%Y %H:%i:%s') AS date_formatted,
                    created_at
                FROM DevMode__perf_metrics
                ORDER BY created_at DESC 
                LIMIT :limit";

        $params = [
            ':limit' => [$limit, PDO::PARAM_INT]
        ];

        $result = DatabaseConnection::executeQuery($sql, $params, 'fetchAll');
        return $result ?: [];
    }

    /**
     * Enregistre un point de mesure de performance HTTP
     */
    public static function savePerfMetric(string $route, float $executionTimeMs, int $memoryUsageBytes, int $queriesCount = 0): bool
    {
        $sql = "INSERT INTO DevMode__perf_metrics (route, execution_time_ms, memory_usage_bytes, queries_count, created_at)
                VALUES (:route, :execution_time, :memory_usage, :queries_count, NOW())";

        $params = [
            ':route'          => [$route, PDO::PARAM_STR],
            ':execution_time' => [$executionTimeMs, PDO::PARAM_STR],
            ':memory_usage'   => [$memoryUsageBytes, PDO::PARAM_INT],
            ':queries_count'  => [$queriesCount, PDO::PARAM_INT]
        ];

        return (bool) DatabaseConnection::executeQuery($sql, $params);
    }

    /**
     * Calcule la moyenne du temps d'exécution et de l'allocation mémoire
     */
    public static function getPerfStats(): array
    {
        $sql = "SELECT 
                    ROUND(AVG(execution_time_ms), 2) AS avg_execution_time,
                    ROUND(AVG(memory_usage_bytes), 0) AS avg_memory_usage,
                    COUNT(*) AS total_samples
                FROM DevMode__perf_metrics";

        $result = DatabaseConnection::executeQuery($sql, [], 'fetch');
        return $result ?: [
            'avg_execution_time' => 0,
            'avg_memory_usage'   => 0,
            'total_samples'      => 0
        ];
    }

    /**
     * Réinitialise totalement les données de suivi (Logs & Métriques)
     */
    public static function truncateLogsAndMetrics(): void
    {
        $sqlLogs = "TRUNCATE TABLE DevMode__logs";
        $sqlPerf = "TRUNCATE TABLE DevMode__perf_metrics";

        DatabaseConnection::executeQuery($sqlLogs);
        DatabaseConnection::executeQuery($sqlPerf);
    }

    /**
     * Vérifie le niveau de privilège de l'utilisateur sur le module DevMode
     */
    public static function getUserDevModePermission(int $userId): int
    {
        $sql = "SELECT COALESCE(MAX(level), 0) AS max_perm
                FROM (
                    SELECT level FROM Users__usermoduleperm 
                    WHERE Id_users = :userId1 AND Id_moduleProject = 3
                    UNION
                    SELECT ugp.level 
                    FROM Users__groupmoduleperm ugp
                    INNER JOIN Users__userMember um ON um.Id_user_groupe = ugp.Id_user_groupe
                    WHERE um.Id_users = :userId2 AND ugp.Id_moduleProject = 3
                ) user_permissions";

        $params = [
            ':userId1' => [$userId, PDO::PARAM_INT],
            ':userId2' => [$userId, PDO::PARAM_INT]
        ];

        $result = DatabaseConnection::executeQuery($sql, $params, 'fetch');
        return (int) ($result['max_perm'] ?? 0);
    }
}