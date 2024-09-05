<?php
namespace Core;

class ConfigAjaxHandler {
    private $actions = [];

    /**
     * Ajoute une action AJAX.
     * @param string $action Le nom de l'action.
     * @param callable $callback La fonction de rappel pour l'action.
     */
    public function addAction($action, $callback) {
        $this->actions[$action] = $callback;
    }

    /**
     * Gère la requête AJAX.
     */
    public function handleRequest() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = ConfigRequest::json();
            $action = $data['action'] ?? null;

            if ($action && isset($this->actions[$action])) {
                call_user_func($this->actions[$action], $data);
            } else {
                ConfigResponse::status(400, ['error' => 'Invalid action']);
            }
        } else {
            ConfigResponse::status(405, ['error' => 'Invalid request method']);
        }
    }
}
?>
