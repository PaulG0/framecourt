<?php

namespace Module_Global;

use Core\ConfigAjax;
use Core\ConfigUser;
use Standard\Standard_statusCode;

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
            'Logout' => [
                'argument' => [], // Aucun argument requis
                'Perm' => 1,
                'Receive' => 'GET'
            ],
            'MenuListData' => [
                'argument' => [], // Aucun argument requis
                'Perm' => 1,
                'Receive' => 'GET'
            ],
            'CompagnyChoiceData' => [
                'argument' => [], // Aucun argument requis
                'Perm' => 1,
                'Receive' => 'GET'
            ],
            'CompagnyChoiceNewData' => [
                'argument' => [
                    ['compagny', ['type' => 'Int']]
                ], // Aucun argument requis
                'Perm' => 1,
                'Receive' => 'POST'
            ],
        ];
    }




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
    /**
     * Summary of Logout
     * @return Standard_statusCode
     */
    public function Logout()
    {
        ConfigUser::Logout();
        return new Standard_statusCode(200);
    }
    /**
     * 
     * @return Standard_statusCode
     */
    public function MenuListData()
    {
        $data = Global_Controller::GetMenuListData();
        return new Standard_statusCode(200, $data);
    }
    /**
     * Summary of CompagnyChoiceData
     * @return Standard_statusCode
     */
    public function CompagnyChoiceData()
    {
        $data = Global_Controller::CompagnyChoiceData();
        return new Standard_statusCode(200, $data);
    }

    public function CompagnyChoiceNewData(Int $compagny)
    {
        echo 'test';
        Global_Controller::CompagnyChoiceNewData($compagny);
        return new Standard_statusCode(200);
    }
}
