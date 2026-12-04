<?php

namespace Module_Data;

use PDO;
use Throwable;
use ReflectionClass;
use Core\DatabaseConnection;

class Data_Request
{
    /**
     * Récupère toutes les connexions enregistrées dans DatabaseConnection::$configs.
     */
    public static function getConfiguredConnections(): array
    {
        try {
            $ref = new ReflectionClass(DatabaseConnection::class);
            if ($ref->hasProperty('configs')) {
                $prop = $ref->getProperty('configs');
                $prop->setAccessible(true);
                $configs = $prop->getValue();
                if (is_array($configs) && !empty($configs)) {
                    return $configs;
                }
            }
        } catch (Throwable $e) {
            error_log('Reflection error on DatabaseConnection: ' . $e->getMessage());
        }

        return [];
    }

    /**
     * Inspecte chaque serveur enregistré dans DatabaseConnection (default, data, et futurs serveurs).
     */
    public static function getServersOverview(): array
    {
        $configs = self::getConfiguredConnections();
        $servers = [];

        foreach ($configs as $connName => $cfg) {
            $type     = strtolower($cfg['type'] ?? 'mysql');
            $host     = $cfg['host'] ?? '';
            $dbName   = $cfg['name'] ?? '';
            $port     = $cfg['port'] ?? '';
            $readOnly = (bool)($cfg['readOnly'] ?? false);

            try {
                $pdo = DatabaseConnection::getConnection($connName);
                if (!$pdo) {
                    $servers[] = [
                        'connection'  => $connName,
                        'status'      => 'offline',
                        'error'       => 'Instance PDO non initialisée',
                        'type'        => $type,
                        'host'        => $host,
                        'port'        => $port,
                        'database'    => $dbName,
                        'read_only'   => $readOnly,
                        'version'     => null,
                        'size_bytes'  => 0,
                        'table_count' => 0,
                        'total_rows'  => 0,
                        'tables'      => [],
                    ];
                    continue;
                }

                if ($type === 'mysql') {
                    $servers[] = self::inspectMysqlServer($connName, $cfg);
                } elseif ($type === 'pgsql') {
                    $servers[] = self::inspectPostgresServer($connName, $cfg);
                } else {
                    $servers[] = [
                        'connection'  => $connName,
                        'status'      => 'online',
                        'type'        => $type,
                        'host'        => $host,
                        'port'        => $port,
                        'database'    => $dbName,
                        'read_only'   => $readOnly,
                        'version'     => $pdo->getAttribute(PDO::ATTR_SERVER_VERSION),
                        'size_bytes'  => 0,
                        'table_count' => 0,
                        'total_rows'  => 0,
                        'tables'      => [],
                    ];
                }
            } catch (Throwable $e) {
                $servers[] = [
                    'connection'  => $connName,
                    'status'      => 'offline',
                    'error'       => $e->getMessage(),
                    'type'        => $type,
                    'host'        => $host,
                    'port'        => $port,
                    'database'    => $dbName,
                    'read_only'   => $readOnly,
                    'version'     => null,
                    'size_bytes'  => 0,
                    'table_count' => 0,
                    'total_rows'  => 0,
                    'tables'      => [],
                ];
            }
        }

        return $servers;
    }

