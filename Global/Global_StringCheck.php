<?php

namespace Global;

use Stringable;

class Global_StringInteract
{
    /**
     * Sécurise une chaîne pour éviter les injections XSS.
     *
     * @param string $data La chaîne à sécuriser.
     * @return string La chaîne sécurisée.
     */
    public static function StringVerifContent(string $data): string
    {
        $data = htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $data = strip_tags($data);
        return $data;
    }

    /**
     * Échappe les caractères spéciaux pour une requête SQL.
     *
     * @param string $data La chaîne à échapper.
     * @param \PDO $pdo Instance PDO pour l'échappement.
     * @return string La chaîne échappée.
     */
    public static function escapeForSQL(string $data, \PDO $pdo): string
    {
        return $pdo->quote($data);
    }

    /**
     * Transforme une chaîne en slug (format URL friendly).
     *
     * @param string $data La chaîne à transformer.
     * @return string Le slug généré.
     */
    public static function toSlug(string $data): string
    {
        $data = iconv('UTF-8', 'ASCII//TRANSLIT', $data);
        $data = preg_replace('/[^a-zA-Z0-9]+/', '-', strtolower($data));
        return trim($data, '-');
    }

    /**
     * Vérifie si une chaîne est un email valide.
     *
     * @param string $email L'email à vérifier.
     * @return bool `true` si l'email est valide, sinon `false`.
     */
    public static function isValidEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Vérifie si une chaîne est une URL valide.
     *
     * @param string $url L'URL à vérifier.
     * @return bool `true` si l'URL est valide, sinon `false`.
     */
    public static function isValidURL(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Vérifie si une chaîne est un JSON valide.
     *
     * @param string $data La chaîne à vérifier.
     * @return bool `true` si la chaîne est un JSON valide, sinon `false`.
     */
    public static function isValidJSON(string $data): bool
    {
        json_decode($data);
        return json_last_error() === JSON_ERROR_NONE;
    }

    /**
     * Formate un numéro de téléphone en respectant un modèle donné.
     *
     * @param string $phone Le numéro de téléphone brut.
     * @return string Le numéro formaté.
     */
    public static function formatPhone(string $phone): string
    {
        // Supprime tout sauf les chiffres
        $phone = preg_replace('/\D/', '', $phone);
        return preg_replace('/^(\d{3})(\d{3})(\d{4})$/', '($1) $2-$3', $phone);
    }
}