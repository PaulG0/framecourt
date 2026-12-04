<?php

namespace Core;

use PDO;
use Exception;
use PDOException;

class DatabaseConnection
{
    /** @var array<string, PDO> Instances PDO actives */
    private static array $connections = [];

    /** @var array<string, array> Configurations enregistrées (lazy loading) */
    private static array $configs = [];

    /** @var string Connexion utilisée par défaut */
    private static string $defaultConnection = 'default';

    /**
     * Initialise la connexion principale (statique) et enregistre les bases secondaires (dynamiques).
     */
    public static function init(): void
    {
        // 1. Base principale (statique - ouverte immédiatement)
        self::registerConnection('default', [
            'type'     => $_ENV['DB_TYPE'] ?? 'mysql',
            'host'     => $_ENV['DB_HOST'] ?? 'db',
            'name'     => $_ENV['DB_NAME'] ?? '',
            'user'     => $_ENV['DB_USER'] ?? '',
            'pass'     => $_ENV['DB_PASS'] ?? '',
            'port'     => $_ENV['DB_PORT'] ?? null,
            'readOnly' => false,
        ]);
        self::getConnection('default');

        // 2. Base PostgreSQL données publiques /data (dynamique - ouverte uniquement si appelée)
        if (!empty($_ENV['DATA_DB_HOST'])) {
            self::registerConnection('data', [
                'type'     => $_ENV['DATA_DB_TYPE'] ?? 'pgsql',
                'host'     => $_ENV['DATA_DB_HOST'],
                'name'     => $_ENV['DATA_DB_NAME'] ?? '',
                'user'     => $_ENV['DATA_DB_USER'] ?? '',
                'pass'     => $_ENV['DATA_DB_PASS'] ?? '',
                'port'     => $_ENV['DATA_DB_PORT'] ?? '5432',
                'readOnly' => true, // Sécurité : interdit INSERT/UPDATE/DELETE via PHP sur la base publique
            ]);
        }
    }

    /**
     * Enregistre une configuration de BDD (prévue dans .env ou ajoutée dynamiquement à chaud).
     * La connexion physique ne sera ouverte qu'au premier appel (lazy loading).
     */
    public static function registerConnection(string $name, array $config): void
    {
        self::$configs[$name] = [
            'type'     => $config['type'] ?? 'mysql',
            'host'     => $config['host'] ?? 'localhost',
            'name'     => $config['name'] ?? '',
            'user'     => $config['user'] ?? '',
            'pass'     => $config['pass'] ?? '',
            'port'     => $config['port'] ?? null,
            'readOnly' => (bool)($config['readOnly'] ?? false),
        ];
    }

    /**
     * Permet de basculer temporairement la connexion par défaut (ex: pour tout un bloc de requêtes).
     */
    public static function setDefaultConnection(string $name): void
    {
        if (!isset(self::$configs[$name]) && !isset(self::$connections[$name])) {
            throw new Exception("Connexion inconnue : $name");
        }
        self::$defaultConnection = $name;
    }

    /**
     * Retourne l'instance PDO demandée (la crée dynamiquement si elle n'est pas encore ouverte).
     */
    public static function getConnection(?string $name = null): ?PDO
    {
        $name = $name ?? self::$defaultConnection;

        if (!isset(self::$connections[$name])) {
            if (!isset(self::$configs[$name])) {
                error_log("Database configuration [$name] not found.");
                return null;
            }
            self::connect($name, self::$configs[$name]);
        }

        return self::$connections[$name] ?? null;
    }

    public static function getPdo(?string $name = null): ?PDO
    {
        return self::getConnection($name);
    }

