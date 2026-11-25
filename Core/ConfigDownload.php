<?php

namespace Core;

use PDO;
use Exception;
use Core\ConfigUser;
use Core\ConfigProtect;
use Core\DatabaseConnection;

class ConfigDownload
{

    /** 
     * Durée de validité des liens de téléchargement en secondes (ici : 1 heure)
     */
    private static int $EXPIRATION_DELAY = 3600;
    /** 
     * Vérifie si un utilisateur est autorisé à télécharger un fichier.
     * Nécessite que la session soit valide et que le token soit correct.
     *
     * @return bool
     */
    public static function checkUserAccess(): bool
    {
        // Vérifie la session et le cookie via ConfigUser
        return ConfigUser::validateSessionAndCookie();
    }




    /**
     * Lit et envoie un fichier par blocs (pour éviter les dépassements de mémoire).
     *
     * @param string $filename Chemin complet du fichier
     * @param bool $retbytes Retourner le nombre d’octets lus (facultatif)
     * @return bool|int
     */
    private static function readFileChunked(string $filename, bool $retbytes = true)
    {
        $chunksize = 8 * 1024 * 1024; // 8 MB par bloc
        $buffer = '';
        $cnt = 0;

        $handle = fopen($filename, 'rb');
        if ($handle === false) {
            return false;
        }

        while (!feof($handle)) {
            $buffer = fread($handle, $chunksize);
            echo $buffer;
            ob_flush();
            flush();

            if ($retbytes) {
                $cnt += strlen($buffer);
            }
        }

        fclose($handle);
        return $retbytes ? $cnt : true;
    }

    /**
     * Génère un lien de téléchargement sécurisé avec un token chiffré.
     *
     * @param string $fileKey Clé du fichier
     * @return string URL sécurisée prête à l’emploi
     */
    public static function generateSecureDownloadUrl(string $fileKey): string
    {
        $protectedKey = ConfigProtect::encryptData($fileKey);
        $encodedKey = urlencode($protectedKey);
        return $_ENV['DOWNLOAD_URL'] . "/" . $encodedKey;
    }

    /**
     * Déchiffre la clé de téléchargement sécurisée.
     *
     * @param string $encodedKey Clé chiffrée reçue depuis l’URL
     * @return string|null Clé réelle du fichier ou null si invalide
     */
    /**
     * Décode et valide une clé sécurisée.
     */
    public static function decodeSecureKey(string $encodedKey): ?string
    {
        // Décodage Base64
        $decodedJson = base64_decode(strtr($encodedKey, '-_', '+/'));
        $data = json_decode($decodedJson, true);

        if (!is_array($data) || !isset($data['key'], $data['sig'], $data['ts'])) {
            return null;
        }

        // Vérification signature
        ConfigProtect::boot();
        $secret = ConfigProtect::getEncryptionKey();
        if (empty($secret)) {
            error_log("Clé secrète de signature introuvable.");
            return null;
        }

        $expectedSig = hash_hmac('sha256', json_encode([
            'key' => $data['key'],
            'ts'  => $data['ts'],
        ]), $secret);

        if (!hash_equals($expectedSig, $data['sig'])) {
            error_log("Signature invalide pour la clé de téléchargement");
            return null;
        }

        // Vérification expiration
        if ((time() - $data['ts']) > self::$EXPIRATION_DELAY) {
            error_log("Lien expiré");
            return null;
        }

        // ✅ Retourne la clé de fichier valide
        return $data['key'];
    }

    /**
     * Télécharge un fichier à partir d’une clé unique (file_key).
     * Cette méthode gère la sécurité, la validation et l’envoi du fichier.
     *
     * @param string $fileKey Clé unique du fichier (ex: sha1 généré à l’upload)
     * @return void
     */
    /*  public static function downloadFile(string $fileKey)
    {
        // Vérifie que l’utilisateur est connecté
        if (!ConfigUser::validateSessionAndCookie()) {
            http_response_code(403);
            echo "Accès refusé.";
            exit;
        }

        // Recherche du fichier en base
        $sql = "SELECT name, private_name FROM Business__project_file WHERE file_key = :fileKey";
        $params = [':fileKey' => [$fileKey, \PDO::PARAM_STR]];
        $stmt = DatabaseConnection::executeQuery($sql, $params, 'fetch');

        if (!$stmt) {
            http_response_code(404);
            echo "Fichier introuvable.";
            exit;
        }

        $filePath = BASE_DIR . "/upload/business/" . $stmt['private_name'];

        if (!file_exists($filePath)) {
            http_response_code(404);
            echo "Fichier manquant sur le serveur.";
            exit;
        }

        // Force le téléchargement
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($stmt['name']) . '"');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    }*/

