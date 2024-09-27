<?php
namespace Global;

use Core\ConfigAjax;
use Standard\Standard_statusCode;
use Core\ConfigUser;
class Global_Ajax extends ConfigAjax
{
    public function __construct()
    {
        $this->ListRequest = [
            'connectLogin' => [
                'argument' => [
                    ['Login', ['type' => 'text']],
                    ['password', ['type' => 'text']]
                ], // Arguments attendus
                'Perm' => 0, // L'utilisateur n'a pas besoin d'être authentifié pour se connecter
                'Receive' => 'POST' // Méthode HTTP autorisée
            ],
        ];
    }

     /**
     * Traitement de la connexion de l'utilisateur
     * 
     * @param string $Login
     * @param string $password
     * @return Standard_statusCode
     */
    public function connectLogin( $Login, $password): Standard_statusCode
    {
    $data = array('user' => "dzdqzdz" );
            return new Standard_statusCode(200,  $data);

    }
    
}
