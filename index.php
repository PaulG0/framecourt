<?php
session_start();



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
    header('Access-Control-Allow-Headers: Content-Type');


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

    $className = "\\Module_$moduleName\\{$moduleName}_Ajax";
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
} else {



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

        // Définir les chemins pour les scripts JS et CSS
        $moduleName = $pageInfo['moduleName']; // Assurez-vous que cette valeur est correcte
        if ((!$isAuthenticated)) {
            // Si l'utilisateur n'est pas authentifié mais que la page nécessite une permission, charger la page de connexion

            $bodyClass = 'Global_Login';
        } else {

            $bodyClass = $pageInfo['page_class'];
            $moduleUser = ConfigUser::getModuleUser();
            $moduleName = $moduleUser['name'];

        }

        $scriptHtml = GlobalCore::LoadScript($moduleName);
        $importHTML = GlobalCore::generateJavaScriptImports($moduleName);
        $importNode = GlobalCore::importNodeLibraries();
?>
        <!DOCTYPE html>
        <html lang='fr'>

        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <link rel="preload" href="public/style/style.css" as="style" onload="this.rel='stylesheet'">

            <link rel="stylesheet" href="vendor/fortawesome/font-awesome/css/all.min.css">

            <?php echo $scriptHtml["header"]; ?>

            <?php echo $importNode; ?>
        </head>

        <body class="bg-royalblue-dark">
            <div id='body'></div>


            <?php
            if ($isAuthenticated) {
            ?>
                <!-- Menu latéral fixé à gauche -->
                <aside class="fixed inset-y-0 left-0 w-64 bg-gray-200 text-gray-800 p-6 h-screen shadow-lg">
                    <h2 class="text-3xl margin-bottom font-semibold mt-8"><?php echo  $_SESSION['firstname'] . ' ' . $_SESSION['lastname']; ?></h2>
                    <button class="btn circle small" data-popover-target="popover-default" onclick="Logout()">
                        <i class="fa-sharp fa-solid fa-right-from-bracket"></i>
                    </button>

                    <div data-popover id="popover-default" role="tooltip" class="popover medium">
                        <div class="bg-royalblue-dark rounded-t-lg">
                            <h3 class="padding font-semibold text-white">Déconnexion</h3>
                        </div>
                        <div data-popper-arrow></div>
                    </div>


                    <p class="mt-4 text-gray-600">
                        Latest updates, notifications, or any other quick information can go here.
                    </p>
                    <h2 class="text-lg font-semibold">Menu</h2>
                    <ul class="mt-4 space-y-2" id="MenuLeftGeneral">
                        <li class="text-gray-600">Dashboard Overview</li>
                        <li class="text-gray-600">User Management</li>
                        <li class="text-gray-600">Sales Reports</li>
                        <li class="text-gray-600">Settings</li>
                    </ul>


                </aside>
            <?php
            }
            ?>
            <script type='module'>
                <?php echo $importHTML['import']; ?>

                document.addEventListener('DOMContentLoaded', () => {

                    <?php echo $importHTML['body']; ?>
                    let container = Core_Display.getContainer();
                    let cookie = Core_Display.getCookie('envVariables');
                    const ajax = new Core_Ajax(cookie['AJAX_URL']);

                    // Définir la fonction Logout dans le contexte global
                    window.Logout = function() {
                        ajax.get('Global', 'Logout', {}, (data) => {
                            location.reload(); // Rechargez la page après la déconnexion réussie
                        });
                    }

                    let bodyClass = new <?php echo $bodyClass; ?>(container, cookie, ajax);
                    Core_Display.initialize(bodyClass);
                    Core_Display.display();
                    <?php
                    if ($isAuthenticated) {
                    ?>
                        // Fonction asynchrone pour récupérer les données
                        function MenuListData() {
                            return new Promise((resolve, reject) => {
                                ajax.get("Global", "MenuListData", {}, (error, responseData) => {
                                    if (error) {
                                        reject(new Error("Erreur lors de la requête AJAX"));
                                    } else {
                                      
                                        // Si la réponse est un objet avec les propriétés attendues
                                        if (responseData && typeof responseData === 'object') {
                                            resolve(responseData); // Résoudre la promesse avec l'objet complet
                                        } else {
                                            reject(new Error("Données invalides reçues"));
                                        }
                                    }
                                });
                            });
                        }

                        // Fonction pour charger le menu de manière asynchrone
                        async function loadMenuList() {
                            try {
                                const data = await MenuListData(); // Attendre que les données soient récupérées

                                let result_menu = "";
                                for (let i = 0; i < data.length; i++) {

                                    result_menu += `<li attr-Module="${data[i]["name"]}" class="text-gray-600">${data[i]["name_public"]}</li>`;

                                }

                                // Insérer le résultat dans le DOM
                                const menuContainer = document.getElementById("MenuLeftGeneral");
                                if (menuContainer) {
                                    menuContainer.innerHTML = result_menu; // Mettre à jour le contenu du menu
                                }

                            } catch (error) {
                                // Gestion des erreurs
                                console.error("Erreur lors du chargement du menu : ", error.message);
                            }
                        }
                        loadMenuList();

                        $('#MenuLeftGeneral').on('click', 'li', function() {
                            let moduleName = $(this).attr('attr-module') + "_Default";
                                let bodyClass = new window[moduleName](container, cookie, ajax);
                                Core_Display.initialize(bodyClass);
                                Core_Display.display();

                        });




                    <?php
                    }
                    ?>
                });
            </script>

            <?php echo $scriptHtml["footer"]; ?>
        </body>

        </html>
<?php
    } else {
        // Logique pour une page publique (à personnaliser selon votre cas)
        echo "Page publique non traitée.";
        exit;
    }
}
