<?php

namespace Module_DevMode;

use Core\ConfigAjax;
use Standard\Standard_statusCode;

class DevMode_Ajax extends ConfigAjax
{
    public function __construct()
    {
        $this->ListRequest = [
            'runTests' => [
                'argument' => [],
                'Perm' => 0,
                'Receive' => 'POST'
            ],
            'streamCommand' => [
                'argument' => [], // Désactive la validation d'arguments stricte
                'Perm' => 0,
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
            'getLogs' => [
                'argument' => [
                    'limit' => 'INT'
                ],
                'Perm' => 0,
                'Receive' => 'GET'
            ],
            'getPerfMetrics' => [
                'argument' => [
                    'limit' => 'INT'
                ],
                'Perm' => 0,
                'Receive' => 'GET'
            ],
            'clearLogs' => [
                'argument' => [],
                'Perm' => 0,
                'Receive' => 'POST'
            ],
        ];
    }

    /**
     * Point d'entrée pour le streaming des commandes CLI
     */
    public function streamCommand(): void
    {
        // Récupère la commande depuis $_POST brut, un paramètre JSON ou $_GET
        $jsonInput = json_decode(file_get_contents('php://input'), true);
        $command = $_POST['command'] ?? $jsonInput['command'] ?? $_GET['command'] ?? '';

        DevMode_Controller::streamCommand($command);
        exit;
    }

    public function runTests(): Standard_statusCode
    {
        $data = DevMode_Controller::runAllTests();
        return new Standard_statusCode(200, $data);
    }

    public function runBenchmarks(): Standard_statusCode
    {
        $data = DevMode_Controller::runPerformanceBenchmarks();
        return new Standard_statusCode(200, $data);
    }

    public function getReports(): Standard_statusCode
    {
        $data = DevMode_Controller::getReports();
        return new Standard_statusCode(200, $data);
    }

    public function getSystemInfo(): Standard_statusCode
    {
        $data = DevMode_Controller::getSystemInfo();
        return new Standard_statusCode(200, $data);
    }

    public function getSecurityAudit(): Standard_statusCode
    {
        $data = DevMode_Controller::getSecurityAudit();
        return new Standard_statusCode(200, $data);
    }

    public function getLogs(): Standard_statusCode
    {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
        $data = DevMode_Controller::getLogs($limit);
        return new Standard_statusCode(200, $data);
    }

    public function getPerfMetrics(): Standard_statusCode
    {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        $data = DevMode_Controller::getPerfMetrics($limit);
        return new Standard_statusCode(200, $data);
    }

    public function clearLogs(): Standard_statusCode
    {
        $success = DevMode_Controller::clearLogsAndMetrics();
        $status = $success ? 200 : 500;
        return new Standard_statusCode($status, [
            'success' => $success,
            'message' => $success ? 'Logs et métriques effacés avec succès.' : 'Erreur lors de la suppression.'
        ]);
    }
}