<?php

namespace Core;

use Core\ConfigUser;
use Core\GlobalCore;
use Standard\Standard_statusCode;

class ConfigAjax
{
    protected array $ListRequest = [];

    /**
     * Gère la requête HTTP entrante.
     */
    public function handleRequest()
    {
        // Récupérer l'URI demandée
        $uri = GlobalCore::getFullUrl();

        // Vérifier que l'URL contient bien la base de l'URL AJAX
        if (strpos($uri, $_ENV['AJAX_URL']) !== 0) {
            $this->sendResponse(new Standard_statusCode(400, ['error' => 'Invalid AJAX URL']));
            return;
        }

        // Retirer la base AJAX URL de l'URI pour obtenir seulement le chemin
        $parsedUrl = str_replace($_ENV['AJAX_URL'], '', $uri);
        $parsedUrl = parse_url($parsedUrl, PHP_URL_PATH);

        // Découper l'URI pour obtenir le module et l'action
        $parts = explode('/', trim($parsedUrl, '/'));

        // S'assurer que la structure de l'URL est valide
        if (count($parts) < 2 || empty($parts[0]) || empty($parts[1])) {
            $this->sendResponse(new Standard_statusCode(400, ['error' => 'Invalid URL structure']));
            return;
        }

        // Récupérer le module et l'action
        $moduleName = $parts[0];
        $action = $parts[1];

        // Valider l'action
        if (!isset($this->ListRequest[$action])) {
            $this->sendResponse(new Standard_statusCode(400, ['error' => 'Action not specified or invalid']));
            return;
        }

        $config = $this->ListRequest[$action];

        // Gérer la méthode HTTP autorisée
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
        if ($perm > 0) {
            if (!ConfigUser::validateSessionAndCookie()) {
                $this->sendResponse(new Standard_statusCode(401, ['error' => 'Unauthorized: Authentication required']));
                return;
            }

            $userPerm = ConfigUser::getUserPerm();
            if ($userPerm < $perm) {
                $this->sendResponse(new Standard_statusCode(403, ['error' => 'Forbidden: Insufficient permissions']));
                return;
            }
        }

        // Récupérer les arguments
        $args = $this->getArguments($config['argument'], $method);
        // Juste avant de vérifier les arguments
        error_log('Arguments to validate: ' . print_r($config['argument'], true));

        if (($args == false && count($config['argument']) > 0)) {
            $this->sendResponse(new Standard_statusCode(400, ['error' => 'Invalid arguments']));
            return;
        }

        // Appeler la fonction si elle existe
        if (method_exists($this, $action)) {
            // Assurez-vous que $args est un tableau indexé
            $response = call_user_func_array([$this, $action], array_values($args));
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
     * @param string $method La méthode HTTP (GET, POST, PUT, PATCH, DELETE, TRACE, OPTIONS, HEAD).
     * @return array|false Les arguments pour la fonction ou false en cas d'erreur.
     */
    private function getArguments(array $configArguments, string $method)
    {
        error_log('Method: ' . $method);
        error_log('Config Arguments: ' . print_r($configArguments, true));

        // Si aucune argument n'est requis, retourner un tableau vide
        if (empty($configArguments)) {
            return []; // Aucune argument n'est requis
        }

        $args = [];
        $input = $this->getInputData($method);

        error_log('Input Data: ' . print_r($input, true)); // Affiche les données reçues

        // Gestion des données d'entrée
        if ($input === false || !is_array($input)) {
            error_log("Invalid input received.");
            return false; // Méthode HTTP non supportée ou entrée non valide
        }

        foreach ($configArguments as $argConfig) {
            list($name, $typeOptions) = $argConfig;
            $type = $typeOptions['type'] ?? 'text';
            $defaultValue = $typeOptions['default'] ?? null;

            // Log pour chaque argument
            error_log("Checking argument: $name, input: " . print_r($input[$name] ?? null, true));

            if (isset($input[$name])) {
                $value = $input[$name];
                // Valider le type
                if (!$this->validateType($value, $type)) {
                    error_log("Invalid type for $name: Expected $type, Got " . gettype($value));
                    return false; // Le type est invalide
                }
            } else {
                if ($defaultValue === null) {
                    error_log("Missing required argument: $name");
                    return false; // Un argument requis est manquant
                }
                $value = $defaultValue;
            }

            // Ajoute à la liste des arguments
            $args[$name] = $value;
        }

        // Retourne les arguments récupérés
        return $args;
    }








    /**
     * Récupère les données d'entrée en fonction de la méthode HTTP.
     *
     * @param string $method La méthode HTTP.
     * @return array|false Les données d'entrée ou false en cas d'erreur.
     */
    /**
     * Récupère les données d'entrée en fonction de la méthode HTTP.
     *
     * @param string $method La méthode HTTP.
     * @return array|false Les données d'entrée ou false en cas d'erreur.
     */
    private function getInputData(string $method): array
    {
        if ($method === 'POST') {
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

            // 🧩 Cas 1 : Requête JSON standard
            if (stripos($contentType, 'application/json') !== false) {
                $data = json_decode(file_get_contents('php://input'), true);
                return $data ?: [];
            }

            // 🧩 Cas 2 : Requête multipart/form-data (upload de fichier)
            if (stripos($contentType, 'multipart/form-data') !== false) {
                $data = $_POST;

                // On ajoute la référence des fichiers dans la structure de données
                if (!empty($_FILES)) {
                    $data['_files'] = $_FILES;
                }

                return $data;
            }

            // 🧩 Cas 3 : Autre type (form-urlencoded)
            if (stripos($contentType, 'application/x-www-form-urlencoded') !== false) {
                return $_POST;
            }

            // 🧩 Par défaut, essaie de décoder en JSON
            $data = json_decode(file_get_contents('php://input'), true);
            return $data ?: [];
        }

        if ($method === 'GET') {
            return $_GET;
        }

        // Autres méthodes à étendre (PUT, DELETE, etc.)
        return [];
    }




    /**
     * Valide si une valeur correspond au type attendu.
     *
     * @param mixed $value La valeur à valider.
     * @param string $type Le type attendu ('int', 'string', 'bool', 'array', etc.).
     * @return bool True si la valeur est du bon type, false sinon.
     */
    private function validateType($value, $expectedType)
    {
        //error_log("Validating value: " . print_r($value, true) . ", expected type: " . implode(", ", (array)$expectedType));

        // Convertir $expectedType en tableau si ce n'est pas déjà un tableau
        if (!is_array($expectedType)) {
            $expectedType = [$expectedType];
        }

        foreach ($expectedType as $type) {
            switch ($type) {
                case 'String':
                    if (is_string($value)) {
                        return true; // Type valide
                    }
                    break;
                case 'Int':
                    if (is_int($value) || (is_string($value) && ctype_digit($value))) {
                        return true; // Type valide
                    }
                    break;
                case 'Float':
                    if (is_float($value) || (is_string($value) && is_numeric($value))) {
                        return true; // Type valide
                    }
                    break;
                case 'Bool':
                    if (is_bool($value)) {
                        return true; // Type valide
                    }
                    break;
                case 'Array':
                    if (is_array($value)) {
                        return true; // Type valide
                    }
                    break;
                case 'Json':
                    // Vérifie si la valeur est une chaîne JSON valide
                    if (is_string($value)) {
                        json_decode($value);
                        return json_last_error() === JSON_ERROR_NONE; // Type valide si aucune erreur
                    }
                    break;
                default:
                    return false; // Type non reconnu
            }
        }

        return false; // Aucun type valide trouvé
    }




    /**
     * Envoie une réponse JSON avec un code de statut HTTP.
     *
     * @param Standard_statusCode $statusCode L'objet de statut à envoyer.
     */
    protected function sendResponse(Standard_statusCode $statusCode)
    {
        $code = $statusCode->getCode();

        // Vérification du type pour s'assurer qu'il s'agit bien d'un entier
        if (!is_int($code)) {
            error_log("Code de statut non valide : " . print_r($code, true));
            $code = 500; // Code par défaut en cas d'erreur interne
        }

        http_response_code($code);
        echo $statusCode->toJson();
        exit;
    }
}
