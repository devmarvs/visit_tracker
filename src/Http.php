<?php

declare(strict_types=1);

namespace Tracker;

final class Http
{
    public static function json(int $status, array $payload): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_THROW_ON_ERROR);
        exit;
    }

    public static function requireDashboardAccess(): void
    {
        $password = Config::get('DASHBOARD_PASSWORD');
        if ($password === '') {
            return;
        }
        if (($_SERVER['PHP_AUTH_USER'] ?? '') !== 'admin'
            || !hash_equals($password, $_SERVER['PHP_AUTH_PW'] ?? '')) {
            header('WWW-Authenticate: Basic realm="Traffic Tracker"');
            http_response_code(401);
            exit('Authentication required.');
        }
    }

    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
