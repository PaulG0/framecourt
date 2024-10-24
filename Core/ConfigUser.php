<?php

namespace Core;

use PDO;
use PDOException;

class ConfigUser
{



    /**
     * Crée un nouvel utilisateur dans la base de données.
     *
     * @param string $firstname Prénom
     * @param string $lastname Nom de famille
     * @param string $login Nom d'utilisateur
     * @param string $password Mot de passe
     * @param string $mail Adresse e-mail
     * @param int $status Statut de l'utilisateur (par défaut 1)
     * @param int $perm Niveau de permission (par défaut 1)
     * @return bool Succès ou échec de l'opération
     */
    public function createUser(String $firstname, String $lastname, String $login, String $password, String $mail, Int $status = 1, Int $perm = 1): bool
    {
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $token = bin2hex(random_bytes(16));

        // Vérification de l'unicité du login et de l'email
        $checkSql = "SELECT COUNT(*) as count FROM Users__users WHERE login = :login OR mail = :mail";
        $checkParams = [
            ':login' => [$login, PDO::PARAM_STR],
            ':mail' => [$mail, PDO::PARAM_STR]
        ];
        $existingUser = DatabaseConnection::executeQuery($checkSql, $checkParams);
        if ($existingUser['count'] > 0) {
            echo "Le login ou l'email existe déjà.";
            return false;
        }

        // Insertion du nouvel utilisateur
        $sql = "INSERT INTO Users__users (firstname, lastname, login, password, mail, token, status, perm, date_created, date_last_modified) 
                VALUES (:firstname, :lastname, :login, :password, :mail, :token, :status, :perm, NOW(), NOW())";

        $params = [
            ':firstname' => [$firstname, PDO::PARAM_STR],
            ':lastname' => [$lastname, PDO::PARAM_STR],
            ':login' => [$login, PDO::PARAM_STR],
            ':password' => [$hashedPassword, PDO::PARAM_STR],
            ':mail' => [$mail, PDO::PARAM_STR],
            ':token' => [$token, PDO::PARAM_STR],
            ':status' => [$status, PDO::PARAM_INT],
            ':perm' => [$perm, PDO::PARAM_INT]
        ];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            echo "Erreur lors de la création de l'utilisateur : " . $e->getMessage();
            return false;
        }
    }
    
/**
 * Authentifie un utilisateur avec son login et son mot de passe.
 *
 * @param string $login Nom d'utilisateur
 * @param string $password Mot de passe
 * @return array|null Informations de l'utilisateur si la connexion est valide, sinon null
 */
