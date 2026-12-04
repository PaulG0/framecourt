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


use Core\Router;
use Core\ConfigUser;
use Core\GlobalCore;
use Core\ConfigDownload;
use WordPressBridge\WPBridge;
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
        $moduleName = [];
        if ((!$isAuthenticated)) {
            // Si l'utilisateur n'est pas authentifié mais que la page nécessite une permission, charger la page de connexion

            $bodyClass = 'Global_Login';
            $moduleName = $pageInfo['moduleName'];
        } else {

            $rawPageActive = $_COOKIE['PageActive'] ?? '';
            // Validation stricte du nom de classe pour empêcher l'injection XSS via Cookie
            if (!empty($rawPageActive) && preg_match('/^[A-Za-z0-9_]+$/', $rawPageActive)) {
                $bodyClass = $rawPageActive;
            } else {
                $bodyClass = $pageInfo['page_class'];
            }

            $moduleUser = ConfigUser::getModuleUser();
            foreach ($moduleUser as $module) {
                array_push($moduleName, $module['name']);
            }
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
            <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/4.0.0/jquery.min.js" integrity="sha512-8LENNbXmzI/Gbj+OwXmqR6V4QaUAw0/porPzy1+dQoJqC0JPHedWoe0DDOTL2uHA5XXJyIsPtiMHH86pVlay6A==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

            <link rel="stylesheet" href="vendor/fortawesome/font-awesome/css/all.min.css">
            <?php echo $scriptHtml["header"]; ?>

            <?php echo $importNode; ?>
        </head>

        <body>

            <div class="text-gray-800">
                <main class="bodyGlobal min-h-screen text-white">


                    <?php
                    if ($_ENV['DEBUG'] != 1) {
                    ?>
                        <script>
                            (function() {
                                function detectDevTools() {
                                    const threshold = 160;
                                    let widthThreshold = window.outerWidth - window.innerWidth > threshold;
                                    let heightThreshold = window.outerHeight - window.innerHeight > threshold;
                                    if (widthThreshold || heightThreshold) {
                                        windows.close();
                                        document.body.innerHTML = "";
                                        document.head.innerHTML = "";

                                        location.reload();
                                    }

                                    console.log = console.warn = console.error = console.info = () => {};
                                    console.clear();

                                    let startTime = new Date().getTime();
                                    debugger;
                                    let endTime = new Date().getTime();
                                    if (endTime - startTime > 100) {
                                        document.body.innerHTML = "";
                                        document.head.innerHTML = "";
                                    }

                                    if (window.__REACT_DEVTOLLS_GLOBAL_HOOK__ || window.__VUE_DEVTOOLS_GLOBAL_HOOK__) {
                                        document.body.innerHTML = "accés interdit.";
                                    }
                                    console.profile();
                                    console.profileEnd();

                                }
                                setInterval(detectDevTools, 500);

                                document.addEventListener("keydown", function(e) {
                                    if ((e.ctrlKey && e.shiftKey) || (e.ctrlKey && e.key === "U") || (e.ctrlKey && e.key === "u") || (e.key === "F12")) {
                                        e.preventDefault();
                                    }
                                });

                                /*document.addEventListener("contextmenu",function(e){
                                        e.preventDefault();
                                });*/

                            })();
                        </script>
                    <?php
                    }
                    if ($isAuthenticated) {
                    ?>

                        <div class="pl-64">
                            <header class="bg-gray-200 p-4 shadow-md">
                                <div class="max-w-7xl mx-auto">
                                    <h1 class="text-3xl font-bold text-gray-700" id="headerTitle"></h1>
                                </div>
                            </header>


                            <!-- Menu latéral fixé à gauche -->
                            <aside class="fixed inset-y-0 left-0 w-64 bg-gray-200 text-gray-800 p-6 h-screen shadow-lg">
                                <h2 class="text-3xl margin-bottom font-semibold mt-8">
                                    <?php echo htmlspecialchars(($_SESSION['firstname'] ?? '') . ' ' . ($_SESSION['lastname'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                </h2>
                                <button class="btn circle medium" data-popover-target="popover-default" onclick="Logout()">
                                    <i class="fa-sharp fa-solid fa-right-from-bracket"></i>
                                </button>

                                <select class="form select width14 inverted margin-top " id="compagnyChoice"></select>
                                <div data-popover id="popover-default" role="tooltip" class="popover medium">
                                    <div class="bg-royalblue-dark rounded-lg">
                                        <h3 class="padding font-semibold text-white">Déconnexion</h3>
                                    </div>
                                    <div data-popper-arrow></div>
                                </div>

                                <h2 class="text-lg font-semibold">Menu</h2>
                                <ul class="mt-4 space-y-2" id="MenuLeftGeneral">
                                </ul>
                            </aside>




                        <?php
                    }
                        ?>

                        <div id='body'></div>
                        <?php
                        if ($isAuthenticated) {
                        ?>
                        </div>
                    <?php
                        }
                    ?>
                </main>
            </div>
            <script type='module'>
                <?php echo $importHTML['import']; ?>
                document.addEventListener('DOMContentLoaded', () => {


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
                                ajax.get("Global", "MenuListData", {}, (error, data) => {
                                    if (error) {
                                        reject(new Error("Erreur lors de la requête AJAX"));
                                    } else {
                                        resolve(data); // Résoudre la promesse avec l'objet complet

                                    }
                                });
                            });
                        }

                        async function loadMenuList() {
                            try {
                                const data = await MenuListData(); // Attendre que les données soient récupérées

                                let result_menu = "";
                                $('#headerTitle').html(data['global_info']['default_name']);
                                for (let i = 0; i < data['menu'].length; i++) {
                                    let module = data['menu'][i];
                                    let subMenuHtml = "";

                                    if (module['sub_level'].length > 0) {
                                        subMenuHtml = `<ul class="hidden space-y-2 mt-2 sub-menu">`; // Utilisation de "hidden" pour cacher le sous-menu par défaut
                                        module['sub_level'].forEach(subMenu => {
                                            subMenuHtml += `<div  attr-Name="${module['name_public']}" attr-Page="${subMenu.name}" class="pl-4 flex items-center text-gray-600 cursor-pointer  hover:bg-gray-300  rounded"">
                                                    <i class="fa ${subMenu.icon} mr-2"></i>${subMenu.name_public}
                                                </div>`;
                                        });
                                        subMenuHtml += `</ul>`;
                                    }

                                    // Ajouter le module principal avec une flèche indiquant la présence d'un sous-menu
                                    result_menu += `
                            <li class="relative group">
                                <div attr-Name="${module['name_public']}" attr-Page="${module['name']}_Default" class="flex items-center justify-between cursor-pointer text-gray-600 hover:bg-gray-300 p-2 rounded">
                                    <span>${module['name_public']}</span>
                                    ${subMenuHtml ? '<i class="fas fa-chevron-right"></i>' : ''}
                                </div>
                                ${subMenuHtml}
                            </li>
                        `;
                                }

                                // Insérer le résultat dans le DOM
                                const menuContainer = document.getElementById("MenuLeftGeneral");
                                if (menuContainer) {
                                    menuContainer.innerHTML = result_menu; // Mettre à jour le contenu du menu
                                }

                                // Ajouter un événement pour afficher le sous-menu lors du survol
                                document.querySelectorAll('#MenuLeftGeneral li').forEach(item => {
                                    item.addEventListener('mouseenter', function() {
                                        let subMenu = this.querySelector('.sub-menu');
                                        if (subMenu) {
                                            subMenu.classList.remove('hidden');
                                            subMenu.classList.add('animate-slide-in-right');
                                        }
                                    });
                                    item.addEventListener('mouseleave', function() {
                                        let subMenu = this.querySelector('.sub-menu');
                                        if (subMenu) {
                                            subMenu.classList.add('hidden');
                                            subMenu.classList.remove('animate-slide-in-right');
                                        }
                                    });
                                });

                            } catch (error) {
                                console.error("Erreur lors du chargement du menu : ", error.message);
                            }
                        }

                        // Fonction asynchrone pour récupérer les données
                        loadMenuList();

                        // Gérer les clics sur les éléments principaux pour afficher le contenu correspondant
                        $('#MenuLeftGeneral').on('click', ' div', function() {
                            let moduleName = $(this).attr('attr-Page');
                            $('#headerTitle').html($(this).attr('attr-Name'));
                            let bodyClass = new window[moduleName](container, cookie, ajax);
                            Core_Display.initialize(bodyClass, moduleName);
                            Core_Display.display();
                        });
                        ajax.get("Global", "CompagnyChoiceData", {}, (error, data) => {

                            let listCompagny = "<option  value='0'>Toute entreprise</option>";
                            let select = "";
                            for (let i = 0; i < data['list'].length; i++) {
                                select = "";
                                if (data['compagnyChoice'] == data['list'][i]['Id_compagny']) {
                                    select = "selected";
                                }
                                listCompagny += "<option " + select + " value='" + data['list'][i]['Id_compagny'] + "'>" + data['list'][i]["name"] + "</option>";

                            }
                            $("#compagnyChoice").html(listCompagny);
                        });


                        $("#compagnyChoice").change(function() {
                            let value = $("#compagnyChoice option:selected").val(); // Récupère la valeur sélectionnée
                            ajax.post("Global", "CompagnyChoiceNewData", {
                                compagny: value
                            }, () => {});
                        });



                    <?php
                    }
                    ?>
                });
            </script>

            <?php echo $scriptHtml["footer"]; ?>
            <script>

            </script>
        </body>
        <footer>
        <?php if (($_ENV['DEBUG'] ?? '0') === '1'): ?>
            <script id="__bs_script__">
                document.write("<script async src='https://framecourt.dev.local:3000/browser-sync/browser-sync-client.js'><\/script>");
            </script>
        <?php endif; ?>
        </footer>

        </html>
