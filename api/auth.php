<?php
declare(strict_types=1);

/**
 * Shared JSON API Authentication & Response Helper for AI-SAMS Face Recognition Endpoints.
 *
 * Accepts EITHER:
 *  - Active Teacher or Admin PHP session (browser UI)
 *  - Matching X-API-Key header against FACE_API_KEY env var (Python OpenCV camera client)
 */

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../includes/face_math.php';

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    session_start();
}

function sams_json_response(array $payload, int $statusCode = 200): void
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
    }
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function sams_read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        sams_json_response([
            'status' => 'error',
            'message' => 'Invalid JSON request body.',
        ], 400);
    }
    return $decoded;
}

/**
 * Authorize caller as teacher, admin, or API key client.
 *
 * @return array{role: string, staffId: int|null, authMode: string}
 */
function sams_require_face_api_auth(): array
{
    $configuredKey = sams_env('FACE_API_KEY', 'change-me-local-face-api-key');
    $headerKey = $_SERVER['HTTP_X_API_KEY'] ?? '';

    if ($headerKey !== '' && $configuredKey !== '' && hash_equals($configuredKey, $headerKey)) {
        return [
            'role' => 'service',
            'staffId' => null,
            'authMode' => 'api-key',
        ];
    }

    if (!empty($_SESSION['teacherID'])) {
        return [
            'role' => 'teacher',
            'staffId' => (int) $_SESSION['teacherID'],
            'authMode' => 'session',
        ];
    }

    if (!empty($_SESSION['AdminID'])) {
        return [
            'role' => 'admin',
            'staffId' => (int) $_SESSION['AdminID'],
            'authMode' => 'session',
        ];
    }

    sams_json_response([
        'status' => 'error',
        'message' => 'Unauthorized. Sign in as a teacher/admin or supply a valid X-API-Key header.',
    ], 401);
}

function sams_get_model_threshold(string $model): float
{
    if ($model === 'sface-128d') {
        return (float) sams_env('SFACE_COSINE_THRESHOLD', '0.38');
    }
    return (float) sams_env('FACE_DISTANCE_THRESHOLD', '0.52');
}
