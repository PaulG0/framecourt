<?php

namespace Module_Data;

use Core\ConfigUser;

class Data_Controller
{
    /**
     * Autorise l'accès uniquement en mode DEBUG=1 ou pour un administrateur (perm >= 3).
     */
    private static function canAccessData(): bool
    {
        if (!ConfigUser::validateSessionAndCookie()) {
            return false;
        }

        $isDebug = isset($_ENV['DEBUG']) && (string)$_ENV['DEBUG'] === '1';
        if ($isDebug) {
            return true;
        }

        if (ConfigUser::getUserPerm() >= 3) {
            return true;
        }

        return false;
    }

    /**
     * Retourne l'état et les métriques de tous les serveurs de bases de données liés au projet.
     */
    public static function getServersOverview(): array
    {
        if (!self::canAccessData()) {
            return ['status' => 'error', 'message' => 'Accès réservé aux administrateurs ou au mode debug.'];
        }

        $servers = Data_Request::getServersOverview();

        $totalServers = count($servers);
        $onlineCount  = 0;
        $totalTables  = 0;
        $totalBytes   = 0;
        $totalRows    = 0;

        foreach ($servers as &$srv) {
            if (($srv['status'] ?? '') === 'online') {
                $onlineCount++;
            }
            $totalTables += (int)($srv['table_count'] ?? 0);
            $totalBytes  += (int)($srv['size_bytes'] ?? 0);
            $totalRows   += (int)($srv['total_rows'] ?? 0);

            $srv['size_formatted'] = self::formatBytes((int)($srv['size_bytes'] ?? 0));

            foreach ($srv['tables'] as &$tbl) {
                $tbl['data_formatted']  = self::formatBytes((int)($tbl['data_bytes'] ?? 0));
                $tbl['index_formatted'] = self::formatBytes((int)($tbl['index_bytes'] ?? 0));
                $tbl['total_formatted'] = self::formatBytes((int)($tbl['total_bytes'] ?? 0));
            }
            unset($tbl);
        }
        unset($srv);

        return [
            'status'  => 'success',
            'summary' => [
                'total_servers'        => $totalServers,
                'online_servers'       => $onlineCount,
                'total_tables'         => $totalTables,
                'total_rows'           => $totalRows,
                'total_size_bytes'     => $totalBytes,
                'total_size_formatted' => self::formatBytes($totalBytes),
            ],
            'servers' => $servers,
        ];
    }

    private static function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 o';
        }
        $units = ['o', 'Ko', 'Mo', 'Go', 'To'];
        $pow   = (int)floor(log($bytes, 1024));
        $pow   = min($pow, count($units) - 1);
        $value = $bytes / (1024 ** $pow);

        return number_format($value, $pow === 0 ? 0 : 2, ',', ' ') . ' ' . $units[$pow];
    }
}