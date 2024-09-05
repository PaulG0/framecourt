<?php
require 'core/configDatabase.php';
require 'core/configRouter.php';
require 'core/configequest.php';
require 'core/configResponse.php';
require 'core/configAjaxHandler.php';
require 'standard/StandardStatusCode.php';

use Core\ConfigRouter;
use Core\ConfigAjaxHandler;
use Core\DatabaseConnection;

DatabaseConnection::init();

$router = new ConfigRouter();
$ajaxHandler = new ConfigAjaxHandler();

// Ajoutez des actions AJAX ici
$ajaxHandler->addAction('exampleAction', function($data) {
    $response = ['message' => 'Example action executed'];
    Core\ConfigResponse::json($response);
});

// Route pour gérer les requêtes AJAX
$router->addRoute('/ajax-handler', function() use ($ajaxHandler) {
    $ajaxHandler->handleRequest();
});

$url = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$router->dispatch($url);
?>