<?php
    } elseif (strpos($currentUrl, $_ENV['DOWNLOAD_URL']) === 0) {
        // ===============================
        //  ROUTAGE : Téléchargement sécurisé
        // ===============================


        $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $inline = isset($_GET['inline']) && $_GET['inline'] === '1';

        // Vérifie si l'URL commence par /download/
        if (preg_match('#^/download/([^/]+)/([^/]+)$#', $requestUri, $matches)) {
            $moduleName = ucfirst(strtolower($matches[1])); // ex: "Business"
            $encodedKey = urldecode($matches[2]);

            $fileKey = ConfigDownload::decodeSecureKey($encodedKey);
            if (!$fileKey) {
                http_response_code(403);
                echo "Lien de téléchargement invalide ou expiré.";
                exit;
            }

            // 🔥 Passe le module au téléchargement
            ConfigDownload::downloadFile($fileKey, $moduleName, $inline);
            exit;
        }

        // Décodage de la clé sécurisée
        $fileKey = ConfigDownload::decodeSecureKey($encodedKey);
        if (!$fileKey) {
            http_response_code(403);
            echo "Lien de téléchargement invalide ou expiré.";
            exit;
        }

        // Téléchargement du fichier
        ConfigDownload::downloadFile($fileKey);
        exit;
    } else {
        http_response_code(404);
        echo "Page publique non traitée.";
        exit;
    }
}
