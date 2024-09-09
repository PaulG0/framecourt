<?php

namespace Core;

use Standard\Standard_statusCode;

/**
 * Classe ConfigAjax
 * 
 * Cette classe de base est utilisée pour traiter les requêtes AJAX.
 * Elle vérifie les permissions, gère les arguments des requêtes et invoque les méthodes associées.
 */
class ConfigAjax
{
    /**
     * @var array $ListRequest La liste des requêtes définies pour cette classe.
     */
    protected $ListRequest = [];

    /**
     * Fonction principale pour traiter les requêtes AJAX.
     * 
     * @param string $action L'action à exécuter.
     * @param array $request Les paramètres de la requête (GET, POST, etc.).
     * @return Standard_statusCode Le statut et les données de la réponse.
     */
    public function handleRequest(string $action, array $request) : Standard_statusCode
    {
        // Vérifie si l'action existe dans ListRequest
        if (!isset($this->ListRequest[$action])) {
            return new Standard_statusCode(['error' => 'Invalid action'], 404);
        }

        $requestConfig = $this->ListRequest[$action];
        
        // Vérifie les permissions (exemple simple, à adapter à votre logique)
        if (!$this->checkPermissions($requestConfig['Perm'])) {
            return new Standard_statusCode(['error' => 'Permission denied'], 403);
        }

        // Collecte les arguments attendus
        $args = [];
        foreach ($requestConfig['argument'] as $argConfig) {
            $method = $argConfig[0];
            $varName = $argConfig[1];
            $argOptions = $argConfig[2];

            // Récupère la valeur depuis la méthode appropriée (POST, GET, etc.)
            $value = $this->getRequestValue($method, $varName, $request);

            // Vérifie si la valeur est définie, sinon applique la valeur par défaut si disponible
            if ($value === null && isset($argOptions['default'])) {
                $value = $argOptions['default'];
            }

            // Valide le type si défini dans les options (simplifié ici, peut être étendu)
            if (isset($argOptions['type']) && !$this->validateType($value, $argOptions['type'])) {
                return new Standard_statusCode(['error' => "Invalid type for $varName"], 400);
            }

            $args[] = $value;
        }

        // Appelle la méthode correspondante
        return call_user_func_array([$this, $action], $args);
    }

    /**
     * Vérifie les permissions de l'utilisateur.
     * 
     * @param int $requiredPerm Le niveau de permission requis.
     * @return bool Vrai si les permissions sont suffisantes, sinon faux.
     */
    protected function checkPermissions(int $requiredPerm) : bool
    {
        // Exemple simple : à remplacer par une logique réelle de gestion des permissions
        return true;
    }

    /**
     * Récupère la valeur de la requête en fonction de la méthode HTTP (POST, GET, etc.).
     * 
     * @param string $method La méthode (POST, GET, etc.).
     * @param string $varName Le nom de la variable à récupérer.
     * @param array $request Les données de la requête.
     * @return mixed La valeur de la variable ou null si non trouvée.
     */
    protected function getRequestValue(string $method, string $varName, array $request)
    {
        return $request[$method][$varName] ?? null;
    }

    /**
     * Valide le type de la variable.
     * 
     * @param mixed $value La valeur à valider.
     * @param string $expectedType Le type attendu (text, mail, etc.).
     * @return bool Vrai si le type est valide, sinon faux.
     */
    protected function validateType($value, string $expectedType) : bool
    {
        switch ($expectedType) {
            case 'text':
                return is_string($value);
            case 'mail':
                return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
            // Ajouter plus de types si nécessaire (nombre, URL, etc.)
            default:
                return false;
        }
    }
}
