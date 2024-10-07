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
                    ['Login', ['type' => 'String']],
                    ['password', ['type' => 'String']]
                ],
                'Perm' => 0,
                'Receive' => 'POST'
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
    /*
    public function connectLogin( $Login, $password): Standard_statusCode
    {
    $data = array('user' => "dzdqzdz" );
            return new Standard_statusCode(200,  $data);

    }*/



    public function connectLogin($Login, $password): Standard_statusCode
    {
        error_log("Login: $Login, Password: $password"); // Afficher les données reçues pour vérifier
    
        // Ton code normal ici
        $data = ['user' => 'dzdqzdz'];
        return new Standard_statusCode(200, $data);
    }
    

}
