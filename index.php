<?php
// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Définir les répertoires de base
define('BASE_DIR', __DIR__ . '/');
define('TemplateGlobal_DIR', BASE_DIR . 'public/template/');
define('TemplateHeader_DIR', TemplateGlobal_DIR . 'header/');
define('TemplateBody_DIR', TemplateGlobal_DIR . 'body/');
define('TemplateFooter_DIR', TemplateGlobal_DIR . 'footer/');
define('WORDPRESS_ADAPTER_DIR', BASE_DIR . 'WordPressAdapter/');
define('TEMPLATE_DIR', BASE_DIR . 'themes');

// Charger la configuration
require_once BASE_DIR . 'config.php';

if ($_ENV['DEBUG'] == 1) {
    // Activer les erreurs pour le débogage
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
}

use Core\GlobalCore;
use Core\ConfigUser;
use WordPressBridge\WPBridge;
use Core\Router;
use Standard\Standard_statusCode;

// Récupérer l'URL complète actuelle
$currentUrl = GlobalCore::getFullUrl();


// Vérifier si l'URL commence par le lien AJAX défini dans le fichier .env
$ajaxUrl = $_ENV['AJAX_URL'];
$isAjaxRequest = strpos($currentUrl, $ajaxUrl) === 0;

// Vérification de l'authentification de l'utilisateur
$isAuthenticated = ConfigUser::validateSessionAndCookie();
if ($isAjaxRequest) {
    header('Content-Type: application/json');

    $uri = $_SERVER['REQUEST_URI'];

    // Extraire le chemin sans les paramètres query (GET) et sans la partie domaine
    $parsedUrl = parse_url($uri, PHP_URL_PATH);

    // Découper l'URI pour obtenir le module et l'action (nomdedomaine/ajax/module/action)
    $parts = explode('/', trim($parsedUrl, '/'));

    
    $moduleName = $parts[1] ?? null;
    $action = $parts[2] ?? null;

    // Assurez-vous que le module et l'action sont spécifiés
    if (!$moduleName || !$action) {
        echo json_encode(['error' => 'Module or action not specified'], JSON_PRETTY_PRINT);
        exit;
    }

    $className = "\\$moduleName\\{$moduleName}_Ajax";
    if (class_exists($className)) {
        $ajaxHandler = new $className();
        $response = $ajaxHandler->handleRequest();

        // Vérifiez si la réponse est bien une instance de Standard_statusCode
        if ($response instanceof Standard_statusCode) {
            http_response_code($response->getCode());
            echo $response->toJson();
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Invalid response'], JSON_PRETTY_PRINT);
        }
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Module not found'], JSON_PRETTY_PRINT);
    }
    exit;
}



 else {



    // Vérifier si l'URL commence par le lien défini dans le fichier .env pour ERP_LINK
    $erpLink = $_ENV['ERP_LINK'];
    $isErpAppUrl = strpos($currentUrl, $erpLink) === 0;
    // Initialisation des variables pour stocker les classes
    $headerClass = '';
    $bodyClass = '';
    $footerClass = '';
    // Récupérer les informations de la page via le routeur
    $pageInfo = Router::getPageInfo($currentUrl);
    $perm = $pageInfo['perm'];
    // Traitement des pages normales
    if ($isErpAppUrl) {
        if (($perm > 0 && !$isAuthenticated) || ($currentUrl == $erpLink)) {
            // Si l'utilisateur n'est pas authentifié mais que la page nécessite une permission, charger la page de connexion
            $headerClass = 'Global_Header_Login';
            $bodyClass = 'Global_Body_Login';
            $footerClass = 'Global_Footer_Login';
        } else {
            // Si l'utilisateur est authentifié ou que la page ne nécessite pas de permission, charger la page privée
            $headerClass = $pageInfo['header_class'];
            $bodyClass = $pageInfo['page_class'];
            $footerClass = $pageInfo['footer_class'];
        }

        // Définir les chemins pour les scripts JS et CSS
        $moduleName = $pageInfo['moduleName']; // Assurez-vous que cette valeur est correcte
        $scriptHtml = GlobalCore::LoadScript($moduleName);
        $importHTML = GlobalCore::generateJavaScriptImports($moduleName);
        echo '
            <!DOCTYPE html>
            <html lang="fr">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                
                    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

                    '.$scriptHtml['header'].'
                </head>
                <body>
                <div id="body" class="bg-englishgreen-light dark:bg-englishgreen-dark flex items-center justify-center h-screen"></div>
  
                    <script src="bundle.js" defer></script>

                    <script   type="module">

                        '.$importHTML.'

                        document.addEventListener("DOMContentLoaded", () => {

                            let coreDisplay = new Core_Display();
                            let container = coreDisplay.getContainer();
                            let cookie = coreDisplay.getCookie("envVariables");
                            const ajax = new Core_Ajax(cookie["AJAX_URL"],"qzdqzdzq");

                            function FunctIonEXEMPLE(callback) {
                                ajax.delete("Global", "saveData2", {}, callback);
                            }
                            
                            // Utilisation
                            FunctIonEXEMPLE((error, data) => {
                                if (error) {
                                    console.error("Erreur AJAX:", error);
                                } else {
                                    console.log("Données reçues:", data); // Vous devriez voir ici uniquement data
                                }
                            });
                            
    
                        

                            let bodyClass = new '.$bodyClass.'(container, cookie, ajax);
                            coreDisplay.initialize(bodyClass); 
                            coreDisplay.display();
                        });
                    </script>

                    '.$scriptHtml['footer'].'
                </body>
            </html>';
    } else {
        // Logique pour une page publique (à personnaliser selon votre cas)
        echo "Page publique non traitée.";
        exit;
    }
}
