<?php
namespace Core;

class ConfigRequest {
    /**
     * Récupère une valeur GET.
     * @param string $key La clé GET.
     * @return mixed La valeur GET ou null.
     */
    public static function get($key) {
        return isset($_GET[$key]) ? $_GET[$key] : null;
    }

    /**
     * Récupère une valeur POST.
     * @param string $key La clé POST.
     * @return mixed La valeur POST ou null.
     */
    public static function post($key) {
        return isset($_POST[$key]) ? $_POST[$key] : null;
    }

    /**
     * Récupère les données JSON de la requête.
     * @return array Les données JSON décodées.
     */
    public static function json() {
        return json_decode(file_get_contents('php://input'), true);
    }
}
?>
