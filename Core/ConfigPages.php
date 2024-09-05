<?php

namespace Core;

use PDO;
use PDOException;

class ConfigPages
{
    /**
     * Crée une nouvelle page dans la base de données.
     *
     * @param string $urlPath Chemin URL de la page
     * @param string $pagePath Chemin du fichier de la page
     * @param int|null $headerId ID de l'en-tête associé (peut être null)
     * @param int|null $footerId ID du pied de page associé (peut être null)
     * @param int $moduleId ID du module associé
     * @param int $perm Niveau de permission requis
     * @return bool Succès ou échec de l'opération
     */
    public function createPage(
        string $urlPath,
        string $pagePath,
        ?int $headerId,
        ?int $footerId,
        int $moduleId,
        int $perm
    ): bool {
        $sql = "INSERT INTO Core__pages (url_path, page_path, Id_Core_headers, Id_Core_footers, Id_moduleProject, perm, date_created, date_last_modified)
                VALUES (:urlPath, :pagePath, :headerId, :footerId, :moduleId, :perm, NOW(), NOW())";

        $params = [
            ':urlPath' => [$urlPath, PDO::PARAM_STR],
            ':pagePath' => [$pagePath, PDO::PARAM_STR],
            ':headerId' => [$headerId, PDO::PARAM_INT],
            ':footerId' => [$footerId, PDO::PARAM_INT],
            ':moduleId' => [$moduleId, PDO::PARAM_INT],
            ':perm' => [$perm, PDO::PARAM_INT]
        ];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la création de la page : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Met à jour les informations d'une page dans la base de données.
     *
     * @param int $pageId ID de la page à mettre à jour
     * @param string $pagePath Nouveau chemin du fichier de la page
     * @param int|null $headerId Nouveau ID de l'en-tête associé (peut être null)
     * @param int|null $footerId Nouveau ID du pied de page associé (peut être null)
     * @param int $moduleId Nouveau ID du module associé
     * @param int $perm Nouveau niveau de permission requis
     * @return bool Succès ou échec de la mise à jour
     */
    public function updatePage(
        int $pageId,
        string $pagePath,
        ?int $headerId,
        ?int $footerId,
        int $moduleId,
        int $perm
    ): bool {
        $dateLastModified = date('Y-m-d H:i:s');

        $sql = "UPDATE Core__pages 
                SET page_path = :pagePath, 
                    Id_Core_headers = :headerId, 
                    Id_Core_footers = :footerId, 
                    Id_moduleProject = :moduleId, 
                    perm = :perm, 
                    date_last_modified = :dateLastModified
                WHERE Id_page = :pageId";

        $params = [
            ':pagePath' => [$pagePath, PDO::PARAM_STR],
            ':headerId' => [$headerId, PDO::PARAM_INT],
            ':footerId' => [$footerId, PDO::PARAM_INT],
            ':moduleId' => [$moduleId, PDO::PARAM_INT],
            ':perm' => [$perm, PDO::PARAM_INT],
            ':dateLastModified' => [$dateLastModified, PDO::PARAM_STR],
            ':pageId' => [$pageId, PDO::PARAM_INT]
        ];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la mise à jour de la page : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Supprime une page de la base de données.
     *
     * @param int $pageId ID de la page à supprimer
     * @return bool Succès ou échec de la suppression
     */
    public function deletePage(int $pageId): bool
    {
        $sql = "DELETE FROM Core__pages WHERE Id_page = :pageId";
        $params = [':pageId' => [$pageId, PDO::PARAM_INT]];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la suppression de la page : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère les informations d'une page à partir de son ID.
     *
     * @param int $pageId ID de la page
     * @return array|null Informations de la page ou null si non trouvé
     */
    public function getPageById(int $pageId): ?array
    {
        $sql = "SELECT * FROM Core__pages WHERE Id_page = :pageId";
        $params = [':pageId' => [$pageId, PDO::PARAM_INT]];

        try {
            $result = DatabaseConnection::executeQuery($sql, $params);
            return $result ?: null;
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération de la page : " . $e->getMessage());
            return null;
        }
    }

    /**
     * Crée un nouvel en-tête dans la base de données.
     *
     * @param string $path Chemin du fichier de l'en-tête
     * @return bool Succès ou échec de l'opération
     */
    public function createHeader(string $path): bool
    {
        $sql = "INSERT INTO Core__headers (path, active, date_created, date_last_modified)
                VALUES (:path, 1, NOW(), NOW())";

        $params = [':path' => [$path, PDO::PARAM_STR]];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la création de l'en-tête : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Met à jour les informations d'un en-tête dans la base de données.
     *
     * @param int $headerId ID de l'en-tête à mettre à jour
     * @param string $path Nouveau chemin du fichier de l'en-tête
     * @return bool Succès ou échec de la mise à jour
     */
    public function updateHeader(int $headerId, string $path): bool
    {
        $dateLastModified = date('Y-m-d H:i:s');

        $sql = "UPDATE Core__headers 
                SET path = :path, 
                    date_last_modified = :dateLastModified
                WHERE Id_Core_headers = :headerId";

        $params = [
            ':path' => [$path, PDO::PARAM_STR],
            ':dateLastModified' => [$dateLastModified, PDO::PARAM_STR],
            ':headerId' => [$headerId, PDO::PARAM_INT]
        ];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la mise à jour de l'en-tête : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Supprime un en-tête de la base de données.
     *
     * @param int $headerId ID de l'en-tête à supprimer
     * @return bool Succès ou échec de la suppression
     */
    public function deleteHeader(int $headerId): bool
    {
        $sql = "DELETE FROM Core__headers WHERE Id_Core_headers = :headerId";
        $params = [':headerId' => [$headerId, PDO::PARAM_INT]];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la suppression de l'en-tête : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère les informations d'un en-tête à partir de son ID.
     *
     * @param int $headerId ID de l'en-tête
     * @return array|null Informations de l'en-tête ou null si non trouvé
     */
    public function getHeaderById(int $headerId): ?array
    {
        $sql = "SELECT * FROM Core__headers WHERE Id_Core_headers = :headerId";
        $params = [':headerId' => [$headerId, PDO::PARAM_INT]];

        try {
            $result = DatabaseConnection::executeQuery($sql, $params);
            return $result ?: null;
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération de l'en-tête : " . $e->getMessage());
            return null;
        }
    }

    /**
     * Crée un nouveau pied de page dans la base de données.
     *
     * @param string $path Chemin du fichier du pied de page
     * @return bool Succès ou échec de l'opération
     */
    public function createFooter(string $path): bool
    {
        $sql = "INSERT INTO Core__footers (path, active, date_created, date_last_modified)
                VALUES (:path, 1, NOW(), NOW())";

        $params = [':path' => [$path, PDO::PARAM_STR]];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la création du pied de page : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Met à jour les informations d'un pied de page dans la base de données.
     *
     * @param int $footerId ID du pied de page à mettre à jour
     * @param string $path Nouveau chemin du fichier du pied de page
     * @return bool Succès ou échec de la mise à jour
     */
    public function updateFooter(int $footerId, string $path): bool
    {
        $dateLastModified = date('Y-m-d H:i:s');

        $sql = "UPDATE Core__footers 
                SET path = :path, 
                    date_last_modified = :dateLastModified
                WHERE Id_Core_footers = :footerId";

        $params = [
            ':path' => [$path, PDO::PARAM_STR],
            ':dateLastModified' => [$dateLastModified, PDO::PARAM_STR],
            ':footerId' => [$footerId, PDO::PARAM_INT]
        ];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la mise à jour du pied de page : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Supprime un pied de page de la base de données.
     *
     * @param int $footerId ID du pied de page à supprimer
     * @return bool Succès ou échec de la suppression
     */
    public function deleteFooter(int $footerId): bool
    {
        $sql = "DELETE FROM Core__footers WHERE Id_Core_footers = :footerId";
        $params = [':footerId' => [$footerId, PDO::PARAM_INT]];

        try {
            DatabaseConnection::executeQuery($sql, $params);
            return true;
        } catch (PDOException $e) {
            error_log("Erreur lors de la suppression du pied de page : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère les informations d'un pied de page à partir de son ID.
     *
     * @param int $footerId ID du pied de page
     * @return array|null Informations du pied de page ou null si non trouvé
     */
    public function getFooterById(int $footerId): ?array
    {
        $sql = "SELECT * FROM Core__footers WHERE Id_Core_footers = :footerId";
        $params = [':footerId' => [$footerId, PDO::PARAM_INT]];

        try {
            $result = DatabaseConnection::executeQuery($sql, $params);
            return $result ?: null;
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération du pied de page : " . $e->getMessage());
            return null;
        }
    }
}

?>
