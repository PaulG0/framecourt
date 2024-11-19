<?php

namespace Module_Business;

use Core\ConfigAjax;
use Core\ConfigUser;
use Standard\Standard_statusCode;

class Business_Ajax extends ConfigAjax
{
    public function __construct()
    {
        $this->ListRequest = [
            'CustomerList' => [
                'argument' => [],
                'Perm' => 1,
                'Receive' => 'POST'
            ],

        ];
    }

    public function CustomerList(): Standard_statusCode
    {
        $result = Business_Controller::CustomerList();
        return new Standard_statusCode(200, $result);
    }
}
