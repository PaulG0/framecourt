<?php

namespace Core;

use PDO;
use PDOException;

class ConfigGroup
{
    /**
     * Crée un nouveau groupe dans la base de données.
     *
     * @param string $groupName Nom du groupe
     * @return bool Succès ou échec de l'opération
     */
    public function createGroup(string $groupName): bool
    {
        $sql = "INSERT INTO Users__groups (group_name, date_created, date_last_modified) 
                VALUES (:groupName, NOW(), NOW())";

        $params = [':groupName' => [$groupName, PDO::PARAM_STR]];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la création du groupe : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Met à jour les informations d'un groupe dans la base de données.
     *
     * @param int $groupId ID du groupe à mettre à jour
     * @param string $groupName Nouveau nom du groupe
     * @return bool Succès ou échec de la mise à jour
     */
    public function updateGroup(int $groupId, string $groupName): bool
    {
        $dateLastModified = date('Y-m-d H:i:s');

        $sql = "UPDATE Users__groups 
                SET group_name = :groupName, 
                    date_last_modified = :dateLastModified
                WHERE group_id = :groupId";

        $params = [
            ':groupName' => [$groupName, PDO::PARAM_STR],
            ':dateLastModified' => [$dateLastModified, PDO::PARAM_STR],
            ':groupId' => [$groupId, PDO::PARAM_INT]
        ];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la mise à jour du groupe : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Supprime un groupe de la base de données.
     *
     * @param int $groupId ID du groupe à supprimer
     * @return bool Succès ou échec de la suppression
     */
    public function deleteGroup(int $groupId): bool
    {
        $sql = "DELETE FROM Users__groups WHERE group_id = :groupId";
        $params = [':groupId' => [$groupId, PDO::PARAM_INT]];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la suppression du groupe : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère les informations d'un groupe à partir de son ID.
     *
     * @param int $groupId ID du groupe
     * @return array|null Informations du groupe ou null si non trouvé
     */
    public function getGroupById(int $groupId): ?array
    {
        $sql = "SELECT * FROM Users__groups WHERE group_id = :groupId";
        $params = [':groupId' => [$groupId, PDO::PARAM_INT]];

        try {
            $result = DatabaseConnection::executeQuery($sql, $params);
            return $result ?: null;
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération du groupe : " . $e->getMessage());
            return null;
        }
    }

    /**
     * Récupère tous les membres d'un groupe.
     *
     * @param int $groupId ID du groupe
     * @return array Liste des membres du groupe
     */
    public function getGroupMembers(int $groupId): array
    {
        $sql = "SELECT user_id, user_name FROM User__groupMembers WHERE group_id = :groupId";
        $params = [':groupId' => [$groupId, PDO::PARAM_INT]];

        try {
            $members = DatabaseConnection::executeQuery($sql, $params);
            return $members ?: [];
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des membres du groupe : " . $e->getMessage());
            return [];
        }
    }

    /**
     * Vérifie si un utilisateur appartient à un groupe spécifique.
     *
     * @param int $userId ID de l'utilisateur
     * @param int $groupId ID du groupe
     * @return bool True si l'utilisateur appartient au groupe, sinon False
     */
    public function isUserInGroup(int $userId, int $groupId): bool
    {
        $sql = "SELECT COUNT(*) FROM User__groupMembers WHERE user_id = :userId AND group_id = :groupId";
        $params = [
            ':userId' => [$userId, PDO::PARAM_INT],
            ':groupId' => [$groupId, PDO::PARAM_INT]
        ];

        try {
            $result = DatabaseConnection::executeQuery($sql, $params);
            $count = $result ? $result[0] : 0;
            return $count > 0;
        } catch (PDOException $e) {
            error_log("Erreur lors de la vérification de l'appartenance au groupe : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère tous les groupes auxquels un utilisateur appartient.
     *
     * @param int $userId ID de l'utilisateur
     * @return array Liste des groupes auxquels l'utilisateur appartient
     */
    public function getUserGroups(int $userId): array
    {
        $sql = "SELECT group_id, group_name FROM User__groupMembers 
                JOIN Users__groups ON User__groupMembers.group_id = Users__groups.group_id
                WHERE user_id = :userId";
        $params = [':userId' => [$userId, PDO::PARAM_INT]];

        try {
            $groups = DatabaseConnection::executeQuery($sql, $params);
            return $groups ?: [];
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des groupes de l'utilisateur : " . $e->getMessage());
            return [];
        }
    }

    /**
     * Vérifie si l'utilisateur a les permissions requises pour une opération spécifique.
     *
     * @param int $userId ID de l'utilisateur
     * @param int $requiredPerm Niveau de permission requis
     * @return bool True si l'utilisateur a les permissions requises, sinon False
     */
    public function hasRequiredPermissions(int $userId, int $requiredPerm): bool
    {
        // Récupérer le niveau de permission de l'utilisateur
        $sql = "SELECT perm FROM Users__users WHERE id = :userId";
        $params = [':userId' => [$userId, PDO::PARAM_INT]];

        try {
            $result = DatabaseConnection::executeQuery($sql, $params);
            $userPerm = $result ? $result['perm'] : 0;

            // Vérifier si le niveau de permission de l'utilisateur est suffisant
            return $userPerm >= $requiredPerm;
        } catch (PDOException $e) {
            error_log("Erreur lors de la vérification des permissions : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère les modules accessibles par un groupe avec leurs niveaux de permission.
     *
     * @param int $groupId ID du groupe
     * @return array Liste des modules et niveaux de permission
     */
    public function getAccessibleModules(int $groupId): array
    {
        $sql = "SELECT m.Id_moduleProject, m.module_name, gm.permission_level
                FROM Users__compagnyModule cm
                JOIN Core__module m ON cm.Id_moduleProject = m.Id_moduleProject
                JOIN Users__user_groupe ug ON ug.Id_user_groupe = :groupId
                JOIN Users__compagnyUserGroup cug ON cug.Id_user_groupe = ug.Id_user_groupe
                WHERE cug.Id_compagny = cm.Id_compagny";

        $params = [':groupId' => [$groupId, PDO::PARAM_INT]];

        try {
            $modules = DatabaseConnection::executeQuery($sql, $params);
            return $modules ?: [];
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des modules accessibles : " . $e->getMessage());
            return [];
        }
    }
}
