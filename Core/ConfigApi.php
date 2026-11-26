<?php

namespace Core;

use Exception;
use Standard\Standard_statusCode;

class ConfigAPI {
    private static $baseUrl;

    /**
     * Initialise la classe avec la base URL.
     * @param string $baseUrl La base URL à utiliser pour les requêtes.
     */
    public static function init($baseUrl) {
        self::$baseUrl = $baseUrl;
    }

    /**
     * Vérifie l'authentification de la requête API.
     * Exemple basique avec un token en header Authorization.
     * @return bool True si l'authentification est réussie, sinon false.
     */
    public static function authenticate() {
        $authHeader = '';
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        } elseif (function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        }

        if (empty($authHeader) && isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
        }

        // Vérifie la présence d'un token dans l'en-tête Authorization
        if (!empty($authHeader)) {
            $token = trim(preg_replace('/^Bearer\s+/i', '', $authHeader));
            $secret = $_ENV['API_SECRET'] ?? '';
            // Comparaison en temps constant pour éviter les attaques temporelles
            if (!empty($secret) && hash_equals($secret, $token)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Gère les requêtes entrantes et appelle la méthode API appropriée.
     */
    public static function handleRequest() {
        $requestUri = $_SERVER['REQUEST_URI'];
        $requestMethod = $_SERVER['REQUEST_METHOD'];
        
        $segments = explode('/', trim(parse_url($requestUri, PHP_URL_PATH), '/'));
        
        // Vérification de la structure de l'URL attendue
        if (count($segments) < 2 || $segments[0] !== 'api') {
            http_response_code(404);
            echo json_encode(['error' => 'Invalid API endpoint']);
            return;
        }
        
        $apiName = $segments[1]; // Le nom de l'API
        $action = isset($segments[2]) ? $segments[2] : 'index'; // Action par défaut
        $parameters = array_slice($segments, 3); // Paramètres supplémentaires

        if ($apiName) {
            $className = ucfirst($apiName) . 'Api';
            
            // Vérifier si la classe existe dans le namespace App\ModelsApi
            $fullClassName = "\\App\\ModelsApi\\$className";
            if (class_exists($fullClassName)) {
                $apiInstance = new $fullClassName();

                // Vérifier l'authentification avant d'exécuter la méthode de l'API
                if (!self::authenticate()) {
                    http_response_code(401); // Non autorisé
                    echo json_encode(['error' => 'Unauthorized']);
                    return;
                }
                
                // Vérifier si la méthode existe pour le type de requête HTTP
                if (method_exists($apiInstance, $requestMethod)) {
                    // Appeler la méthode correspondante de l'API avec les paramètres
                    $response = call_user_func_array([$apiInstance, $requestMethod], array_merge([$action], $parameters));
                    
                    if ($response !== null) {
                        echo json_encode($response);
                    }
                    return;
                } else {
                    http_response_code(405); // Méthode non autorisée
                    echo json_encode(['error' => 'Method not allowed']);
                    return;
                }
            } else {
                http_response_code(404); // Classe API non trouvée
                echo json_encode(['error' => 'API not found']);
                return;
            }
        }

        http_response_code(404); // API non trouvée
        echo json_encode(['error' => 'Endpoint not found']);
    }

    /**
     * Effectue une requête GET statique vers une URL donnée (interne ou externe).
     * @param string $url L'URL de l'API à appeler.
     * @param array $headers En-têtes HTTP supplémentaires optionnels.
     * @param int $timeout Délai d'expiration en secondes.
     * @return array Les données retournées par l'API ou un tableau d'erreur.
     */
    public static function sendGet($url, array $headers = [], int $timeout = 12) {
        $isAbsolute = (bool)preg_match('#^https?://#i', $url);
        $endpoint = $isAbsolute ? $url : (self::$baseUrl . $url);

        $defaultHeaders = [
            'Accept: application/json',
            'User-Agent: FrameCourt-ERP/1.0',
        ];
        $allHeaders = array_merge($defaultHeaders, $headers);

        $options = [
            'http' => [
                'method'        => 'GET',
                'header'        => implode("\r\n", $allHeaders) . "\r\n",
                'timeout'       => $timeout,
                'ignore_errors' => true,
            ],
        ];

        try {
            $context = stream_context_create($options);
            $response = @file_get_contents($endpoint, false, $context);

            if ($response === false) {
                throw new Exception('Failed to retrieve data');
            }

            // Vérification du code HTTP dans $http_response_header
            $statusCode = 200;
            if (!empty($http_response_header[0]) && preg_match('#HTTP/\S+\s+(\d{3})#', $http_response_header[0], $m)) {
                $statusCode = (int)$m[1];
            }

            if ($statusCode < 200 || $statusCode >= 300) {
                return [
                    'error' => [
                        'message' => 'Erreur HTTP lors de la requête GET',
                        'code'    => $statusCode,
                        'status'  => Standard_statusCode::getDescription($statusCode),
                    ],
                ];
            }

            $decoded = json_decode($response, true);
            return is_array($decoded) ? $decoded : [];
        } catch (Exception $e) {
            error_log('Erreur lors de la requête GET: ' . $e->getMessage());
            $http_code = http_response_code() ?: 500;
            return [
                'error' => [
                    'message' => 'Erreur lors de la requête GET',
                    'code'    => $http_code,
                    'status'  => Standard_statusCode::getDescription($http_code),
                ],
            ];
        }
    }

    /**
     * Effectue une requête POST statique vers une URL donnée.
     * @param string $url L'URL de l'API à appeler.
     * @param array $data Les données à envoyer avec la requête POST.
     * @return array|false Les données retournées par l'API ou false en cas d'erreur.
     */
    public static function sendPost($url, $data) {
        $endpoint = self::$baseUrl . $url;

        $options = [
            'http' => [
                'method'  => 'POST',
                'header'  => 'Content-type: application/json',
                'content' => json_encode($data),
            ],
        ];

        try {
            $context  = stream_context_create($options);
            $response = file_get_contents($endpoint, false, $context);

            if ($response === false) {
                throw new Exception('Failed to retrieve data');
            }

            return json_decode($response, true);
        } catch (Exception $e) {
            error_log('Erreur lors de la requête POST: ' . $e->getMessage());
            $http_code = http_response_code();
            return [
                'error' => [
                    'message' => 'Erreur lors de la requête POST',
                    'code' => $http_code,
                    'status' => Standard_statusCode::getDescription($http_code)
                ]
            ];
        }
    }

    /**
     * Effectue une requête PUT statique vers une URL donnée.
     * @param string $url L'URL de l'API à appeler.
     * @param array $data Les données à envoyer avec la requête PUT.
     * @return array|false Les données retournées par l'API ou false en cas d'erreur.
     */
    public static function sendPut($url, $data) {
        $endpoint = self::$baseUrl . $url;

        $options = [
            'http' => [
                'method'  => 'PUT',
                'header'  => 'Content-type: application/json',
                'content' => json_encode($data),
            ],
        ];

        try {
            $context  = stream_context_create($options);
            $response = file_get_contents($endpoint, false, $context);

            if ($response === false) {
                throw new Exception('Failed to retrieve data');
            }

            return json_decode($response, true);
        } catch (Exception $e) {
            error_log('Erreur lors de la requête PUT: ' . $e->getMessage());
            $http_code = http_response_code();
            return [
                'error' => [
                    'message' => 'Erreur lors de la requête PUT',
                    'code' => $http_code,
                    'status' => Standard_statusCode::getDescription($http_code)
                ]
            ];
        }
    }

    /**
     * Effectue une requête DELETE statique vers une URL donnée.
     * @param string $url L'URL de l'API à appeler.
     * @return array|false Les données retournées par l'API ou false en cas d'erreur.
     */
    public static function sendDelete($url) {
        $endpoint = self::$baseUrl . $url;

        $options = [
            'http' => [
                'method' => 'DELETE',
            ],
        ];

        try {
            $context  = stream_context_create($options);
            $response = file_get_contents($endpoint, false, $context);

            if ($response === false) {
                throw new Exception('Failed to retrieve data');
            }

            return json_decode($response, true);
        } catch (Exception $e) {
            error_log('Erreur lors de la requête DELETE: ' . $e->getMessage());
            $http_code = http_response_code();
            return [
                'error' => [
                    'message' => 'Erreur lors de la requête DELETE',
                    'code' => $http_code,
                    'status' => Standard_statusCode::getDescription($http_code)
                ]
            ];
        }
    }

    /**
     * Effectue une requête PATCH statique vers une URL donnée.
     * @param string $url L'URL de l'API à appeler.
     * @param array $data Les données à envoyer avec la requête PATCH.
     * @return array|false Les données retournées par l'API ou false en cas d'erreur.
     */
    public static function sendPatch($url, $data) {
        $endpoint = self::$baseUrl . $url;

        $options = [
            'http' => [
                'method'  => 'PATCH',
                'header'  => 'Content-type: application/json',
                'content' => json_encode($data),
            ],
        ];

        try {
            $context  = stream_context_create($options);
            $response = file_get_contents($endpoint, false, $context);

            if ($response === false) {
                throw new Exception('Failed to retrieve data');
            }

            return json_decode($response, true);
        } catch (Exception $e) {
            error_log('Erreur lors de la requête PATCH: ' . $e->getMessage());
            $http_code = http_response_code();
            return [
                'error' => [
                    'message' => 'Erreur lors de la requête PATCH',
                    'code' => $http_code,
                    'status' => Standard_statusCode::getDescription($http_code)
                ]
            ];
        }
    }
}

?>
