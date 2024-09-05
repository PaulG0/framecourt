<?php

namespace Core;

use PDO;
use PDOException;

class ConfigCompany
{
    /**
     * Crée une nouvelle entreprise dans la base de données.
     *
     * @param string $companyName Nom de l'entreprise
     * @return bool Succès ou échec de l'opération
     */
    public function createCompany(string $companyName): bool
    {
        $sql = "INSERT INTO Users__compagny (company_name, date_created, date_last_modified) 
                VALUES (:companyName, NOW(), NOW())";

        $params = [':companyName' => [$companyName, PDO::PARAM_STR]];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la création de l'entreprise : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Met à jour les informations d'une entreprise dans la base de données.
     *
     * @param int $companyId ID de l'entreprise à mettre à jour
     * @param string $companyName Nouveau nom de l'entreprise
     * @return bool Succès ou échec de la mise à jour
     */
    public function updateCompany(int $companyId, string $companyName): bool
    {
        $dateLastModified = date('Y-m-d H:i:s');

        $sql = "UPDATE Users__compagny 
                SET company_name = :companyName, 
                    date_last_modified = :dateLastModified
                WHERE Id_compagny = :companyId";

        $params = [
            ':companyName' => [$companyName, PDO::PARAM_STR],
            ':dateLastModified' => [$dateLastModified, PDO::PARAM_STR],
            ':companyId' => [$companyId, PDO::PARAM_INT]
        ];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la mise à jour de l'entreprise : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Supprime une entreprise de la base de données.
     *
     * @param int $companyId ID de l'entreprise à supprimer
     * @return bool Succès ou échec de la suppression
     */
    public function deleteCompany(int $companyId): bool
    {
        $sql = "DELETE FROM Users__compagny WHERE Id_compagny = :companyId";
        $params = [':companyId' => [$companyId, PDO::PARAM_INT]];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la suppression de l'entreprise : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère les informations d'une entreprise à partir de son ID.
     *
     * @param int $companyId ID de l'entreprise
     * @return array|null Informations de l'entreprise ou null si non trouvé
     */
    public function getCompanyById(int $companyId): ?array
    {
        $sql = "SELECT * FROM Users__compagny WHERE Id_compagny = :companyId";
        $params = [':companyId' => [$companyId, PDO::PARAM_INT]];

        try {
            $result = DatabaseConnection::executeQuery($sql, $params);
            return $result ?: null;
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération de l'entreprise : " . $e->getMessage());
            return null;
        }
    }

    /**
     * Récupère toutes les entreprises.
     *
     * @return array Liste des entreprises
     */
    public function getAllCompanies(): array
    {
        $sql = "SELECT * FROM Users__compagny";

        try {
            $companies = DatabaseConnection::executeQuery($sql);
            return $companies ?: [];
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des entreprises : " . $e->getMessage());
            return [];
        }
    }

    /**
     * Associe un groupe d'utilisateurs à une entreprise.
     *
     * @param int $companyId ID de l'entreprise
     * @param int $groupId ID du groupe d'utilisateurs
     * @return bool Succès ou échec de l'opération
     */
    public function addGroupToCompany(int $companyId, int $groupId): bool
    {
        $sql = "INSERT INTO Users__compagnyUserGroup (Id_compagny, Id_user_groupe) 
                VALUES (:companyId, :groupId)";

        $params = [
            ':companyId' => [$companyId, PDO::PARAM_INT],
            ':groupId' => [$groupId, PDO::PARAM_INT]
        ];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de l'ajout du groupe à l'entreprise : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Supprime l'association d'un groupe d'utilisateurs d'une entreprise.
     *
     * @param int $companyId ID de l'entreprise
     * @param int $groupId ID du groupe d'utilisateurs
     * @return bool Succès ou échec de l'opération
     */
    public function removeGroupFromCompany(int $companyId, int $groupId): bool
    {
        $sql = "DELETE FROM Users__compagnyUserGroup WHERE Id_compagny = :companyId AND Id_user_groupe = :groupId";
        $params = [
            ':companyId' => [$companyId, PDO::PARAM_INT],
            ':groupId' => [$groupId, PDO::PARAM_INT]
        ];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la suppression du groupe de l'entreprise : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Vérifie si un groupe d'utilisateurs est associé à une entreprise.
     *
     * @param int $companyId ID de l'entreprise
     * @param int $groupId ID du groupe d'utilisateurs
     * @return bool True si le groupe est associé à l'entreprise, sinon False
     */
    public function isGroupInCompany(int $companyId, int $groupId): bool
    {
        $sql = "SELECT COUNT(*) FROM Users__compagnyUserGroup WHERE Id_compagny = :companyId AND Id_user_groupe = :groupId";
        $params = [
            ':companyId' => [$companyId, PDO::PARAM_INT],
            ':groupId' => [$groupId, PDO::PARAM_INT]
        ];

        try {
            $result = DatabaseConnection::executeQuery($sql, $params);
            $count = $result ? $result[0] : 0;
            return $count > 0;
        } catch (PDOException $e) {
            error_log("Erreur lors de la vérification de l'association du groupe à l'entreprise : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère tous les groupes associés à une entreprise.
     *
     * @param int $companyId ID de l'entreprise
     * @return array Liste des groupes associés
     */
    public function getCompanyGroups(int $companyId): array
    {
        $sql = "SELECT Users__user_groupe.* 
                FROM Users__user_groupe
                JOIN Users__compagnyUserGroup ON Users__user_groupe.group_id = Users__compagnyUserGroup.Id_user_groupe
                WHERE Users__compagnyUserGroup.Id_compagny = :companyId";
        $params = [':companyId' => [$companyId, PDO::PARAM_INT]];

        try {
            $groups = DatabaseConnection::executeQuery($sql, $params);
            return $groups ?: [];
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des groupes associés à l'entreprise : " . $e->getMessage());
            return [];
        }
    }
}
