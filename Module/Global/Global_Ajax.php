<?php
namespace Global;

use Core\ConfigAjax;
use Standard\Standard_statusCode;

class Global_Ajax extends ConfigAjax
{
    public function __construct()
    {
        $this->ListRequest = [
            'saveData2' => [
                'argument' => [], // Pas d'arguments
                'Perm' => 0, // Utilisateur doit être authentifié
                'Receive' => 'DELETE' // Méthode HTTP autorisée
            ] 
        ];
    }

    public function saveData2(): Standard_statusCode
    {
        // Logique de traitement pour saveData2
        return new Standard_statusCode(200, ['result' => 'Success']);
    }
}

