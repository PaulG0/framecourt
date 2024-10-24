<?php

namespace Core;

use PDO;
use PDOException;

class ConfigModule
{
    /**
     * Crée un nouveau module dans la base de données.
     *
     * @param string $moduleName Nom du module
     * @return bool Succès ou échec de l'opération
     */
    public static function createModule(string $moduleName): bool
    {
        $sql = "INSERT INTO Core__module (module_name, active, date_created, date_last_modified) 
                VALUES (:moduleName, 1, NOW(), NOW())";

        $params = [':moduleName' => [$moduleName, PDO::PARAM_STR]];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la création du module : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Met à jour les informations d'un module dans la base de données.
     *
     * @param int $moduleId ID du module à mettre à jour
     * @param string $moduleName Nouveau nom du module
     * @return bool Succès ou échec de la mise à jour
     */
    public static function updateModule(int $moduleId, string $moduleName): bool
    {
        $dateLastModified = date('Y-m-d H:i:s');

        $sql = "UPDATE Core__module 
                SET module_name = :moduleName, 
                    date_last_modified = :dateLastModified
                WHERE Id_moduleProject = :moduleId";

        $params = [
            ':moduleName' => [$moduleName, PDO::PARAM_STR],
            ':dateLastModified' => [$dateLastModified, PDO::PARAM_STR],
            ':moduleId' => [$moduleId, PDO::PARAM_INT]
        ];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la mise à jour du module : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Supprime un module de la base de données.
     *
     * @param int $moduleId ID du module à supprimer
     * @return bool Succès ou échec de la suppression
     */
    public static function deleteModule(int $moduleId): bool
    {
        $sql = "DELETE FROM Core__module WHERE Id_moduleProject = :moduleId";
        $params = [':moduleId' => [$moduleId, PDO::PARAM_INT]];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la suppression du module : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère les informations d'un module à partir de son ID.
     *
     * @param int $moduleId ID du module
     * @return array|null Informations du module ou null si non trouvé
     */
    public static function getModuleById(int $moduleId): ?array
    {
        $sql = "SELECT * FROM Core__module WHERE Id_moduleProject = :moduleId";
        $params = [':moduleId' => [$moduleId, PDO::PARAM_INT]];

        try {
            $result = DatabaseConnection::executeQuery($sql, $params);
            return $result ?: null;
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération du module : " . $e->getMessage());
            return null;
        }
    }

    /**
     * Récupère tous les modules actifs.
     *
     * @return array Liste des modules actifs
     */
    public static function getActiveModules(): array
    {
        $sql = "SELECT * FROM Core__module WHERE active = 1";

        try {
            $modules = DatabaseConnection::executeQuery($sql);
            return $modules ?: [];
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des modules actifs : " . $e->getMessage());
            return [];
        }
    }

    /**
     * Ajoute un module à une entreprise avec un niveau de permission.
     *
     * @param int $companyId ID de l'entreprise
     * @param int $moduleId ID du module
     * @param int $permissionLevel Niveau de permission
     * @return bool Succès ou échec de l'opération
     */
    public static function addModuleToCompany(int $companyId, int $moduleId, int $permissionLevel): bool
    {
        $sql = "INSERT INTO Users__compagnyModule (Id_compagny, Id_moduleProject, permission_level) 
                VALUES (:companyId, :moduleId, :permissionLevel)";

        $params = [
            ':companyId' => [$companyId, PDO::PARAM_INT],
            ':moduleId' => [$moduleId, PDO::PARAM_INT],
            ':permissionLevel' => [$permissionLevel, PDO::PARAM_INT]
        ];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de l'ajout du module à l'entreprise : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Supprime un module d'une entreprise.
     *
     * @param int $companyId ID de l'entreprise
     * @param int $moduleId ID du module
     * @return bool Succès ou échec de l'opération
     */
    public static function removeModuleFromCompany(int $companyId, int $moduleId): bool
    {
        $sql = "DELETE FROM Users__compagnyModule WHERE Id_compagny = :companyId AND Id_moduleProject = :moduleId";
        $params = [
            ':companyId' => [$companyId, PDO::PARAM_INT],
            ':moduleId' => [$moduleId, PDO::PARAM_INT]
        ];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la suppression du module de l'entreprise : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Vérifie si un module est accessible par une entreprise.
     *
     * @param int $companyId ID de l'entreprise
     * @param int $moduleId ID du module
     * @return bool True si le module est accessible, sinon False
     */
    public static function isModuleAccessibleByCompany(int $companyId, int $moduleId): bool
    {
        $sql = "SELECT COUNT(*) FROM Users__compagnyModule WHERE Id_compagny = :companyId AND Id_moduleProject = :moduleId";
        $params = [
            ':companyId' => [$companyId, PDO::PARAM_INT],
            ':moduleId' => [$moduleId, PDO::PARAM_INT]
        ];

        try {
            $result = DatabaseConnection::executeQuery($sql, $params);
            $count = $result ? $result[0] : 0;
            return $count > 0;
        } catch (PDOException $e) {
            error_log("Erreur lors de la vérification de l'accessibilité du module : " . $e->getMessage());
            return false;
        }
    }


}
