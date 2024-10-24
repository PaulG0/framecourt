<?php

namespace Core;

use Core\EnvManager;
use Exception;

/**
 * Class GlobalCore
 * Cette classe fournit des méthodes pour inclure des fichiers, analyser les performances et optimiser.
 */
class GlobalCore
{
    private static $cacheDir = BASE_DIR . 'cache/';
    private static $autoloaderPriorities = ['Core/', 'Global/', 'Lib/', 'Standard/'];
    private static $autoloaderDirectories = [];
    // Tableau pour stocker les variables d'environnement à définir en tant que cookies
    private static $envCookies = ['SITE_TITLE', 'API_URL', 'APP_NAME', 'AJAX_URL'];
    public static $ignoredLibraries = ["tailwindcss","postcss-scss"];
    /**
     * Configure l'autoloading PSR-4 avec priorités et ajout automatique des dossiers.
     *
     * Cette méthode configure l'autoloading pour les classes PHP et les fichiers JavaScript. 
     * Les classes sont chargées en fonction des priorités définies et les fichiers JavaScript sont mis en cache et inclus.
     */
    public static function configureAutoloading()
    {
        spl_autoload_register(function ($class) {
            foreach (self::$autoloaderPriorities as $directory) {
                $phpFile = BASE_DIR . $directory . str_replace('\\', '/', $class) . '.php';
                $jsFile = BASE_DIR . $directory . str_replace('\\', '/', $class) . '.js';

                // Inclure le fichier PHP s'il existe
                if (file_exists($phpFile)) {
                    require_once $phpFile;
                }
                // Mettre en cache et inclure le fichier JavaScript s'il existe
                elseif (file_exists($jsFile)) {
                    self::cacheJavaScriptFile($jsFile);
                    echo '<script src="' . self::getCachedJavaScriptPath($jsFile) . '"></script>';
                }
            }

            foreach (self::$autoloaderDirectories as $directory) {
                $phpFile = BASE_DIR . $directory . '/' . str_replace('\\', '/', $class) . '.php';
                $jsFile = BASE_DIR . $directory . '/' . str_replace('\\', '/', $class) . '.js';

                // Inclure le fichier PHP s'il existe
                if (file_exists($phpFile)) {
                    require_once $phpFile;
                }
                // Mettre en cache et inclure le fichier JavaScript s'il existe
                elseif (file_exists($jsFile)) {
                    self::cacheJavaScriptFile($jsFile);
                    echo '<script src="' . self::getCachedJavaScriptPath($jsFile) . '"></script>';
                }
            }

            // Inclure les fichiers de cache globaux
            self::includeGlobalCache();
        });
        try {
            $envManager = new EnvManager(BASE_DIR . '.env');
        } catch (Exception $e) {
            echo 'Erreur : ' . $e->getMessage();
            exit;
        }

        // Définir les cookies des variables d'environnement après l'inclusion des fichiers
        self::setEnvCookies();
    }

    /**
     * Met en cache un fichier JavaScript.
     *
     * @param string $jsFile Le chemin du fichier JavaScript à mettre en cache.
     */
    private static function cacheJavaScriptFile($jsFile)
    {
        $cacheDir = self::$cacheDir . 'js/';
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }

