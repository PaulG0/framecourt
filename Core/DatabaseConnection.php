<?php

namespace Core;

use PDO;
use Exception;
use PDOException;

class DatabaseConnection
{
    private static $pdo; // Propriété statique pour stocker l'instance PDO

    /**
     * Initialise la connexion à la base de données en utilisant les paramètres spécifiés.
     */
    public static function init()
    {
        self::connect(
            $_ENV['DB_TYPE'],
            $_ENV['DB_HOST'],
            $_ENV['DB_NAME'],
            $_ENV['DB_USER'],
            $_ENV['DB_PASS'],
            $_ENV['DB_PORT']
        );
    }

    /**
     * Établit une connexion à la base de données en fonction des paramètres fournis.
     * @param string $dbType Le type de base de données (mysql, pgsql, sqlite).
     * @param string $host L'hôte de la base de données.
     * @param string $dbName Le nom de la base de données.
     * @param string $username Le nom d'utilisateur de la base de données.
     * @param string $password Le mot de passe de la base de données.
     * @param string|null $port Le port de connexion optionnel.
     */
    private static function connect($dbType, $host, $dbName, $username, $password, $port)
    {
        try {
            switch (strtolower($dbType)) {
                case 'mysql':
                    $dsn = "mysql:host=$host;dbname=$dbName" . ($port ? ";port=$port" : "");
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

            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // Activer le mode d'erreur PDO_EXCEPTION
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Récupérer les résultats sous forme de tableau associatif par défaut
                PDO::ATTR_EMULATE_PREPARES => false, // Désactiver l'émulation des requêtes préparées pour éviter les injections SQL
            ];

            // Instanciation de l'objet PDO avec le DSN, le nom d'utilisateur et le mot de passe
            self::$pdo = new PDO($dsn, $username, $password, $options);
        } catch (PDOException $e) {
            // En cas d'erreur de connexion, journaliser l'erreur et afficher un message générique
            error_log("Database connection failed: " . $e->getMessage());
            die("Erreur interne : Impossible de se connecter à la base de données.");
        }
    }
    /**
     * Retourne l'instance PDO actuelle.
     * @return PDO|null L'objet PDO ou null si la connexion n'est pas établie.
     */
    public static function getConnection()
    {
        return self::$pdo;
    }

    public static function getPdo(): ?PDO
    {
        return self::$pdo;
    }


    /**
     * Exécute une requête SQL avec prise en charge des CTE (WITH) et retourne automatiquement le bon type de résultat.
     *
     * @param string $sql La requête SQL complète (peut inclure CTE).
     * @param array $params Les paramètres à lier à la requête.
     * @param string $type Le type de retour (fetchAll, fetch, count, rowCount, first).
     * @return mixed Un tableau de résultats pour SELECT, un booléen pour INSERT/UPDATE/DELETE, ou un seul résultat pour une requête unique.
     */
    public static function executeQuery(string $sql, array $params = [], string $type = 'fetchAll')
    {
        try {
            // Préparation de la requête SQL
            $stmt = self::$pdo->prepare($sql);

            // Liaison des paramètres à la requête préparée
            foreach ($params as $key => $value) {
                if (is_array($value) && count($value) === 2) {
                    // Paramètres avec type et valeur
                    $stmt->bindValue($key, $value[0], $value[1]);
                } elseif (is_array($value) && count($value) === 3) {
                    // Paramètres avec type, valeur et taille (pour les BLOB par exemple)
                    $stmt->bindValue($key, $value[0], $value[1], $value[2]);
                } else {
                    $stmt->bindValue($key, $value);
                }
            }

            // Exécution de la requête préparée
            $stmt->execute();

            // Vérification du type de requête
            $queryType = strtolower((string)strtok(trim($sql), " \t\r\n"));
            if ($queryType === 'select' || $queryType === 'with') {
                // Gestion des résultats pour SELECT ou CTE (WITH)
                if ($type == 'fetchAll') {
                    $result = $stmt->fetchAll(PDO::FETCH_ASSOC); // Renvoie un tableau
                } elseif ($type == 'fetch') {
                    $result = $stmt->fetch(PDO::FETCH_ASSOC); // Renvoie un seul enregistrement
                } elseif ($type == 'count' || $type == 'rowCount') {
                    $result = $stmt->rowCount(); // Nombre de lignes affectées
                } elseif ($type == 'first') {
                    $result = $stmt->fetch(PDO::FETCH_ASSOC);
                }

                return $result;
            } elseif (in_array($queryType, ['insert', 'update', 'delete'])) {
                // Retourner un booléen pour les opérations de modification
                return $stmt->rowCount() > 0;
            }

            // Pour d'autres types de requêtes (par exemple, DESCRIBE, SHOW)
            return $stmt;
        } catch (PDOException $e) {
            error_log("Query failed: " . $e->getMessage());
            return false;
        }
    }



