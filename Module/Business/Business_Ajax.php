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
            'CustomerProTypeList' => [
                'argument' => [],
                'Perm' => 0,
                'Receive' => 'GET'
            ],
            'CustomerSaveForm' => [
                'argument' => [
                    ['dataToSave', ['type' => 'String']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'CustomerEditForm' => [
                'argument' => [
                    ['dataToSave', ['type' => 'String']]
                ],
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
    public function CustomerProTypeList(): Standard_statusCode
    {
        $result = Business_Controller::CustomerProTypeList();
        return new Standard_statusCode(200, $result);
    }
    public function CustomerSaveForm($dataToSave): Standard_statusCode
    {
        $result = Business_Controller::CustomerSaveForm($dataToSave);
        return new Standard_statusCode(200);
    }
    public function CustomerEditForm($dataToSave): Standard_statusCode
    {
        $result = Business_Controller::CustomerEditForm($dataToSave);
        return new Standard_statusCode(200);
    }
}
