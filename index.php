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

// Vérification de l'authentification de l'utilisateur
$isAuthenticated = ConfigUser::validateSessionAndCookie();

// Récupérer les informations de la page via le routeur
$pageInfo = Router::getPageInfo($currentUrl);
$perm = $pageInfo['perm'];

// Initialisation des variables pour stocker les classes
$headerClass = '';
$bodyClass = '';
$footerClass = '';

// Vérification des permissions et de l'authentification
if ($isErpAppUrl) {
    if (($perm > 0 && !$isAuthenticated) or ($currentUrl == $erpLink)) {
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
            <div id="header"></div>
            <div id="body"></div>
            <div id="footer"></div>

            <script type="module">
                '.$importHTML.'


                document.addEventListener("DOMContentLoaded", () => {
                    // Utilisation des classes stockées et initialisées via Core_Display
                const coreDisplay = new Core_Display();
                const containerAll = coreDisplay.getContainerAll();
                const containerHeader = coreDisplay.getHeaderContainer();
                const containerBody = coreDisplay.getBodyContainer();
                const containerFooter = coreDisplay.getFooterContainer();
                let headerClass = new '.$headerClass.'(containerHeader, containerHeader, containerBody, containerFooter, containerAll);
                let bodyClass = new '.$bodyClass.'(containerBody, containerHeader, containerBody, containerFooter, containerAll);
                let footerClass = new '.$footerClass.'(containerFooter, containerHeader, containerBody, containerFooter, containerAll);

                console.log("test");
                
                 coreDisplay.initialize(headerClass, bodyClass, footerClass); 
                 coreDisplay.displayAll();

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
