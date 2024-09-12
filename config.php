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
use Core\DatabaseConnection;
use Core\Router;


// Initialiser la base de données
DatabaseConnection::init();
GlobalCore::importPHPFilesFromDirectory(BASE_DIR.'Module/');

$link = GlobalCore::getPathName();
