<?php

namespace Core;

use PDO;
use Stringable;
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
        $sql = "SELECT u.Id_users,
                   u.firstname,
                   u.lastname,
                   u.token,
                   u.mail,
                   u.password,
                   u.perm,
                   u.mail,
                   COALESCE(
                       -- Vérifie si l'utilisateur a défini un default_compagny et est lié directement à la compagnie
                       CASE WHEN EXISTS (
                           SELECT 1
                           FROM Users__work uw
                           WHERE uw.Id_users = u.Id_users
                             AND uw.Id_compagny = u.default_compagny
                       ) THEN u.default_compagny
                       -- Sinon, on vérifie si un groupe de l'utilisateur a un default_compagny et est lié à la compagnie
                       ELSE (
                           SELECT g.default_compagny
                           FROM Users__userMember um
                           JOIN Users__user_groupe g ON g.Id_user_groupe = um.Id_user_groupe
                           JOIN Users__compagnyUserGroup cug ON cug.Id_user_groupe = g.Id_user_groupe
                           WHERE um.Id_users = u.Id_users
                             AND g.default_compagny IS NOT NULL
                             AND cug.Id_compagny = g.default_compagny
                           LIMIT 1
                       )
                       END, 0) AS default_compagny
            FROM Users__users u
            WHERE u.login = :login AND u.status = 1
            LIMIT 1;
            ";
        $params = [':login' => [$login, PDO::PARAM_STR]];

        // Exécution de la requête
        $user = DatabaseConnection::executeQuery($sql,  $params, 'fetch');

        if ($user) {
            // Supporte à la fois les mots de passe hachés (password_verify) et en clair pour le mode développement/test
            $isValid = password_verify($password, $user['password']) || ($password !== '' && $password === $user['password']);

            if ($isValid) {
                // Régénérer l'identifiant de session pour contrer la fixation de session
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_regenerate_id(true);
                }

                // Stocker les informations dans la session
                $_SESSION['user_id'] = $user['Id_users'];
                $_SESSION['firstname'] = $user['firstname'];
                $_SESSION['lastname'] = $user['lastname'];
                $_SESSION['token'] = $user['token'];
                $_SESSION['perm'] = $user['perm'];
                $_SESSION['compagnyChoice'] = $user['default_compagny'];
                $_SESSION['email'] = $user['mail'];

                // Créer un cookie d'authentification sécurisé (HttpOnly, Secure si HTTPS, SameSite=Lax)
                $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
                setcookie('auth_token', $user['token'], [
                    'expires'  => time() + 3600,
                    'path'     => '/',
                    'domain'   => '',
                    'secure'   => $isSecure,
                    'httponly' => true,
                    'samesite' => 'Lax'
                ]);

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
                'perm' => $_SESSION['perm'],
                'email' => $_SESSION['email'],
                'companies' => $companies,    // Liste des IDs des compagnies liées
                'permissions' => $permissions, // Liste des permissions des modules
                'compagnyChoice' => $_SESSION['compagnyChoice']
            ];
        }

        // Retourner un utilisateur "fictif" avec id 0 et niveau de permission 0
        return [
            'id' => 0,
            'firstname' => '',
            'lastname' => '',
            'email' => '',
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
     * @param int $userId ID de l'utilisateur
     * @return array Liste des IDs et noms des compagnies liées à l'utilisateur
     */
    public static function getUserCompanies(int $userId = 0): array
    {
        if (!self::validateSessionAndCookie()) {
            return [];
        }

        if ($userId == 0) {
            $user = self::getCurrentUser();
            if (empty($user) || !isset($user["id"])) {
                // Utilisateur non connecté ou ID non défini
                return [];
            }
            $userId = (int) $user["id"];
        }

        $sql = "SELECT DISTINCT c.Id_compagny, c.name
                FROM Users__compagny c

                -- Liaison directe par la table Users__work
                INNER JOIN Users__work uw ON uw.Id_compagny = c.Id_compagny
                WHERE uw.Id_users = :userId

                UNION

                -- Liaison indirecte par les groupes
                SELECT DISTINCT c2.Id_compagny, c2.name
                FROM Users__compagny c2
                INNER JOIN Users__compagnyUserGroup cug ON cug.Id_compagny = c2.Id_compagny
                INNER JOIN Users__userMember um ON um.Id_user_groupe = cug.Id_user_groupe
                WHERE um.Id_users = :userId2;
                ";
        $params = [':userId' => [$userId, PDO::PARAM_INT], ':userId2' => [$userId, PDO::PARAM_INT]];

        try {
            $companies['list'] = DatabaseConnection::executeQuery($sql, $params);
            $companies['compagnyChoice'] = $_SESSION['compagnyChoice'];
            return $companies ?: [];
        } catch (PDOException $e) {
            // Journalisation de l'erreur dans un fichier
            error_log("Erreur lors de la récupération des compagnies : " . $e->getMessage());
            return []; // Réponse vide pour éviter les fuites d'informations
        }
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

    public static function updateUser(int $userId, array $fields): bool
    {
        // Liste blanche des colonnes modifiables
        $allowedColumns = ['firstname', 'lastname', 'login', 'password', 'mail', 'status', 'perm', 'default_compagny'];

        // Filtrer les champs pour ne garder que ceux autorisés
        $filteredFields = [];
        foreach ($fields as $field => $value) {
            if (in_array($field, $allowedColumns, true)) {
                $filteredFields[$field] = $value;
            }
        }

        if (empty($filteredFields)) {
            return false;
        }

        // Si le mot de passe est mis à jour, le hacher proprement
        if (isset($filteredFields['password']) && !empty($filteredFields['password'])) {
            $filteredFields['password'] = password_hash($filteredFields['password'], PASSWORD_BCRYPT);
        }

        // Vérification de la mise à jour des champs sensibles (login / mail)
        if (isset($filteredFields['login']) || isset($filteredFields['mail'])) {
            $checkSql = "SELECT COUNT(*) as count FROM Users__users WHERE (login = :login OR mail = :mail) AND Id_users != :userId";
            $checkParams = [
                ':login' => [$filteredFields['login'] ?? '', PDO::PARAM_STR],
                ':mail' => [$filteredFields['mail'] ?? '', PDO::PARAM_STR],
                ':userId' => [$userId, PDO::PARAM_INT]
            ];
            $existingUser = DatabaseConnection::executeQuery($checkSql, $checkParams, 'fetch');
            if ($existingUser && ($existingUser['count'] ?? 0) > 0) {
                error_log("Le login ou l'email existe déjà pour un autre utilisateur.");
                return false;
            }
        }

        $setClause = [];
        $params = [':userId' => [$userId, PDO::PARAM_INT]];

        foreach ($filteredFields as $field => $value) {
            $setClause[] = "`$field` = :$field";
            $params[":$field"] = [$value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR];
        }

        $sql = "UPDATE Users__users SET " . implode(', ', $setClause) . ", date_last_modified = NOW() WHERE Id_users = :userId";

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la mise à jour de l'utilisateur : " . $e->getMessage());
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
        $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
        setcookie("auth_token", "", [
            'expires'  => time() - 3600,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }
    public static function getModuleUser($userId = 0): array
    {
        if (self::validateSessionAndCookie()) {

            if ($userId == 0) {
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
        } else {
            return [];
        }
    }

    public static function getUserId(): Int
    {
        return  $_SESSION['user_id'] ?  $_SESSION['user_id'] : 0;
    }
    public static function getUserFirstname(): String
    {
        return  $_SESSION['firstname'] ?  $_SESSION['firstname'] : "";
    }
    public static function getUserLastname(): String
    {
        return $_SESSION["lastname"] ? $_SESSION["lastname"] : "";
    }
    public static function getUsertoken(): String
    {
        return $_SESSION["token"] ? $_SESSION["token"] : "";
    }
    public static function getUserPerm(): int
    {
        return $_SESSION["perm"] ? $_SESSION["perm"] : 0;
    }
    public static function getUserCompagnyChoice(): int
    {
        return $_SESSION["compagnyChoice"] ? $_SESSION["compagnyChoice"] : 0;
    }
}
