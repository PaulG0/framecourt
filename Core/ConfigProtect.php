<?php

namespace Core;

use Exception;

/**
 * Class ConfigProtect
 * Cette classe fournit des méthodes pour le hachage et le chiffrement des données
 * avec plusieurs niveaux de protection.
 */
class ConfigProtect
{
    private static $encryptionKey;
    private static $oldEncryptionKey;
    private static $encryptionMethod = 'aes-256-cbc';
    private static $bcryptCost = 12;

    /**
     * Constructeur de la classe ConfigProtect.
     * Initialise la clé de chiffrement à partir des variables d'environnement.
     *
     * @throws Exception Si la variable PROTECT_KEY n'est pas définie dans les variables d'environnement.
     */
    public function __construct()
    {
        self::init();
    }

    /**
     * Initialise la clé de chiffrement à partir des variables d'environnement.
     *
     * @throws Exception Si la variable PROTECT_KEY n'est pas définie dans les variables d'environnement.
     */
    private static function init()
    {
        if (!isset(self::$encryptionKey)) {
            // Vérifie si PROTECT_KEY est défini dans les variables d'environnement
            $protectKey = getenv('PROTECT_KEY');

            if (!$protectKey) {
                // Génère une nouvelle clé de chiffrement si PROTECT_KEY n'est pas défini
                $protectKey = self::generateEncryptionKey();
                self::setEncryptionKey($protectKey); // Enregistre la clé dans les variables d'environnement et .env
            }

            // Utilisation de la clé pour l'initialisation
            self::$encryptionKey = hash('sha256', $protectKey);
        }
    }

    /**
     * Génère une nouvelle clé de chiffrement aléatoire.
     *
     * @return string Clé de chiffrement générée.
     */
    private static function generateEncryptionKey()
    {
        return bin2hex(random_bytes(32)); // Génère une clé de 256 bits (32 octets)
    }

    /**
     * Hash une donnée en utilisant bcrypt.
     *
     * @param mixed $data Donnée à hasher.
     * @return string Hash bcrypt de la donnée.
     */
    public static function hashData($data)
    {
        return password_hash($data, PASSWORD_BCRYPT, ['cost' => self::$bcryptCost]);
    }

    /**
     * Vérifie si une donnée correspond à un hash bcrypt donné.
     *
     * @param mixed $data Donnée à vérifier.
     * @param string $hash Hash bcrypt à vérifier.
     * @return bool True si la donnée correspond au hash, sinon False.
     */
    public static function verifyHash($data, $hash)
    {
        return password_verify($data, $hash);
    }

    /**
     * Chiffre une donnée en utilisant AES-256-CBC.
     *
     * @param mixed $data Donnée à chiffrer.
     * @return string Donnée chiffrée en base64.
     * @throws Exception En cas d'erreur lors du chiffrement.
     */
    public static function encryptData($data)
    {
        if (!isset(self::$encryptionKey)) {
            self::init();
        }

        $ivLength = openssl_cipher_iv_length(self::$encryptionMethod);
        $iv = random_bytes($ivLength);
        $payloadJson = json_encode($data);
        $encrypted = openssl_encrypt($payloadJson, self::$encryptionMethod, self::$encryptionKey, 0, $iv);
        
        // Calcul du HMAC d'intégrité
        $mac = hash_hmac('sha256', $encrypted . $iv, self::$encryptionKey);
        return base64_encode($encrypted . '::' . base64_encode($iv) . '::' . $mac);
    }

