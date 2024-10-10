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



/**
     * Authentifie l'utilisateur via AJAX.
     * 
     * @param string $Login Nom d'utilisateur
     * @param string $password Mot de passe
     * @return Standard_statusCode Statut et réponse en JSON
     */
    public function connectLogin($Login, $password): Standard_statusCode
    {
        // Authentifier l'utilisateur
        $user = ConfigUser::authenticate($Login, $password);

        if ($user) {
            // Si authentifié, envoyer les informations de l'utilisateur
            $data = [
                'status' => 'success',
                'user' => [
                    'id' => $user['Id_users'],
                    'firstname' => $user['firstname'],
                    'lastname' => $user['lastname'],
                    'mail' => $user['mail'],
                    'perm' => $user['perm']
                ]
            ];
            return new Standard_statusCode(200, $data);
        } else {
            // Si échec, retourner une erreur
            $data = [
                'status' => 'error',
                'message' => 'Login ou mot de passe incorrect.'
            ];
            return new Standard_statusCode(200, $data);
        }
    }

}
