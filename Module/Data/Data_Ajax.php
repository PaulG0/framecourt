<?php

namespace Module_Data;

use Core\ConfigAjax;
use Standard\Standard_statusCode;

class Data_Ajax extends ConfigAjax
{
    public function __construct()
    {
        $isDebug = isset($_ENV['DEBUG']) && (string)$_ENV['DEBUG'] === '1';

        $this->ListRequest = [
            'ServersOverview' => [
                'argument' => [],
                'Perm'     => $isDebug ? 0 : 3,
                'Receive'  => 'GET'
            ],
        ];
    }

    public function ServersOverview(): Standard_statusCode
    {
        $data = Data_Controller::getServersOverview();
        return new Standard_statusCode(200, $data);
    }
}