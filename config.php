<?php
// Charger les dépendances via Composer
require_once __DIR__ . '/vendor/autoload.php';
require_once BASE_DIR . 'Core/GlobalCore.php';
// Importer les classes nécessaires

use Core\Router;
use Core\ConfigPerm;
use Core\GlobalCore;
use Core\ConfigProtect;
use Core\DatabaseConnection;
// Initialiser GlobalCore
$core = new GlobalCore();

// Configurer l'autoloading PSR-4
$core->configureAutoloading();


// Initialiser la base de données
DatabaseConnection::init();
GlobalCore::importPHPFilesFromDirectory(BASE_DIR . 'Module/');

$link = GlobalCore::getPathName();
ConfigProtect::boot();