    /**
     * Insère une nouvelle ligne dans une table spécifiée avec les colonnes et les valeurs données.
     * @param string $table Le nom de la table où insérer les données.
     * @param array $data Un tableau associatif de colonne => valeur à insérer.
     * @return bool true si l'insertion a réussi, sinon false.
     */
    public static function insert($table, $data)
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));

        $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";

        return self::executeQuery($sql, array_values($data));
    }

    /**
     * Met à jour les lignes dans une table spécifiée avec les données fournies en fonction d'une condition.
     * @param string $table Le nom de la table à mettre à jour.
     * @param array $data Un tableau associatif de colonne => nouvelle valeur.
     * @param string $condition La condition SQL pour spécifier les lignes à mettre à jour.
     * @param array $params Les paramètres à lier à la condition SQL.
     * @return bool true si la mise à jour a réussi, sinon false.
     */
    public static function update($table, $data, $condition, $params = [])
    {
        $setClause = implode(', ', array_map(function ($column) {
            return "$column = ?";
        }, array_keys($data)));

        $sql = "UPDATE $table SET $setClause WHERE $condition";

        $mergedParams = array_merge(array_values($data), $params);

        return self::executeQuery($sql, $mergedParams);
    }

    /**
     * Supprime les lignes dans une table spécifiée en fonction d'une condition.
     * @param string $table Le nom de la table à partir de laquelle supprimer les lignes.
     * @param string $condition La condition SQL pour spécifier les lignes à supprimer.
     * @param array $params Les paramètres à lier à la condition SQL.
     * @return bool true si la suppression a réussi, sinon false.
     */
    public static function delete($table, $condition, $params = [])
    {
        $sql = "DELETE FROM $table WHERE $condition";

        return self::executeQuery($sql, $params);
    }

    /**
     * Sélectionne toutes les lignes d'une table spécifiée.
     * @param string $table Le nom de la table à sélectionner.
     * @return array|null Un tableau de résultats ou null si aucun résultat trouvé.
     */
    public static function selectAll($table)
    {
        $sql = "SELECT * FROM $table";

        return self::executeQuery($sql);
    }

    /**
     * Sélectionne une seule ligne d'une table spécifiée en fonction de la condition.
     * @param string $table Le nom de la table à sélectionner.
     * @param string $condition La condition SQL pour spécifier la ligne à sélectionner.
     * @param array $params Les paramètres à lier à la condition SQL.
     * @return array|null Le résultat de la requête sous forme de tableau associatif ou null si aucun résultat trouvé.
     */
    public static function selectOne($table, $condition, $params = [])
    {
        $sql = "SELECT * FROM $table WHERE $condition";

        return self::executeQuery($sql, $params);
    }

    /**
     * Compte le nombre de lignes dans une table spécifiée en fonction de la condition.
     * @param string $table Le nom de la table à compter.
     * @param string $condition La condition SQL pour spécifier les lignes à compter.
     * @param array $params Les paramètres à lier à la condition SQL.
     * @return int Le nombre de lignes correspondant à la condition.
     */
    public static function count($table, $condition = '', $params = [])
    {
        $sql = "SELECT COUNT(*) as count FROM $table";
        if (!empty($condition)) {
            $sql .= " WHERE $condition";
        }

        $result = self::executeQuery($sql, $params);
        return intval($result['count'] ?? 0);
    }


    /**
     * Récupère l'ID du dernier enregistrement inséré.
     * @return int|string|null L'ID du dernier enregistrement inséré ou null si aucune insertion n'a été effectuée.
     */
    public static function getLastInsertId()
    {
        if (self::$pdo) {
            return self::$pdo->lastInsertId();
        }
        return null;
    }


    /**
     * Ferme la connexion PDO en la mettant à null.
     */
    public static function closeConnection()
    {
        self::$pdo = null;
    }
}