    public static function downloadFile(string $fileKey, string $moduleName = 'Global', bool $inline = false)
    {
        // Vérifie session utilisateur
        if (!ConfigUser::validateSessionAndCookie()) {
            http_response_code(403);
            echo "Accès refusé.";
            exit;
        }

        // Détermination de la table et du chemin selon le module
        switch (strtolower($moduleName)) {
            case 'business':
                $table = "Business__project_file";
                $path = BASE_DIR . "/Data/Business/Files/";
                break;

            case 'global':
            default:
                $table = "Global__file";
                $path = BASE_DIR . "/Data/Global/Files/";
                break;
        }

        // 🔎 Recherche du fichier dans la base
        $sql = "SELECT name, private_name FROM {$table} WHERE file_key = :fileKey LIMIT 1";
        $params = [':fileKey' => [$fileKey, \PDO::PARAM_STR]];
        $stmt = \Core\DatabaseConnection::executeQuery($sql, $params, 'fetch');

        if (!$stmt) {
            http_response_code(404);
            echo "Fichier introuvable dans la base de données.";
            exit;
        }

        $filePath = $path . $stmt['private_name'];

        // 🔐 Vérifie que le fichier existe physiquement
        if (!file_exists($filePath)) {
            http_response_code(404);
            echo "Fichier manquant sur le serveur.";
            exit;
        }

        $safeFilename = basename($stmt['name']);
        if ($inline) {
            $ext = strtolower(pathinfo($safeFilename, PATHINFO_EXTENSION));
            $mimeMap = [
                'pdf'  => 'application/pdf',
                'png'  => 'image/png',
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'gif'  => 'image/gif',
                'webp' => 'image/webp',
                'txt'  => 'text/plain; charset=utf-8',
                'csv'  => 'text/csv; charset=utf-8',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'xls'  => 'application/vnd.ms-excel',
            ];
            $contentType = $mimeMap[$ext] ?? (function_exists('mime_content_type') ? (mime_content_type($filePath) ?: 'application/octet-stream') : 'application/octet-stream');
            header('Content-Type: ' . $contentType);
            header('Content-Disposition: inline; filename="' . $safeFilename . '"');
        } else {
            // 🔽 Force le téléchargement
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
        }
        header('Content-Length: ' . filesize($filePath));

        // Lecture du fichier par bloc
        self::readFileChunked($filePath);
        exit;
    }


    public function getDownloadSecureLink(string $file_key)
    {
        // Vérifie la session utilisateur
        if (!ConfigUser::validateSessionAndCookie()) {
            http_response_code(403);
            echo json_encode(["error" => "Accès refusé"]);
            return;
        }

        // Génère un token sécurisé (clé temporaire encodée)
        $encodedKey = ConfigProtect::encryptData([
            'file_key' => $file_key,
            'timestamp' => time(),
            'user_id' => $_SESSION['user_id']
        ]);

        $secureUrl = $_ENV['DOWNLOAD_URL'] . '/' . urlencode($encodedKey);

        echo json_encode(['secure_url' => $secureUrl]);
    }


    public static function generateSecureDownloadLink(string $fileKey, string $moduleName = 'Global'): ?string
    {
        if (empty($fileKey)) return null;

        $encodedKey = self::encodeSecureKey($fileKey);
        return $_ENV['DOWNLOAD_URL'] . '/' . $moduleName . '/' . $encodedKey;
    }


    public static function encodeSecureKey(string $fileKey): string
    {
        $payload = [
            'key' => $fileKey,
            'ts'  => time(),
        ];

        // Signature HMAC pour éviter la falsification
        ConfigProtect::boot();
        $secret = ConfigProtect::getEncryptionKey();
        $payload['sig'] = hash_hmac('sha256', json_encode($payload), $secret);

        // Encodage final
        return rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
    }
}
