<?php
namespace Core;

use Standard\Standard_statusCode;
use Core\ConfigUser;

class ConfigAjax
{
    protected array $ListRequest = [];

    /**
     * Gère la requête HTTP entrante.
     */
    public function handleRequest()
    {
        // Récupérer l'URI demandée
        $uri = $_SERVER['REQUEST_URI'];

        // Vérifier que l'URL contient bien la base de l'URL AJAX
        if (strpos($uri, $_ENV['AJAX_URL']) != 0) {
            $this->sendResponse(new Standard_statusCode(400, ['error' => 'Invalid AJAX URL']));
            return;
        }

        // Retirer la base AJAX URL de l'URI pour obtenir seulement le chemin
        $parsedUrl = str_replace($_ENV['AJAX_URL'], '', $uri);
        $parsedUrl = parse_url($parsedUrl, PHP_URL_PATH);

        // Découper l'URI pour obtenir le module et l'action (nomdedomaine/ajax/module/action)
        $parts = explode('/', trim($parsedUrl, '/'));

        // Débogage: afficher les parties de l'URI pour vérification
        error_log('URI Parts: ' . print_r($parts, true));

        // S'assurer que la structure de l'URL est valide (au moins 2 parties: module et action)
        if (count($parts) < 2 || empty($parts[0]) || empty($parts[1])) {
            $this->sendResponse(new Standard_statusCode(400, ['error' => 'Invalid URL structure']));
            return;
        }

        // Récupérer le module et l'action
        $moduleName = $parts[1]; 
        $action = $parts[2];

        // Débogage: afficher le module et l'action
        error_log("Module: $moduleName, Action: $action");

        // Valider l'action
        if (!$action || !isset($this->ListRequest[$action])) {
            $this->sendResponse(new Standard_statusCode(400, ['error' => 'Action not specified or invalid']));
            return;
        }

        $config = $this->ListRequest[$action];

        // Gérer la méthode HTTP autorisée en fonction de 'Receive'
        $allowedMethod = $config['Receive'] ?? ['GET', 'POST'];
        $allowedMethods = is_array($allowedMethod) ? $allowedMethod : [$allowedMethod];

        // Vérifier si la méthode HTTP est autorisée
        $method = $_SERVER['REQUEST_METHOD'];
        if (!in_array($method, $allowedMethods)) {
            $this->sendResponse(new Standard_statusCode(403, ['error' => 'Method not allowed']));
            return;
        }

        // Vérifier les permissions
        $perm = $config['Perm'] ?? 0;
        if ($perm > 0 && !ConfigUser::validateSessionAndCookie()) {
            $this->sendResponse(new Standard_statusCode(403, ['error' => 'Forbidden']));
            return;
        }

        // Récupérer les arguments et appeler la méthode
        $args = $this->getArguments($config['argument'], $method);
        if ($args === false) {
            $this->sendResponse(new Standard_statusCode(400, ['error' => 'Invalid arguments', 'argument' => $args]));
            return;
        }

        // Appeler la fonction si elle existe
        if (method_exists($this, $action)) {
            $response = call_user_func_array([$this, $action], $args);
            if (!$response instanceof Standard_statusCode) {
                $this->sendResponse(new Standard_statusCode(500, ['error' => 'Internal Server Error']));
            } else {
                $this->sendResponse($response);
            }
        } else {
            $this->sendResponse(new Standard_statusCode(404, ['error' => 'Action not found']));
        }
    }

    /**
     * Récupère les arguments pour la fonction en fonction de la méthode HTTP.
     *
     * @param array $configArguments La configuration des arguments.
     * @param string $method La méthode HTTP (GET ou POST).
     * @return array|false Les arguments pour la fonction ou false en cas d'erreur.
     */
    private function getArguments(array $configArguments, string $method)
    {
        $args = [];
        $input = ($method === 'POST') ? $_POST : $_GET;

        foreach ($configArguments as $argConfig) {
            list($name, $typeOptions) = $argConfig;
            $type = $typeOptions['type'] ?? 'text';
            $defaultValue = $typeOptions['default'] ?? null;

            if (isset($input[$name])) {
                $value = $input[$name];
                if (!$this->validateType($value, $type)) {
                    return false;
                }
            } else {
                if ($defaultValue === null) {
                    return false; // Un argument requis est manquant
                }
                $value = $defaultValue;
                if (!$this->validateType($value, $type)) {
                    return false;
                }
            }

            $args[] = $value;
        }

        return $args;
    }

    /**
     * Valide le type d'une valeur en fonction du type spécifié.
     *
     * @param mixed $value La valeur à valider.
     * @param string $type Le type attendu.
     * @return bool True si la valeur est valide, sinon false.
     */
    protected function validateType($value, string $type): bool
    {
        switch ($type) {
            case 'text':
                return is_string($value);
            case 'number':
                return is_numeric($value);
            case 'mail':
                return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
            default:
                return true;
        }
    }

    /**
     * Envoie une réponse JSON avec un code de statut HTTP.
     *
     * @param Standard_statusCode $statusCode L'objet de statut à envoyer.
     */
    protected function sendResponse(Standard_statusCode $statusCode)
    {
        http_response_code($statusCode->getCode());
        echo $statusCode->toJson();
        exit;
    }
}
?>
