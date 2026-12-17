<?php

declare(strict_types=1);

use Tracker\Config;
use Tracker\Database;
use Tracker\Http;
use Tracker\Origin;
use Tracker\Visit;
use Tracker\VisitRepository;

require __DIR__ . '/../../src/bootstrap.php';

header('Vary: Origin');
header('Cache-Control: no-store');
try {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (!Origin::isAllowed($origin, Config::origins())) {
        Http::json(403, ['error' => 'Website origin is not allowed.']);
    }
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Max-Age: 600');
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if ($method === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
    if ($method !== 'POST') {
        header('Allow: POST, OPTIONS');
        Http::json(405, ['error' => 'Method not allowed.']);
    }
    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($contentType !== 'application/json') {
        Http::json(415, ['error' => 'Content-Type must be application/json.']);
    }
    $body = file_get_contents('php://input', false, null, 0, 4097);
    if ($body === false || strlen($body) > 4096 || (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 4096) {
        Http::json(413, ['error' => 'Request is too large.']);
    }
    $visit = Visit::fromJson($origin, $body);
    (new VisitRepository(Database::connect()))->record($visit);
    http_response_code(204);
} catch (InvalidArgumentException $exception) {
    Http::json(400, ['error' => $exception->getMessage()]);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    Http::json(503, ['error' => 'Tracking is temporarily unavailable.']);
}
