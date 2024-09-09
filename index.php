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

// Récupérer l'URL complète actuelle
$currentUrl = GlobalCore::getFullUrl();

// Vérifier si l'URL commence par le lien défini dans le fichier .env pour ERP_LINK
$erpLink = $_ENV['ERP_LINK'];
$isErpAppUrl = strpos($currentUrl, $erpLink) === 0;

// Vérifier si l'URL commence par le lien AJAX défini dans le fichier .env
$ajaxUrl = $_ENV['AJAX_URL'];
$isAjaxRequest = strpos($currentUrl, $ajaxUrl) === 0;

// Vérification de l'authentification de l'utilisateur
$isAuthenticated = ConfigUser::validateSessionAndCookie();

// Récupérer les informations de la page via le routeur
$pageInfo = Router::getPageInfo($currentUrl);
$perm = $pageInfo['perm'];

// Initialisation des variables pour stocker les classes
$headerClass = '';
$bodyClass = '';
$footerClass = '';

// Traitement des requêtes AJAX
if ($isAjaxRequest) {
    $action = $_REQUEST['action'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'];
    $request = [];
    
    if ($method === 'POST') {
        $request['POST'] = $_POST;
    } elseif ($method === 'GET') {
        $request['GET'] = $_GET;
    }
    
    // Charger la classe AJAX appropriée
    $moduleName = $_REQUEST['module'] ?? 'Global';
    $className = "\\$moduleName\\{$moduleName}_Ajax";
    
    if (class_exists($className)) {
        $ajaxHandler = new $className();
        $response = $ajaxHandler->handleRequest($action, $request);
        echo json_encode($response->getData());
    } else {
        echo json_encode(['error' => 'Module not found'], 404);
    }
    exit;
}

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
                <script type="module">
                    '.$importHTML.'
                    document.addEventListener("DOMContentLoaded", () => {
                        let coreDisplay = new Core_Display();
                        let container = coreDisplay.getContainer();
                        let cookie = coreDisplay.getCookie("envVariables");

                        let bodyClass = new '.$bodyClass.'(container, cookie);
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