    /**
     * Déchiffre une donnée chiffrée avec AES-256-CBC et vérification HMAC.
     *
     * @param string $encryptedData Donnée chiffrée en base64.
     * @return mixed Donnée déchiffrée.
     * @throws Exception En cas d'erreur lors du déchiffrement.
     */
    public static function decryptData($encryptedData)
    {
        // ✅ Assure-toi que la clé de chiffrement est bien initialisée
        if (!isset(self::$encryptionKey)) {
            self::init();
        }

        // ✅ Vérifie que la donnée est valide
        if (empty($encryptedData) || !is_string($encryptedData)) {
            throw new \Exception("Donnée chiffrée invalide ou vide.");
        }

        // ✅ Décode le Base64
        $decoded = base64_decode($encryptedData, true);
        if ($decoded === false) {
            throw new \Exception("Impossible de décoder la donnée Base64.");
        }

        // ✅ Découpe en trois parties : contenu chiffré, IV et MAC (ou 2 parties pour rétro-compatibilité)
        $parts = explode('::', $decoded);
        if (count($parts) === 3) {
            [$encrypted, $encodedIv, $mac] = $parts;
            $iv = base64_decode($encodedIv);
            $expectedMac = hash_hmac('sha256', $encrypted . $iv, self::$encryptionKey);
            if (!hash_equals($expectedMac, $mac)) {
                throw new \Exception("Intégrité compromise : signature HMAC invalide.");
            }
        } elseif (count($parts) === 2) {
            [$encrypted, $iv] = $parts;
        } else {
            throw new \Exception("Format de donnée chiffrée invalide.");
        }

        // ✅ Vérifie la longueur du vecteur d’initialisation (IV)
        if (strlen($iv) !== openssl_cipher_iv_length(self::$encryptionMethod)) {
            throw new \Exception("IV invalide ou corrompu.");
        }

        // ✅ Déchiffre
        $decrypted = openssl_decrypt(
            $encrypted,
            self::$encryptionMethod,
            self::$encryptionKey,
            0,
            $iv
        );

        if ($decrypted === false) {
            throw new \Exception("Échec du déchiffrement. Clé incorrecte ou données corrompues.");
        }

        // ✅ Décodage JSON sécurisé (au lieu de unserialize)
        $jsonData = json_decode($decrypted, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $jsonData;
        }

        return $decrypted;
    }


    /**
     * Définit la clé de chiffrement.
     *
     * @param string $key Clé de chiffrement à définir.
     */
    private static function setEncryptionKey($key)
    {
        // Sauvegarde l'ancienne clé
        self::$oldEncryptionKey = getenv('PROTECT_KEY');
        if (self::$oldEncryptionKey) {
            putenv('OLD_PROTECT_KEY=' . self::$oldEncryptionKey);
            $_ENV['OLD_PROTECT_KEY'] = self::$oldEncryptionKey;
            $_SERVER['OLD_PROTECT_KEY'] = self::$oldEncryptionKey;
            self::updateEnvFile('OLD_PROTECT_KEY', self::$oldEncryptionKey);
        }

        // Écrire la nouvelle clé de chiffrement dans les variables d'environnement
        putenv('PROTECT_KEY=' . $key);
        $_ENV['PROTECT_KEY'] = $key;
        $_SERVER['PROTECT_KEY'] = $key;
        self::updateEnvFile('PROTECT_KEY', $key);
    }

    /**
     * Met à jour une variable dans le fichier .env.
     *
     * @param string $key Nom de la variable.
     * @param string $value Valeur de la variable.
     */
    private static function updateEnvFile($key, $value)
    {
        $path = BASE_DIR . '/.env';
        $envContents = file_get_contents($path);

        if (strpos($envContents, $key) !== false) {
            // Mise à jour de la valeur existante
            $envContents = preg_replace("/^$key=.*$/m", "$key=$value", $envContents);
        } else {
            // Ajout de la nouvelle variable à la fin du fichier
            $envContents .= "\n$key=$value";
        }

        file_put_contents($path, $envContents);
    }

    /**
     * Restaure l'ancienne clé de chiffrement.
     */
    public static function restoreOldEncryptionKey()
    {
        if (isset(self::$oldEncryptionKey)) {
            self::setEncryptionKey(self::$oldEncryptionKey);
        }
    }

    /**
     * Obtient la clé de chiffrement.
     *
     * @return string Clé de chiffrement actuelle.
     */
    public static function getEncryptionKey()
    {
        return self::$encryptionKey;
    }

    /**
     * Définit la clé de chiffrement dans la session.
     *
     * @param string $key Clé de chiffrement à définir.
     */
    public static function setSessionEncryptionKey($key)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['ENCRYPTION_KEY'] = $key;
    }

    /**
     * Récupère la clé de chiffrement depuis la session.
     *
     * @return string|null Clé de chiffrement depuis la session ou null si non définie.
     */
    public static function getSessionEncryptionKey()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return $_SESSION['ENCRYPTION_KEY'] ?? null;
    }

    public static function boot()
    {
        if (!isset(self::$encryptionKey)) {
            self::init();
        }
    }
}
