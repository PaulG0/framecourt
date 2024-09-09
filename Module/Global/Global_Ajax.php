<?php

namespace Global;

use Core\ConfigAjax;
use Standard\Standard_statusCode;

class Global_Ajax extends ConfigAjax
{
    protected $ListRequest = [
        'saveData' => [
          'Perm'=>1,
          'argument'=>[
            ['POST', 'name',  ['type'=>'text',]],
            ['POST',  'email', ['type'=> 'mail','default' => 'N/A']],
          ]
        ],
    ];

    // Exemple de fonction pour sauver des données
    public function saveData(String $name, String $email) : Standard_statusCode
    {
      $data = ['name' => $name, 'email' => $email];
        return new Standard_statusCode($data);
    }


}