public static function authenticate(String $login, String $password): ?array
{
    // Requête SQL pour récupérer les informations utilisateur
    $sql = "SELECT Id_users, firstname, lastname, token, mail, password, perm FROM Users__users WHERE login = :login AND status = 1 LIMIT 1";
    $params = [':login' => [$login, PDO::PARAM_STR]];

    // Exécution de la requête
    $user = DatabaseConnection::executeQuery( $sql,  $params, 'fetch');
    
    if ($user) {
        if (password_verify($password, $user['password']) || $password == $user['password']) {
            // Stocker les informations dans la session
            $_SESSION['user_id'] = $user['Id_users'];
            $_SESSION['firstname'] = $user['firstname'];
            $_SESSION['lastname'] = $user['lastname'];
            $_SESSION['token'] = $user['token'];
            $_SESSION['perm'] = $user['perm'];
            

            // Créer un cookie d'authentification
            setcookie('auth_token', $user['token'], time() + 3600, "/", "", true, true); // Cookie valide 1 heure

            return $user;
        } else {
            error_log("Mot de passe incorrect pour l'utilisateur $login");
        }
    } else {
        error_log("Utilisateur non trouvé ou inactif pour le login $login");
    }

    return null;
}


    /**
     * Valide la session et le cookie pour vérifier l'authentification de l'utilisateur.
     *
     * @return bool True si la session et le cookie sont valides, sinon False
     */
    public static function validateSessionAndCookie(): bool
    {
        if (isset($_SESSION['user_id']) && isset($_COOKIE['auth_token'])) {
            $userId = $_SESSION['user_id'];
            $token = $_COOKIE['auth_token'];

            $sql = "SELECT * FROM Users__users WHERE Id_users = :id AND token = :token";
            $params = [
                ':id' => [$userId, PDO::PARAM_INT],
                ':token' => [$token, PDO::PARAM_STR]
            ];

            try {
                $user = DatabaseConnection::executeQuery($sql, $params);

                if ($user) {
                    return true;
                } else {
                    self::logout();
                    return false;
                }
            } catch (PDOException $e) {
                echo "Erreur lors de la validation de la session et du cookie : " . $e->getMessage();
                return false;
            }
        } else {
            return false;
        }
    }

    /**
     * Récupère les informations de l'utilisateur courant, y compris les données liées comme les compagnies et permissions.
     *
     * @return array Tableau associatif des informations de l'utilisateur, ou tableau avec id 0 et niveau de perm 0 si non authentifié
     */
    public static function getCurrentUser(): array
    {
        if (self::validateSessionAndCookie()) {
            // Récupérer les informations principales de l'utilisateur depuis la session
            $userId = $_SESSION['user_id'];
            
            // Requête pour récupérer les IDs des compagnies liées
            $companySql = "SELECT company_id FROM User__companies WHERE user_id = :userId";
            $companyParams = [':userId' => [$userId, PDO::PARAM_INT]];
            $companies = DatabaseConnection::executeQuery($companySql, $companyParams);
            
            // Requête pour récupérer les niveaux de permission des modules
            $permissionsSql = "SELECT Id_moduleProject AS module_id, level AS permission_level FROM Users__userModulePerm WHERE Id_users = :userId";
            $permissions = DatabaseConnection::executeQuery($permissionsSql, $companyParams);
            
            // Retourner toutes les données dans un tableau
            return [
                'id' => $userId,
                'firstname' => $_SESSION['firstname'],
                'lastname' => $_SESSION['lastname'],
                'perm' => $_SESSION['perm'],  // Niveau de permission global
                'companies' => $companies,    // Liste des IDs des compagnies liées
                'permissions' => $permissions // Liste des permissions des modules
            ];
        }
        
        // Retourner un utilisateur "fictif" avec id 0 et niveau de permission 0
        return [
            'id' => 0,
            'firstname' => '',
            'lastname' => '',
            'perm' => 0,
            'companies' => [],
            'permissions' => []
        ];
    }

    /**
     * Vérifie si un utilisateur a accès à un module spécifique en fonction de son niveau global et du niveau du module.
     *
     * @param int $userId ID de l'utilisateur
     * @param int $moduleId ID du module
     * @return int|null Niveau de permission (0 = aucun accès, 1 = accès lecture, 2 = accès complet, etc.), ou null si non défini
     */
    public static function hasModuleAccess(int $userId, int $moduleId): ?int
    {
        $sql = "SELECT level FROM Users__userModulePerm WHERE Id_users = :userId AND Id_moduleProject = :moduleId";
        $params = [
            ':userId' => [$userId, PDO::PARAM_INT],
            ':moduleId' => [$moduleId, PDO::PARAM_INT]
        ];

        $permission = DatabaseConnection::executeQuery($sql, $params);

        if ($permission) {
            return $permission['level'];
        } else {
            // Si aucune permission spécifique n'est définie pour le module, on peut utiliser le niveau global
            $globalPerm = $_SESSION['perm'] ?? null;
            return $globalPerm ? intval($globalPerm) : null;
        }
    }

    /**
     * Récupère les groupes auxquels l'utilisateur appartient. Accessible uniquement aux super admins.
     *
     * @return array Liste des groupes auxquels l'utilisateur appartient, ou tableau vide si non autorisé
     */
    public static function getUserGroups(): array
    {
        if (self::validateSessionAndCookie()) {
            $userId = $_SESSION['user_id'];
            $userPerm = $_SESSION['perm'] ?? 0;

            // Vérifier si l'utilisateur est au moins un super admin
            if ($userPerm >= 4) {
                $sql = "SELECT group_id FROM User__groups WHERE user_id = :userId";
                $params = [':userId' => [$userId, PDO::PARAM_INT]];

                try {
                    $groups = DatabaseConnection::executeQuery($sql, $params);
                    return $groups;
                } catch (PDOException $e) {
                    echo "Erreur lors de la récupération des groupes : " . $e->getMessage();
                    return [];
                }
            } else {
                return [];
            }
        }

        // Retourner un tableau vide si l'utilisateur n'est pas connecté
        return [];
    }

    /**
     * Récupère les compagnies auxquelles l'utilisateur est associé.
     *
     * @return array Liste des IDs des compagnies liées à l'utilisateur
     */
    public static function getUserCompanies(): array
    {
        if (self::validateSessionAndCookie()) {
            $userId = $_SESSION['user_id'];
            $sql = "SELECT company_id FROM User__companies WHERE user_id = :userId";
            $params = [':userId' => [$userId, PDO::PARAM_INT]];

            try {
                $companies = DatabaseConnection::executeQuery($sql, $params);
                return $companies;
            } catch (PDOException $e) {
                echo "Erreur lors de la récupération des compagnies : " . $e->getMessage();
                return [];
            }
        }

        return [];
    }

    /**
     * Supprime un utilisateur par son ID.
     *
     * @param int $userId ID de l'utilisateur à supprimer
     * @return bool Succès ou échec de l'opération
     */
    public static function deleteUser(int $userId): bool
    {
        $sql = "DELETE FROM Users__users WHERE id = :userId";
        $params = [':userId' => [$userId, PDO::PARAM_INT]];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            echo "Erreur lors de la suppression de l'utilisateur : " . $e->getMessage();
            return false;
        }
    }

    /**
     * Met à jour les informations d'un utilisateur existant.
     *
     * @param int $userId ID de l'utilisateur à mettre à jour
     * @param array $fields Tableau associatif des champs à mettre à jour (clé = nom du champ, valeur = nouvelle valeur)
     * @return bool Succès ou échec de l'opération
     */
    public static function updateUser(int $userId, array $fields): bool
    {
        // Vérification de la mise à jour des champs sensibles
        if (isset($fields['login']) || isset($fields['mail'])) {
            $checkSql = "SELECT COUNT(*) as count FROM Users__users WHERE (login = :login OR mail = :mail) AND id != :userId";
            $checkParams = [
                ':login' => [$fields['login'], PDO::PARAM_STR],
                ':mail' => [$fields['mail'], PDO::PARAM_STR],
                ':userId' => [$userId, PDO::PARAM_INT]
            ];
            $existingUser = DatabaseConnection::executeQuery($checkSql, $checkParams);
            if ($existingUser['count'] > 0) {
                echo "Le login ou l'email existe déjà pour un autre utilisateur.";
                return false;
            }
        }

        $setClause = [];
        $params = [':userId' => [$userId, PDO::PARAM_INT]];

        foreach ($fields as $field => $value) {
            $setClause[] = "$field = :$field";
            $params[":$field"] = [$value, PDO::PARAM_STR];
        }

        $sql = "UPDATE Users__users SET " . implode(', ', $setClause) . ", date_last_modified = NOW() WHERE id = :userId";

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            echo "Erreur lors de la mise à jour de l'utilisateur : " . $e->getMessage();
            return false;
        }
    }

    /**
     * Déconnecte l'utilisateur actuel en supprimant les données de session et les cookies d'authentification.
     */
    public static function logout(): void
    {
        // Supprimer les données de la session
        session_unset();
        session_destroy();

        // Supprimer les cookies d'authentification
        setcookie("auth_token", "", time() - 3600, "/");
    }
    public static function getModuleUser($userId = 0) : array
    {
        if($userId == 0 )
        {
         $user = self::getCurrentUser();   
        $userId = $user["id"];
        }
        $sql = "SELECT 
                    m.Id_moduleProject,
                    m.name AS name,
                    m.active AS active,
                    m.name_public AS name_public, 
                    COALESCE(ump.level, gmp.level, 1) AS level
                FROM 
                    Users__users AS u
                LEFT JOIN 
                    Users__userMember AS um ON u.Id_users = um.Id_users
                LEFT JOIN 
                    Users__userModulePerm AS ump ON u.Id_users = ump.Id_users
                LEFT JOIN 
                    Users__groupModulePerm AS gmp ON um.Id_user_groupe = gmp.Id_user_groupe
                LEFT JOIN 
                    Core__module AS m ON (ump.Id_moduleProject = m.Id_moduleProject OR gmp.Id_moduleProject = m.Id_moduleProject OR m.global_access = 1)
                WHERE 
                    u.Id_users = :userId
                GROUP BY 
                    m.name
                ORDER BY 
                    m.Id_moduleProject;
     ";
         $params = [':userId' => [$userId, PDO::PARAM_INT]];

        $result = DatabaseConnection::executeQuery($sql, $params);
       return $result;
    }
}