    private static function inspectMysqlServer(string $connName, array $cfg): array
    {
        $dbName   = $cfg['name'] ?? '';
        $versionR = DatabaseConnection::executeQuery('SELECT VERSION() AS version', [], 'fetch', $connName);

        $tablesSql = 'SELECT 
                        TABLE_NAME AS table_name,
                        ENGINE AS engine,
                        COALESCE(TABLE_ROWS, 0) AS row_count,
                        COALESCE(DATA_LENGTH, 0) AS data_bytes,
                        COALESCE(INDEX_LENGTH, 0) AS index_bytes,
                        COALESCE(DATA_LENGTH + INDEX_LENGTH, 0) AS total_bytes
                      FROM information_schema.TABLES
                      WHERE TABLE_SCHEMA = :db
                      ORDER BY total_bytes DESC, TABLE_NAME ASC';

        $tables = DatabaseConnection::executeQuery($tablesSql, [':db' => [$dbName, PDO::PARAM_STR]], 'fetchAll', $connName) ?: [];

        $totalBytes = 0;
        $totalRows  = 0;
        foreach ($tables as &$t) {
            $t['row_count']   = (int)$t['row_count'];
            $t['data_bytes']  = (int)$t['data_bytes'];
            $t['index_bytes'] = (int)$t['index_bytes'];
            $t['total_bytes'] = (int)$t['total_bytes'];
            $totalBytes += $t['total_bytes'];
            $totalRows  += $t['row_count'];
        }
        unset($t);

        return [
            'connection'  => $connName,
            'status'      => 'online',
            'type'        => 'mysql',
            'host'        => $cfg['host'] ?? '',
            'port'        => $cfg['port'] ?? '3306',
            'database'    => $dbName,
            'read_only'   => (bool)($cfg['readOnly'] ?? false),
            'version'     => $versionR['version'] ?? 'MySQL',
            'size_bytes'  => $totalBytes,
            'table_count' => count($tables),
            'total_rows'  => $totalRows,
            'tables'      => $tables,
        ];
    }

    private static function inspectPostgresServer(string $connName, array $cfg): array
    {
        $dbName     = $cfg['name'] ?? '';
        $versionR   = DatabaseConnection::executeQuery('SELECT version() AS version', [], 'fetch', $connName);
        $dbSizeR    = DatabaseConnection::executeQuery('SELECT pg_database_size(current_database()) AS size_bytes', [], 'fetch', $connName);
        $extensions = DatabaseConnection::executeQuery("SELECT extname, extversion FROM pg_extension WHERE extname IN ('postgis', 'pg_trgm')", [], 'fetchAll', $connName) ?: [];

        $tablesSql = "SELECT 
                        c.relname AS table_name,
                        n.nspname AS engine,
                        GREATEST(c.reltuples::bigint, 0) AS row_count,
                        pg_relation_size(c.oid) AS data_bytes,
                        pg_indexes_size(c.oid) AS index_bytes,
                        pg_total_relation_size(c.oid) AS total_bytes
                      FROM pg_class c
                      JOIN pg_namespace n ON n.oid = c.relnamespace
                      WHERE c.relkind IN ('r', 'p')
                        AND n.nspname NOT IN ('pg_catalog', 'information_schema')
                        AND c.relname NOT IN ('spatial_ref_sys')
                      ORDER BY total_bytes DESC, c.relname ASC";

        $tables = DatabaseConnection::executeQuery($tablesSql, [], 'fetchAll', $connName) ?: [];

        $totalRows = 0;
        foreach ($tables as &$t) {
            $t['row_count']   = (int)$t['row_count'];
            $t['data_bytes']  = (int)$t['data_bytes'];
            $t['index_bytes'] = (int)$t['index_bytes'];
            $t['total_bytes'] = (int)$t['total_bytes'];
            $totalRows += $t['row_count'];
        }
        unset($t);

        $rawVersion   = $versionR['version'] ?? 'PostgreSQL';
        $shortVersion = explode(',', $rawVersion)[0];

        return [
            'connection'  => $connName,
            'status'      => 'online',
            'type'        => 'pgsql',
            'host'        => $cfg['host'] ?? '',
            'port'        => $cfg['port'] ?? '5432',
            'database'    => $dbName,
            'read_only'   => (bool)($cfg['readOnly'] ?? false),
            'version'     => $shortVersion,
            'extensions'  => $extensions,
            'size_bytes'  => (int)($dbSizeR['size_bytes'] ?? 0),
            'table_count' => count($tables),
            'total_rows'  => $totalRows,
            'tables'      => $tables,
        ];
    }
}