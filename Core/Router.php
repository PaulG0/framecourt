<?php

namespace Core;

use Core\DatabaseConnection;
use Core\ConfigUser;
use PDO;
use PDOException;
use Exception;

class Router
{
    /**
     * Récupère les informations de la page en fonction du lien fourni.
     *
     * @param string $link Le chemin URL de la page à récupérer.
     * @return array Les informations de la page, y compris les chemins des en-têtes, du corps, et des pieds de page.
     */
    public static function getPageInfo(string $link): array
    {
        // Détermine si la page est privée ou publique
        $isPrivate = self::isPrivatePage($link);

        // Prépare la requête SQL en fonction du type de page
        $sql = $isPrivate ? self::getPrivatePageSql() : self::getPublicPageSql();

        // Identifiant de l'utilisateur actuel
        $user = ConfigUser::getCurrentUser();
        $userId = $user['id'] ?? null;

        // Paramètres pour la requête SQL
        $params = [
            ':link' => [$link, PDO::PARAM_STR],
            ':userId' => $userId === null ? [null, PDO::PARAM_NULL] : [$userId, PDO::PARAM_INT]
        ];

        try {
            $data = DatabaseConnection::executeQuery($sql, $params);

            if (empty($data)) {
                return [
                    'header_class' => 'Global_Header_Default',
                    'page_class' => 'Global_Body_Default',
                    'footer_class' => 'Global_Footer_Default',
                    'perm' => 0,
                    'moduleName' => []
                ];
            }

            return [
                'header_class' => $data['header_class'] ?? 'Global_Header_Default',
                'page_class' => $data['page_class'] ?? 'Global_Body_Default',
                'footer_class' => $data['footer_class'] ?? 'Global_Footer_Default',
                'perm' => $data['perm'],
                'moduleName' => $data['moduleName'] ?? []
            ];
        } catch (PDOException $e) {
            // Gestion des erreurs SQL
            error_log("Erreur lors de l'exécution de la requête SQL : " . $e->getMessage());
            return [];
        } catch (Exception $e) {
            // Gestion des erreurs générales
            error_log("Erreur : " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère les détails de la page en fonction de l'URL fournie.
     *
     * @param string $currentUrl L'URL complète de la page.
     * @return array Les détails de la page, y compris les chemins des en-têtes, du corps, et des pieds de page.
     */
    public static function getPageDetailsFromDB(string $currentUrl): array
    {
        // Détermine si la page est privée ou publique
        $isPrivate = self::isPrivatePage($currentUrl);

        // Prépare la requête SQL en fonction du type de page
        $sql = $isPrivate ? self::getPrivatePageSql() : self::getPublicPageSql();

        // Obtient l'identifiant de la page depuis l'URL
        $pageId = self::extractPageIdFromUrl($currentUrl);

        if ($pageId === null) {
            return [
                'header_class' => 'Global_Header_Default',
                'page_class' => 'Global_Body_Default',
                'footer_class' => 'Global_Footer_Default',
                'perm' => 0,
                'moduleName' => 'default'
            ];
        }

        // Obtient les informations sur l'utilisateur actuel
        $user = ConfigUser::getCurrentUser();
        $userId = $user['id'] ?? null;

        // Définit les paramètres pour la requête SQL
        $params = [
            ':pageId' => [$pageId, PDO::PARAM_INT],
            ':userId' => $userId === null ? [null, PDO::PARAM_NULL] : [$userId, PDO::PARAM_INT]
        ];

        try {
            // Exécute la requête et récupère les données
            $data = DatabaseConnection::executeQuery($sql, $params);

            // Vérifie si des données ont été récupérées
            if (empty($data)) {
                return [
                    'header_class' => 'Global_Header_Default',
                    'page_class' => 'Global_Body_Default',
                    'footer_class' => 'Global_Footer_Default',
                    'perm' => 0,
                    'moduleName' => 'default'
                ];
            }

            return [
                'header_class' => $data['header_class'] ?? 'Global_Header_Default',
                'page_class' => $data['page_class'] ?? 'Global_Body_Default',
                'footer_class' => $data['footer_class'] ?? 'Global_Footer_Default',
                'perm' => $data['perm'],
                'moduleName' => $data['moduleName'] ?? 'default'
            ];
        } catch (PDOException $e) {
            // Gestion des erreurs SQL
            error_log("Erreur lors de l'exécution de la requête SQL : " . $e->getMessage());
            return [];
        } catch (Exception $e) {
            // Gestion des erreurs générales
            error_log("Erreur : " . $e->getMessage());
            return [];
        }
    }

    /**
     * Vérifie si l'URL appartient à une page privée.
     *
     * @param string $url L'URL à vérifier.
     * @return bool True si l'URL est une page privée, sinon false.
     */
    private static function isPrivatePage(string $url): bool
    {
        return strpos($url, '/ErpApp') === 0;
    }

    /**
     * Génère la requête SQL pour les pages privées.
     *
     * @return string La requête SQL pour les pages privées.
     */
    private static function getPrivatePageSql(): string
    {
        return "
            SELECT 
                p.page_class AS page_class,
                h.header_class AS header_class,
                f.footer_class AS footer_class,
                COALESCE(p.perm, 0) AS perm,
                m.name AS moduleName
            FROM 
                Core__pages p
            LEFT JOIN 
                Core__headers h 
                ON p.Id_Core_headers = h.Id_Core_headers
            LEFT JOIN 
                Core__footers f 
                ON p.Id_Core_footers = f.Id_Core_footers
            LEFT JOIN 
                Core__modulePage mp 
                ON p.Id_Core_pages = mp.Id_Core_pages
            LEFT JOIN 
                Core__module m 
                ON mp.Id_moduleProject = m.Id_moduleProject
            LEFT JOIN 
                Users__userModulePerm ump 
                ON m.Id_moduleProject = ump.Id_moduleProject AND ump.Id_users = :userId
            WHERE 
                p.url_path = :link
                AND (
                    :userId IS NULL
                    OR m.active = 1 
                    OR ump.level IS NULL 
                    OR ump.level >= COALESCE(p.perm, 0)
                )
        ";
    }

    /**
     * Génère la requête SQL pour les pages publiques.
     *
     * @return string La requête SQL pour les pages publiques.
     */
    private static function getPublicPageSql(): string
    {
        return "
            SELECT 
                p.page_class AS page_class,
                h.header_class AS header_class,
                f.footer_class AS footer_class,
                COALESCE(p.perm, 0) AS perm,
                m.name AS moduleName
            FROM 
                Core__pages p
            LEFT JOIN 
                Core__headers h 
                ON p.Id_Core_headers = h.Id_Core_headers
            LEFT JOIN 
                Core__footers f 
                ON p.Id_Core_footers = f.Id_Core_footers
            LEFT JOIN 
                Core__modulePage mp 
                ON p.Id_Core_pages = mp.Id_Core_pages
            LEFT JOIN 
                Core__module m 
                ON mp.Id_moduleProject = m.Id_moduleProject
            LEFT JOIN 
                Users__userModulePerm ump 
                ON m.Id_moduleProject = ump.Id_moduleProject AND ump.Id_users = :userId
            WHERE 
                p.url_path = :link
                AND (
                    :userId IS NULL
                    OR m.active = 1 
                    OR ump.level IS NULL 
                    OR ump.level >= COALESCE(p.perm, 0)
                )
        ";
    }

    /**
     * Extrait l'identifiant de la page à partir de l'URL.
     *
     * @param string $url L'URL complète de la page.
     * @return int|null L'identifiant de la page ou null si l'extraction échoue.
     */
    private static function extractPageIdFromUrl(string $url): ?int
    {
        // Extraction de l'identifiant de la page depuis l'URL
        $parts = explode('/', trim($url, '/'));
        $id = end($parts);
        return is_numeric($id) ? (int) $id : null;
    }
}
