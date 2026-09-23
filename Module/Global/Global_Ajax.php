<?php

namespace Module_Global;

use Core\ConfigAjax;
use Core\ConfigUser;
use Core\ConfigDownload;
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
            'getDownloadSecureLink' => [
                'argument' => [
                    ['file_key', ['type' => 'String']]
                ],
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

    public function CompagnyChoiceNewData(Int $compagny): Standard_statusCode
    {
        $success = Global_Controller::CompagnyChoiceNewData($compagny);
        if (!$success) {
            return new Standard_statusCode(403, ['error' => 'Entreprise non autorisée']);
        }
        return new Standard_statusCode(200, ['success' => true]);
    }

    public function getDownloadSecureLink(string $file_key): Standard_statusCode
    {
        // Vérifie que la clé n’est pas vide
        if (empty($file_key)) {
            return new Standard_statusCode(400, [
                'error' => 'Clé de fichier manquante.'
            ]);
        }

        // Génère une URL sécurisée avec ton ConfigDownload
        $secureUrl = ConfigDownload::generateSecureDownloadLink($file_key);

        if (!$secureUrl) {
            return new Standard_statusCode(500, [
                'error' => 'Impossible de générer le lien de téléchargement sécurisé.'
            ]);
        }

        return new Standard_statusCode(200, [
            'secure_url' => $secureUrl
        ]);
    }
}
