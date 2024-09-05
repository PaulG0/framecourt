<?php

namespace Core;

use PDO;
use PDOException;
use Core\DatabaseConnection;

class ConfigPerm
{
    /**
     * Ajoute une permission à un groupe spécifique.
     *
     * @param int $groupId ID du groupe auquel ajouter la permission
     * @param string $permission Nom de la permission (ex: 'ConfigUser_createUser')
     * @param string $actionName Nom de la fonction associée à la permission (ex: 'createUser')
     * @return bool Succès ou échec de l'ajout de la permission
     */
    public static function addPermission($groupId, $permission, $actionName)
    {
        $sql = "INSERT INTO permissions (group_id, permission, action_name) VALUES (:group_id, :permission, :action_name)";
        $params = [
            ':group_id' => $groupId,
            ':permission' => $permission,
            ':action_name' => $actionName
        ];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            echo "Erreur lors de l'ajout de la permission : " . $e->getMessage();
            return false;
        }
    }

    /**
     * Récupère toutes les permissions associées à un groupe spécifique.
     *
     * @param int $groupId ID du groupe pour lequel récupérer les permissions
     * @return array Liste des permissions (tableau associatif de permission => action_name)
     */
    public static function getPermissionsByGroup($groupId)
    {
        $sql = "SELECT permission, action_name FROM permissions WHERE group_id = :group_id";
        $params = [':group_id' => $groupId];

        try {
            $stmt = DatabaseConnection::executeQuery($sql, $params);
            $permissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return $permissions;
        } catch (PDOException $e) {
            echo "Erreur lors de la récupération des permissions : " . $e->getMessage();
            return [];
        }
    }

    /**
     * Vérifie si un groupe spécifique a une permission donnée.
     *
     * @param int $groupId ID du groupe à vérifier
     * @param string $permission Nom de la permission à vérifier
     * @return bool True si le groupe a la permission, sinon False
     */
    public static function hasPermission($groupId, $permission)
    {
        $sql = "SELECT COUNT(*) AS count FROM permissions WHERE group_id = :group_id AND permission = :permission";
        $params = [
            ':group_id' => $groupId,
            ':permission' => $permission
        ];

        try {
            $stmt = DatabaseConnection::executeQuery($sql, $params);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (PDOException $e) {
            echo "Erreur lors de la vérification de la permission : " . $e->getMessage();
            return false;
        }
    }

    /**
     * Récupère les informations de la page à partir du chemin d'application et du niveau de permission.
     * @param string $path Le chemin d'application de la page.
     * @return array|false Un tableau contenant les informations de la page (header, content, footer) ou false si la page n'est pas trouvée ou n'est pas activée.
     */
    public static function getPageInfo(String $url_path)
    {
        try {
            // Requête SQL pour récupérer les informations de la page
            $sql = "SELECT 
                        p.header,
                        p.page_path, 
                        p.footer,
                        p.url_path,
                        h.path AS header_path,
                        f.path AS footer_path,
                        p.module_link AS module_link
                    FROM 
                        Core_pages p
                    LEFT JOIN 
                        Core_headers h ON p.header = h.id
                    LEFT JOIN 
                        Core_footers f ON p.footer = f.id
                    INNER JOIN 
                    WHERE 
                        p.url_path = :url_path
                        AND p.active = 1
            ";

            $params = [
                ':url_path' => $url_path,
            ];
            // Exécution de la requête à l'aide de la méthode executeQuery de DatabaseConnection
            $result = DatabaseConnection::executeQuery($sql, $params);

            if ($result) {
                return [
                    'header' => [
                        'id' => $result['header'],
                        'path' => $result['header_path']
                    ],
                    'content' => $result['page_path'],
                    'module_link' =>$result['module_link'],
                    'footer' => [
                        'id' => $result['footer_id'],
                        'path' => $result['footer_path']
                    ]
                ];
            } else {
                return [
                    'header' => [
                        'id' => "",
                        'path' => ""
                    ],
                    'content' => "",
                    'module_link' => "",
                    'footer' => [
                        'id' => "",
                        'path' => ""
                    ]
                ];
            }
        } catch (PDOException $e) {
            // En cas d'erreur lors de l'exécution de la requête, afficher le message d'erreur et arrêter le script
            die("Query failed: " . $e->getMessage());
        }
    }
}

?>
