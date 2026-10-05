<?php

namespace Module_DevMode;

use Core\ConfigAjax;
use Core\ConfigUser;
use Standard\Standard_statusCode;

class DevMode_Ajax extends ConfigAjax
{
    public function __construct()
    {
        $this->ListRequest = [
            'runTests' => [
                'argument' => [],
                'Perm' => 0, // Accessible en test / dev
                'Receive' => 'POST'
            ],
            'runBenchmarks' => [
                'argument' => [],
                'Perm' => 0,
                'Receive' => 'POST'
            ],
            'getReports' => [
                'argument' => [],
                'Perm' => 0,
                'Receive' => 'GET'
            ],
            'getSystemInfo' => [
                'argument' => [],
                'Perm' => 0,
                'Receive' => 'GET'
            ],
            'getSecurityAudit' => [
                'argument' => [],
                'Perm' => 0,
                'Receive' => 'GET'
            ],
        ];
    }

    /**
     * Exécute la suite de tests unitaires.
     */
    public function runTests(): Standard_statusCode
    {
        $data = DevMode_Controller::runAllTests();
        return new Standard_statusCode(200, $data);
    }

    /**
     * Exécute la suite de benchmarks de performance.
     */
    public function runBenchmarks(): Standard_statusCode
    {
        $data = DevMode_Controller::runPerformanceBenchmarks();
        return new Standard_statusCode(200, $data);
    }

    /**
     * Récupère les derniers rapports et l'historique.
     */
    public function getReports(): Standard_statusCode
    {
        $data = DevMode_Controller::getReports();
        return new Standard_statusCode(200, $data);
    }

    /**
     * Récupère les métriques système du serveur.
     */
    public function getSystemInfo(): Standard_statusCode
    {
        $data = DevMode_Controller::getSystemInfo();
        return new Standard_statusCode(200, $data);
    }

    /**
     * Récupère les informations d'audit de sécurité.
     */
    public function getSecurityAudit(): Standard_statusCode
    {
        $data = DevMode_Controller::getSecurityAudit();
        return new Standard_statusCode(200, $data);
    }
}
