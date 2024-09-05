<?php
namespace Core;

class ConfigResponse {
    /**
     * Envoie une réponse JSON.
     * @param mixed $data Les données à envoyer en JSON.
     */
    public static function json($data) {
        header('Content-Type: application/json');
        echo json_encode($data);
    }

    /**
     * Envoie une réponse avec un code de statut.
     * @param int $statusCode Le code de statut HTTP.
     * @param mixed $data Les données à envoyer.
     */
    public static function status($statusCode, $data = null) {
        http_response_code($statusCode);
        if ($data) {
            self::json($data);
        }
    }
}
?>