        $cachedFilePath = $cacheDir . basename($jsFile);
        if (!file_exists($cachedFilePath) || filemtime($jsFile) > filemtime($cachedFilePath)) {
            copy($jsFile, $cachedFilePath);
        }
    }

    /**
     * Récupère le chemin du fichier JavaScript mis en cache.
     *
     * @param string $jsFile Le chemin du fichier JavaScript.
     * @return string Le chemin du fichier JavaScript mis en cache.
     */
    private static function getCachedJavaScriptPath($jsFile)
    {
        return 'cache/js/' . basename($jsFile);
    }

    /**
     * Inclut tous les fichiers d'un dossier.
     *
     * @param string $dir Le dossier relatif à BASE_DIR à inclure.
     * @throws Exception Si le dossier spécifié est introuvable.
     */
    public static function includeAllFiles($dir)
    {
        $fullPath = BASE_DIR . $dir;
        if (!is_dir($fullPath)) {
            throw new Exception('Le dossier spécifié est introuvable : ' . $fullPath);
        }

        $handle = opendir($fullPath);
        if ($handle) {
            while (false !== ($entry = readdir($handle))) {
                if ($entry != "." && $entry != "..") {
                    $filePath = $fullPath . DIRECTORY_SEPARATOR . $entry;
                    if (is_file($filePath)) {
                        include_once $filePath;
                    }
                }
            }
            closedir($handle);
        }
    }

    /**
     * Analyse les performances du code en mesurant le temps d'exécution d'une fonction.
     *
     * @param callable $function La fonction à analyser.
     * @return float Le temps d'exécution en secondes.
     */
    public static function analyzePerformance(callable $function)
    {
        $startTime = microtime(true);
        $function();
        $endTime = microtime(true);

        return $endTime - $startTime;
    }

    /**
     * Analyse l'utilisation de la mémoire par le script.
     * @return array Utilisation de la mémoire en octets.
     */
    public static function analyzeMemoryUsage()
    {
        return [
            'memory_usage' => memory_get_usage(),
            'memory_peak_usage' => memory_get_peak_usage(),
        ];
    }

    /**
     * Récupère le chemin (pathname) à partir d'une URL complète.
     *
     * @param string $fullUrl L'URL complète à partir de laquelle extraire le chemin.
     * @return string|null Le chemin de l'URL, ou null s'il n'est pas trouvé.
     */
    public static function getPathName(string $fullUrl = ""): ?string
    {
        if ($fullUrl == "") {
            $fullUrl = self::getFullUrl();
        }
        $parsedUrl = parse_url($fullUrl);
        return isset($parsedUrl['path']) ? $parsedUrl['path'] : null;
    }

    /**
     * Récupère l'URL complète à partir des variables serveur.
     *
     * @return string L'URL complète.
     */
    public static function getFullUrl(): string
    {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
        $host = $_SERVER['HTTP_HOST'];
        $requestUri = $_SERVER['REQUEST_URI'];
        return $protocol . $host . $requestUri;
    }

    /**
     * Charge les fichiers de cache pour un module donné.
     *
     * @param string $moduleName Le nom du module pour lequel charger le cache.
     * @return array Les fichiers du module chargés depuis le cache.
     */
    public static function loadModuleCache(string $moduleName): array
    {
        $cacheFile = self::$cacheDir . $moduleName . '_cache.php';
        if (self::isCacheValid($cacheFile)) {
            return include $cacheFile;
        }
        return [];
    }

    /**
     * Charge les fichiers de cache globaux.
     *
     * @return array Les fichiers globaux chargés depuis le cache.
     */
    public static function loadGlobalCache(): array
    {
        $cacheFile = self::$cacheDir . 'global_cache.php';
        if (self::isCacheValid($cacheFile)) {
            return include $cacheFile;
        }
        return [];
    }

    /**
     * Vérifie si le fichier de cache est valide (non expiré).
     *
     * @param string $cacheFile Le chemin du fichier de cache.
     * @return bool Retourne vrai si le cache est valide, sinon faux.
     */
    private static function isCacheValid(string $cacheFile): bool
    {
        return file_exists($cacheFile) && (time() - filemtime($cacheFile)) < 3600;
    }

    /**
     * Inclut les fichiers de cache globaux.
     */
    public static function includeGlobalCache()
    {
        $globalCache = self::loadGlobalCache();

        // Suivi des fichiers déjà inclus pour éviter les duplications
        $includedFiles = [];

        // Inclure les fichiers globaux
        if (isset($globalCache['js'])) {
            foreach ($globalCache['js'] as $jsFile) {
                $fullPath = BASE_DIR . $jsFile;
                if (!in_array($fullPath, $includedFiles) && file_exists($fullPath)) {
                    echo '<script src="' . $jsFile . '"></script>';
                    $includedFiles[] = $fullPath;
                }
            }
        }

        if (isset($globalCache['css'])) {
            foreach ($globalCache['css'] as $cssFile) {
                $fullPath = BASE_DIR . $cssFile;
                if (!in_array($fullPath, $includedFiles) && file_exists($fullPath)) {
                    echo '<link rel="stylesheet" href="' . $cssFile . '">';
                    $includedFiles[] = $fullPath;
                }
            }
        }

        if (isset($globalCache['scripts'])) {
            foreach ($globalCache['scripts'] as $scriptFile) {
                $fullPath = BASE_DIR . $scriptFile;
                if (!in_array($fullPath, $includedFiles) && file_exists($fullPath)) {
                    include_once $fullPath;
                    $includedFiles[] = $fullPath;
                }
            }
        }
    }

    /**
     * Récupère le nom du module à partir d'une URL complète.
     *
     * Cette méthode suppose que l'URL est structurée comme suit : ERP_Link/NomModule/...
     * Elle extrait le nom du module en se basant sur cette structure.
     *
     * @param string $fullUrl L'URL complète à partir de laquelle extraire le nom du module.
     * @return string|null Le nom du module si trouvé, sinon null.
     */
    public static function getModuleFromUrl(string $fullUrl): ?string
    {
        // Récupérer le chemin de l'URL complète
        $path = self::getPathName($fullUrl);

        // Diviser le chemin en segments en utilisant '/' comme séparateur
        // Le trim est utilisé pour retirer les '/' au début et à la fin du chemin
        $pathSegments = explode('/', trim($path, '/'));

        // Vérifier si le premier segment du chemin correspond à ERP_LINK
        // Si le premier segment correspond, on passe à l'extraction du nom du module
        if (!empty($pathSegments) && $pathSegments[0] === trim(parse_url($_ENV['ERP_LINK'], PHP_URL_PATH), '/')) {
            // Le deuxième segment du chemin devrait être le nom du module
            // Si le deuxième segment existe, le retourner ; sinon, retourner null
            return $pathSegments[1] ?? null;
        }

        // Si le premier segment ne correspond pas à ERP_LINK, retourner null
        return null;
    }

    /**
     * Définit un cookie contenant des variables d'environnement en tant que tableau clé-valeur.
     *
     * @param int $expire Temps d'expiration du cookie en secondes.
     */
    public static function setEnvCookies(int $expire = 3600)
    {
        // Créer un tableau associatif pour stocker les paires clé-valeur
        $envVariables = [];

        // Parcourir les clés pour récupérer les valeurs depuis $_ENV
        foreach (self::$envCookies as $key) {
            if (isset($_ENV[$key])) {
                // Ajouter la clé et sa valeur dans le tableau associatif
                $envVariables[$key] = $_ENV[$key];
            } else {
                // Si la variable n'existe pas dans $_ENV, nous laissons une valeur null
                $envVariables[$key] = null;
            }
        }

        // Convertir le tableau associatif en chaîne JSON sans échapper les barres obliques
        $jsonData = json_encode($envVariables);

        // Vérifier si la conversion en JSON a réussi
        if ($jsonData === false) {
            throw new Exception('Erreur de sérialisation JSON.');
        }

        // Définir le cookie avec les données JSON
        setcookie('envVariables', $jsonData, time() + $expire, "/");
    }




    public static function LoadScript(array $ArrayModul, $isNode = false): array
    {
        // Répertoire de base où se trouvent les fichiers de cache
        $cacheDir = BASE_DIR . '/cache/';
        $scriptDir = BASE_DIR . '/scripts/'; // Répertoire des scripts (JS)

        // Initialisation du tableau pour stocker les fichiers chargés
        $loadedFiles = [
            'js' => [],
            'css' => [],
            'scripts' => [],
            'document' => [],
            'body' => [],
            'widget' => []
        ];

        // Chargement du fichier Global_cache.php
        $globalCacheFile = $cacheDir . 'Global_cache.php';
        if (file_exists($globalCacheFile)) {
            $globalCache = include $globalCacheFile;
            if (is_array($globalCache)) {
                // Fusionner les éléments du cache global dans le tableau des fichiers chargés
                foreach ($loadedFiles as $key => &$section) {
                    if (isset($globalCache[$key]) && is_array($globalCache[$key])) {
                        $section = array_merge($section, $globalCache[$key]);
                    }
                }
            } else {
                error_log('Global_cache.php did not return an array.');
            }
        } else {
            error_log('Global_cache.php not found.');
        }

        // Chargement des fichiers cache pour chaque module dans ArrayModul
        foreach ($ArrayModul as $module) {
            $moduleCacheFile = $cacheDir . $module . '_cache.php';
            if (file_exists($moduleCacheFile)) {
                $moduleCache = include $moduleCacheFile;
                if (is_array($moduleCache)) {
                    // Fusionner les éléments du cache de module dans le tableau des fichiers chargés
                    foreach ($loadedFiles as $key => &$section) {
                        if (isset($moduleCache[$key]) && is_array($moduleCache[$key])) {
                            $section = array_merge($section, $moduleCache[$key]);
                        }
                    }
                } else {
                    error_log("$module_cache.php did not return an array.");
                }
            }

            // Autoloading des fichiers JS associés aux classes des modules
            $classScriptFile = $scriptDir . $module . '.js';
            if (file_exists($classScriptFile)) {
                $loadedFiles['scripts'][] = $classScriptFile;
            }
        }

        // Si Node.js est utilisé, générer les require() à la place des scripts HTML
        if ($isNode) {
            $nodeImports = '';
            foreach ($loadedFiles['scripts'] as $script) {
                $nodeImports .= "require('./" . htmlspecialchars($script) . "');\n";
            }
            return [
                'node' => $nodeImports
            ];
        }

        // Génération des balises HTML pour un environnement navigateur
        $htmlOutput = [
            'header' => '',
            'footer' => '',
            'body' => '',
            'widget' => ''
        ];

        // Définir l'heure d'expiration du cache pour 3 heures
        $expires = gmdate('D, d M Y H:i:s', time() + 10800) . ' GMT';
        header("Cache-Control: public, max-age=10800");
        header("Expires: $expires");

        // Parcourir les fichiers et générer les balises HTML appropriées
        foreach (['css', 'js', 'scripts', 'document',  'body', 'widget'] as $section) {
            if (isset($loadedFiles[$section]) && is_array($loadedFiles[$section])) {
                foreach ($loadedFiles[$section] as $file) {
                    $fileType = pathinfo($file, PATHINFO_EXTENSION);

                    switch ($fileType) {
                        case 'css':
                            $htmlOutput['header'] .= '<link rel="stylesheet" href="./' . htmlspecialchars($file) . '" />' . PHP_EOL;
                            break;
                        case 'js':
                            $htmlOutput['footer'] .= '<script src="./' . htmlspecialchars($file) . '" type="module"></script>' . PHP_EOL;
                            break;
                        case 'png':
                        case 'jpg':
                        case 'jpeg':
                        case 'gif':
                        case 'svg':
                            $htmlOutput['body'] .= '<img src="./' . htmlspecialchars($file) . '" alt="" />' . PHP_EOL;
                            break;
                        case 'woff':
                        case 'woff2':
                        case 'ttf':
                        case 'otf':
                            $htmlOutput['header'] .= '<link rel="preload" href="./' . htmlspecialchars($file) . '" as="font" type="font/' . $fileType . '" crossorigin="anonymous" />' . PHP_EOL;
                            break;
                        default:
                            $htmlOutput['body'] .= '<!-- Unsupported file type: ' . htmlspecialchars($file) . ' -->' . PHP_EOL;
                            break;
                    }
                }
            }
        }

        return $htmlOutput;
    }



    public static function generateJavaScriptImports(array $ArrayModul, $isNode = false): array
    {
        // Répertoire de base où se trouvent les fichiers de cache
        $cacheDir = BASE_DIR . '/cache/';
    
        // Initialisation du tableau pour stocker les fichiers chargés
        $loadedFiles = [
            'js' => [],
            'css' => [],
            'scripts' => [],
            'document' => [],
            'body' => [],
            'widget' => []
        ];
    
        // Chargement du fichier Global_cache.php
        $globalCacheFile = $cacheDir . 'Global_cache.php';
        if (file_exists($globalCacheFile)) {
            $globalCache = include $globalCacheFile;
            if (is_array($globalCache)) {
                foreach ($loadedFiles as $key => &$section) {
                    if (isset($globalCache[$key]) && is_array($globalCache[$key])) {
                        $section = array_merge($section, $globalCache[$key]);
                    }
                }
            }
        }
    
        // Chargement des fichiers spécifiques aux modules
        foreach ($ArrayModul as $module) {
            $moduleCacheFile = $cacheDir . $module . '_cache.php';
            if (file_exists($moduleCacheFile)) {
                $moduleCache = include $moduleCacheFile;
                foreach ($loadedFiles as $key => &$section) {
                    if (isset($moduleCache[$key]) && is_array($moduleCache[$key])) {
                        $section = array_merge($section, $moduleCache[$key]);
                    }
                }
            }
        }
    
        // Initialisation des clés dans $importStatements
        $importStatements = [
            'import' => '', // Initialisation de la clé 'import'
            'body' => ''    // Initialisation de la clé 'body'
        ];
    
        // Liste pour vérifier les doublons
        $alreadyImported = [];
    
        if ($isNode) {
            foreach (['js', 'scripts', 'document', 'body', 'widget'] as $section) {
                if (isset($loadedFiles[$section]) && is_array($loadedFiles[$section])) {
                    foreach ($loadedFiles[$section] as $file) {
                        if (!in_array($file, $alreadyImported)) {  // Vérification des doublons
                            $importStatements['import'] .= "require('./" . htmlspecialchars($file) . "');\n";
                            $alreadyImported[] = $file;  // Ajouter le fichier à la liste des fichiers importés
                        }
                    }
                }
            }
        } else {
            foreach (['js', 'scripts', 'document', 'body', 'widget'] as $section) {
                if (isset($loadedFiles[$section]) && is_array($loadedFiles[$section])) {
                    foreach ($loadedFiles[$section] as $file) {
                        if (!in_array($file, $alreadyImported)) {  // Vérification des doublons
                            $fileName = pathinfo($file, PATHINFO_FILENAME);
                            $className = str_replace(' ', '', ucwords($fileName));
                            $importStatements['import'] .= "import { $className } from './" . htmlspecialchars($file) . "';\n";
                            $alreadyImported[] = $file;  // Ajouter le fichier à la liste des fichiers importés
    
                            if (in_array($section, ['js', 'scripts', 'document'])) {
                                $ClassNameVar = str_replace('_', '', $className);
                                $importStatements['body'] .= 'let ' . $ClassNameVar . ' = new ' . $className . "();\n";
                            }
                        }
                    }
                }
            }
        }
    
        return $importStatements;
    }
    
    



    /**
     * Fonction récursive pour parcourir un répertoire et importer tous les fichiers PHP
     *
     * @param string $directory Le chemin du répertoire à parcourir
     */
    public static function importPHPFilesFromDirectory($directory)
    {
        // Vérifier si le répertoire existe
        if (!is_dir($directory)) {
            return;
        }

        // Parcourir les fichiers et sous-dossiers
        $files = scandir($directory);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue; // Ignorer les dossiers "." et ".."
            }

            $filePath = $directory . '/' . $file;

            // Si c'est un dossier, appeler récursivement la fonction
            if (is_dir($filePath)) {
                self::importPHPFilesFromDirectory($filePath);
            }

            // Si c'est un fichier PHP, l'inclure
            if (is_file($filePath) && pathinfo($filePath, PATHINFO_EXTENSION) === 'php') {
                require_once $filePath;
            }
        }
    }
   
    public static function importNodeLibraries($nodeModulesPath = 'node_modules', $packageJsonPath = 'package.json') {
        try {
            // Chemin vers le fichier package.json
            $packageJsonFullPath = BASE_DIR . '/' . $packageJsonPath;

            // Vérifie si package.json existe
            if (!file_exists($packageJsonFullPath)) {
                throw new Exception('Le fichier package.json n\'existe pas.');
            }

            // Lire le contenu de package.json
            $packageJsonContent = file_get_contents($packageJsonFullPath);
            $packageData = json_decode($packageJsonContent, true);

            // Vérifier si le contenu a été bien décodé
            if (is_null($packageData) || !isset($packageData['dependencies'])) {
                throw new Exception('Impossible de lire ou décoder package.json ou pas de dépendances trouvées.');
            }

            // Liste des dépendances
            $dependencies = $packageData['dependencies'];

            // Chemin vers node_modules
            $fullPath = BASE_DIR . '/' . $nodeModulesPath;

            // Vérifie si le dossier node_modules existe
            if (!is_dir($fullPath)) {
                throw new Exception('Le dossier node_modules n\'existe pas.');
            }

            $output = '';

            // Parcourir les dépendances pour importer les fichiers correspondants
            foreach ($dependencies as $library => $version) {
                // Vérifier si la bibliothèque fait partie de la liste à ignorer
                if (in_array($library, self::$ignoredLibraries)) {
                    continue; // Passer à la bibliothèque suivante si elle est ignorée
                }

                $libraryPath = $fullPath . '/' . $library;

                // Cherche des fichiers .min.js ou .js dans la bibliothèque
                $jsFiles = glob($libraryPath . '/**/*.min.js') ?: glob($libraryPath . '/**/*.js');
                $cssFiles = glob($libraryPath . '/**/*.min.css') ?: glob($libraryPath . '/**/*.css');

                // Si des fichiers JS sont trouvés, ajouter les balises <script>
                foreach ($jsFiles as $jsFile) {
                    $relativePath = str_replace(BASE_DIR, '', $jsFile);
                    $output .= '<script type="text/javascript" src="' . $relativePath . '"></script>' . PHP_EOL;
                }

                // Si des fichiers CSS sont trouvés, ajouter les balises <link>
                foreach ($cssFiles as $cssFile) {
                    $relativePath = str_replace(BASE_DIR, '', $cssFile);
                    $output .= '<link rel="stylesheet" href="' . $relativePath . '">' . PHP_EOL;
                }

                // Gérer les exceptions pour les bibliothèques sans fichiers minifiés comme crypto-js
                if (empty($jsFiles) && $library === 'crypto-js') {
                    $cryptoJsPath = $libraryPath . '/crypto-js.js';
                    if (file_exists($cryptoJsPath)) {
                        $relativePath = str_replace(BASE_DIR, '', $cryptoJsPath);
                        $output .= '<script type="text/javascript" src="' . $relativePath . '"></script>' . PHP_EOL;
                    } else {
                        $output .= 'Aucun fichier JS trouvé pour crypto-js.' . PHP_EOL;
                    }
                }

                // Gérer Tailwind CSS si pas de fichier minifié trouvé
                if (empty($cssFiles) && $library === 'tailwindcss') {
                    $tailwindCssPath = $libraryPath . '/dist/tailwind.css'; // Chemin à ajuster si nécessaire
                    if (file_exists($tailwindCssPath)) {
                        $relativePath = str_replace(BASE_DIR, '', $tailwindCssPath);
                        $output .= '<link rel="stylesheet" href="' . $relativePath . '">' . PHP_EOL;
                    } else {
                        $output .= 'Aucun fichier CSS trouvé pour tailwindcss.' . PHP_EOL;
                    }
                }
            }

            return $output;
        } catch (Exception $e) {
            // Gérer les erreurs de manière centralisée
            error_log($e->getMessage());
            return 'Erreur lors de l\'import des bibliothèques : ' . $e->getMessage();
        }
    }
    



}
