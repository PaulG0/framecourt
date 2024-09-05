<?php
// Charger les dépendances via Composer
require_once __DIR__ . '/vendor/autoload.php';
require_once BASE_DIR.'Core/GlobalCore.php';
// Importer les classes nécessaires

use Core\GlobalCore;
// Initialiser GlobalCore
$core = new GlobalCore();

// Configurer l'autoloading PSR-4
$core->configureAutoloading();

use Core\ConfigPerm;
use Core\EnvManager;
use Core\DatabaseConnection;
use Core\Router;

// Charger les variables d'environnement avec EnvManager
try {
    $envManager = new EnvManager(BASE_DIR . '.env');
} catch (Exception $e) {
    echo 'Erreur : ' . $e->getMessage();
    exit;
}

// Initialiser la base de données
DatabaseConnection::init();


$link = GlobalCore::getPathName();