    /**
     * Établit une connexion PDO sécurisée.
     */
    private static function connect(string $name, array $config): void
    {
        try {
            $dbType = strtolower($config['type']);
            $host   = $config['host'];
            $dbName = $config['name'];
            $port   = $config['port'];

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // Protection native contre les injections SQL
                PDO::ATTR_STRINGIFY_FETCHES  => false, // Conserve les types natifs (int, float, bool)
                PDO::ATTR_TIMEOUT            => 5,     // Évite de bloquer Apache/PHP si un conteneur lag
            ];

            switch ($dbType) {
                case 'mysql':
                    $dsn = "mysql:host=$host;dbname=$dbName;charset=utf8mb4" . ($port ? ";port=$port" : "");
                    // Bloque l'exécution de requêtes multiples empilées (ex: "SELECT 1; DROP TABLE...")
                    $options[PDO::MYSQL_ATTR_MULTI_STATEMENTS] = false;
                    break;

                case 'pgsql':
                    $dsn = "pgsql:host=$host;dbname=$dbName" . ($port ? ";port=$port" : "");
                    break;

                case 'sqlite':
                    $dsn = "sqlite:$dbName";
                    break;

                default:
                    throw new Exception("Unsupported database type: $dbType");
            }

            $pdo = new PDO($dsn, $config['user'], $config['pass'], $options);

            // Force l'encodage UTF-8 et le mode lecture seule au niveau session SGBD si activé
            if ($dbType === 'pgsql') {
                $pdo->exec("SET NAMES 'UTF8'");
                if ($config['readOnly']) {
                    $pdo->exec("SET SESSION CHARACTERISTICS AS TRANSACTION READ ONLY");
                }
            }

            self::$connections[$name] = $pdo;
        } catch (PDOException $e) {
            error_log("Database connection [$name] failed: " . $e->getMessage());
            // Sur la base principale, arrêt critique ; sur une base secondaire, exception capturable
            if ($name === 'default') {
                die("Erreur interne : Impossible de se connecter à la base de données.");
            }
            throw new Exception("Connexion secondaire [$name] indisponible.");
        }
    }

    /**
     * Vérifie qu'un identifiant SQL (nom de table ou de colonne) ne contient aucun caractère dangereux.
     * Empêche les injections SQL dans les méthodes dynamiques (insert, update, selectOne...).
     */
    private static function sanitizeIdentifier(string $identifier): string
    {
        // Autorise uniquement lettres, chiffres, underscore et point (ex: schema.table)
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*(\.[a-zA-Z_][a-zA-Z0-9_]*)?$/', $identifier)) {
            throw new Exception("Identifiant SQL invalide détecté : " . $identifier);
        }
        return $identifier;
    }

    /**
     * Exécute une requête SQL préparée (compatible SELECT, WITH/CTE, INSERT, UPDATE, DELETE).
     *
     * @param string      $sql        Requête SQL avec marqueurs (:param ou ?)
     * @param array       $params     Paramètres liés
     * @param string      $type       Mode de retour : 'fetchAll', 'fetch', 'first', 'count', 'rowCount'
     * @param string|null $connection Nom de la connexion ('default', 'data', ou autre). Null = défaut.
     */
    public static function executeQuery(string $sql, array $params = [], string $type = 'fetchAll', ?string $connection = null)
    {
        $connName = $connection ?? self::$defaultConnection;
        $pdo = self::getConnection($connName);

        if (!$pdo) {
            return false;
        }

        try {
            $trimmedSql = ltrim($sql);
            $queryType  = strtolower((string)strtok($trimmedSql, " \t\r\n("));

            // Protection applicative supplémentaire si la base est marquée en lecture seule
            $isReadOnly = self::$configs[$connName]['readOnly'] ?? false;
            if ($isReadOnly && !in_array($queryType, ['select', 'with', 'explain', 'show'], true)) {
                error_log("Security warning: Write query blocked on read-only connection [$connName]");
                return false;
            }

            $stmt = $pdo->prepare($sql);

            foreach ($params as $key => $value) {
                // Gestion automatique des paramètres positionnels (? -> index 1-based) et nommés (:nom)
                $paramKey = is_int($key) ? $key + 1 : $key;

                if (is_array($value) && count($value) === 2) {
                    $stmt->bindValue($paramKey, $value[0], $value[1]);
                } elseif (is_array($value) && count($value) === 3) {
                    $stmt->bindValue($paramKey, $value[0], $value[1], $value[2]);
                } elseif (is_int($value)) {
                    $stmt->bindValue($paramKey, $value, PDO::PARAM_INT);
                } elseif (is_bool($value)) {
                    $stmt->bindValue($paramKey, $value, PDO::PARAM_BOOL);
                } elseif (is_null($value)) {
                    $stmt->bindValue($paramKey, null, PDO::PARAM_NULL);
                } else {
                    $stmt->bindValue($paramKey, (string)$value, PDO::PARAM_STR);
                }
            }

            $stmt->execute();

            if ($queryType === 'select' || $queryType === 'with') {
                return match ($type) {
                    'fetch', 'first'    => $stmt->fetch(PDO::FETCH_ASSOC),
                    'count', 'rowCount' => $stmt->rowCount(),
                    default             => $stmt->fetchAll(PDO::FETCH_ASSOC),
                };
            }

            if (in_array($queryType, ['insert', 'update', 'delete'], true)) {
                return $stmt->rowCount() > 0;
            }

            return $stmt;
        } catch (PDOException $e) {
            error_log("Query failed on [$connName]: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Insère une ligne dans une table (identifiants vérifiés).
     */
    public static function insert(string $table, array $data, ?string $connection = null)
    {
        if (empty($data)) {
            return false;
        }

        $safeTable   = self::sanitizeIdentifier($table);
        $safeColumns = array_map([self::class, 'sanitizeIdentifier'], array_keys($data));

        $columns      = implode(', ', $safeColumns);
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $sql          = "INSERT INTO $safeTable ($columns) VALUES ($placeholders)";

        return self::executeQuery($sql, array_values($data), 'fetchAll', $connection);
    }

    /**
     * Met à jour des lignes selon une condition préparée.
     */
    public static function update(string $table, array $data, string $condition, array $params = [], ?string $connection = null)
    {
        if (empty($data) || trim($condition) === '') {
            return false;
        }

        $safeTable = self::sanitizeIdentifier($table);
        $setParts  = [];
        foreach (array_keys($data) as $col) {
            $safeCol    = self::sanitizeIdentifier($col);
            $setParts[] = "$safeCol = ?";
        }

        $setClause    = implode(', ', $setParts);
        $sql          = "UPDATE $safeTable SET $setClause WHERE $condition";
        $mergedParams = array_merge(array_values($data), $params);

        return self::executeQuery($sql, $mergedParams, 'fetchAll', $connection);
    }

    /**
     * Supprime des lignes selon une condition préparée (interdit DELETE sans WHERE).
     */
    public static function delete(string $table, string $condition, array $params = [], ?string $connection = null)
    {
        if (trim($condition) === '') {
            throw new Exception("DELETE sans condition WHERE interdit par sécurité.");
        }

        $safeTable = self::sanitizeIdentifier($table);
        $sql       = "DELETE FROM $safeTable WHERE $condition";

        return self::executeQuery($sql, $params, 'fetchAll', $connection);
    }

    /**
     * Sélectionne toutes les lignes d'une table.
     */
    public static function selectAll(string $table, ?string $connection = null)
    {
        $safeTable = self::sanitizeIdentifier($table);
        return self::executeQuery("SELECT * FROM $safeTable", [], 'fetchAll', $connection);
    }

    /**
     * Sélectionne une seule ligne correspondant à la condition.
     */
    public static function selectOne(string $table, string $condition, array $params = [], ?string $connection = null)
    {
        $safeTable = self::sanitizeIdentifier($table);
        $result    = self::executeQuery("SELECT * FROM $safeTable WHERE $condition LIMIT 1", $params, 'fetch', $connection);
        return $result ?: null;
    }

    /**
     * Compte le nombre de lignes correspondant à la condition.
     */
    public static function count(string $table, string $condition = '', array $params = [], ?string $connection = null): int
    {
        $safeTable = self::sanitizeIdentifier($table);
        $sql       = "SELECT COUNT(*) AS count FROM $safeTable";
        if (!empty($condition)) {
            $sql .= " WHERE $condition";
        }

        $result = self::executeQuery($sql, $params, 'fetch', $connection);
        return intval($result['count'] ?? 0);
    }

    /**
     * Exécute un bloc de requêtes dans une transaction sécurisée (commit ou rollback auto).
     */
    public static function transaction(callable $callback, ?string $connection = null)
    {
        $pdo = self::getConnection($connection);
        if (!$pdo) {
            return false;
        }

        try {
            $pdo->beginTransaction();
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Transaction failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère le dernier ID inséré (compatible MySQL et PostgreSQL via $sequenceName).
     */
    public static function getLastInsertId(?string $connection = null, ?string $sequenceName = null)
    {
        $pdo = self::getConnection($connection);
        return $pdo ? $pdo->lastInsertId($sequenceName) : null;
    }

    /**
     * Ferme une connexion spécifique ou toutes les connexions actives.
     */
    public static function closeConnection(?string $connection = null): void
    {
        if ($connection === null) {
            self::$connections = [];
        } else {
            unset(self::$connections[$connection]);
        }
    }
}