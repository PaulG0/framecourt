<?php
namespace Core;

class ConfigRouter {
    private $routes = [];

    /**
     * Ajoute une route et son callback.
     * @param string $route L'URL de la route.
     * @param callable $callback La fonction de rappel pour la route.
     */
    public function addRoute($route, $callback) {
        $this->routes[$route] = $callback;
    }

    /**
     * Dispatch la requête vers le bon callback.
     * @param string $url L'URL demandée.
     */
    public function dispatch($url) {
        foreach ($this->routes as $route => $callback) {
            if ($route === $url) {
                call_user_func($callback);
                return;
            }
        }
        echo "No route found for URL: " . $url;
    }
}
?>
