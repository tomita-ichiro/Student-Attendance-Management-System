<?php
declare(strict_types=1);

/**
 * Automated End-to-End Verification Suite for AI-SAMS
 *
 * Verifies:
 *  1. Zero Oracle oci_* leftovers & clean syntax on every PHP file
 *  2. SQLite auto-bootstrap schema + synthetic seed integrity + bcrypt password auth
 *  3. Pure PHP 128-D face embedding math (Euclidean + Cosine + Averaging + Thresholding)
 *  4. Live HTTP REST API end-to-end tests against PHP built-in server:
 *     - Rejects unauthenticated API requests (401)
 *     - Enrolls student #1001 for faceapi-128d (multi-sample average) and sface-128d
 *     - Matches enrolled student via face-attendance.php and marks Present with confidence %
 *     - Protects against duplicate check-ins (alreadyMarked: true)
 *     - Rejects unknown face embeddings (matched: false) and logs audit events
 *     - Returns live roster & audit logs via attendance-live.php
 */

$rootDir = dirname(__DIR__);
$failures = [];
$passed = 0;

function check(bool $cond, string $label): void
{
    global $failures, $passed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failures[] = $label;
        echo "[FAIL] {$label}\n";
    }
}

function makeVec(int $seed, float $noise = 0.0): array
{
    $vec = [];
    for ($i = 0; $i < 128; $i++) {
        $vec[] = round(sin(($i + 1) * ($seed + 0.41)) * 0.25 + $noise, 6);
    }
    return $vec;
}

// 1. Check zero oci_* references across active PHP files & run php -l
$phpFiles = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($rootDir));
foreach ($it as $file) {
    /** @var SplFileInfo $file */
    if (!$file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }
    $path = $file->getPathname();
    if (str_contains($path, DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR) || str_contains($path, DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR)) {
        continue;
    }
    $phpFiles[] = $path;
}

$ociLeftovers = [];
$lintErrors = [];
foreach ($phpFiles as $pf) {
    $src = (string) file_get_contents($pf);
    if (preg_match('/\boci_\w+\s*\(/', $src)) {
        $ociLeftovers[] = basename($pf);
    }
    $out = [];
    $code = 0;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($pf) . ' 2>&1', $out, $code);
    if ($code !== 0) {
        $lintErrors[] = basename($pf) . ': ' . implode(' ', $out);
    }
}
check(count($ociLeftovers) === 0, 'No Oracle oci_* calls remain (' . count($phpFiles) . ' PHP files scanned)');
check(count($lintErrors) === 0, 'All ' . count($phpFiles) . ' PHP files pass syntax lint (php -l)');

// 2. Unit test pure PHP face math
require_once $rootDir . '/includes/face_math.php';
$vA = makeVec(1001);
$vA2 = makeVec(1001, 0.003);
$vOther = makeVec(9999);
$avgA = sams_average_embeddings([$vA, $vA2], false);
$distSame = sams_euclidean_distance($avgA, $vA2);
$distDiff = sams_euclidean_distance($avgA, $vOther);
check($distSame < 0.05 && $distDiff > 1.0, "Euclidean distance separates matching ({$distSame}) vs non-matching ({$distDiff}) vectors");

$cosSame = sams_cosine_similarity(sams_l2_normalize($vA), sams_l2_normalize($vA2));
$cosDiff = sams_cosine_similarity(sams_l2_normalize($vA), sams_l2_normalize($vOther));
check($cosSame > 0.99 && $cosDiff < 0.35, "Cosine similarity separates matching ({$cosSame}) vs non-matching ({$cosDiff}) vectors");

// 3. Test isolated SQLite bootstrap + bcrypt auth
$tmpDb = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sams_e2e_' . getmypid() . '_' . time() . '.sqlite';
@unlink($tmpDb);
putenv('DB_DRIVER=sqlite');
putenv('SQLITE_PATH=' . $tmpDb);
putenv('FACE_API_KEY=test-ci-face-key');

require_once $rootDir . '/db_config.php';
$teacherRow = $pdo->query("SELECT * FROM STAFFS WHERE STAFF_EMAIL = 'teacher@sams.local'")->fetch();
check($teacherRow !== false && sams_verify_password('demo1234', (string) $teacherRow['STAFF_PASSWORD']), 'SQLite auto-bootstrap seeds synthetic teacher account with bcrypt password');

// 4. Spin up live local PHP server and test REST API end-to-end
$port = 18088 + (getmypid() % 200);
$baseUrl = "http://127.0.0.1:{$port}";
$cmd = escapeshellarg(PHP_BINARY) . " -S 127.0.0.1:{$port} -t " . escapeshellarg($rootDir);
$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];
$env = array_merge($_ENV, getenv(), [
    'DB_DRIVER' => 'sqlite',
    'SQLITE_PATH' => $tmpDb,
    'FACE_API_KEY' => 'test-ci-face-key',
]);
$proc = proc_open($cmd, $descriptors, $pipes, $rootDir, $env);
check(is_resource($proc), "Started local PHP server on {$baseUrl}");

function httpJson(string $method, string $url, ?array $body = null, array $headers = []): array
{
    $hdrLines = ['Accept: application/json'];
    if ($body !== null) {
        $hdrLines[] = 'Content-Type: application/json';
    }
    foreach ($headers as $k => $v) {
        $hdrLines[] = "{$k}: {$v}";
    }
    $ctx = stream_context_create([
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $hdrLines),
            'content' => $body !== null ? json_encode($body) : '',
            'ignore_errors' => true,
            'timeout' => 8,
        ],
    ]);
    $raw = @file_get_contents($url, false, $ctx);
    $statusLine = $http_response_header[0] ?? 'HTTP/1.1 000';
    preg_match('/\s(\d{3})\s/', $statusLine, $m);
    $statusCode = isset($m[1]) ? (int) $m[1] : 0;
    return [
        'status' => $statusCode,
        'body' => $raw !== false ? json_decode($raw, true) : null,
        'raw' => $raw,
    ];
}

// Wait for server socket readiness
$ready = false;
for ($i = 0; $i < 30; $i++) {
    $sock = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
    if (is_resource($sock)) {
        fclose($sock);
        $ready = true;
        break;
    }
    usleep(100000);
}
check($ready, 'Local PHP HTTP server accepting connections');

try {
    $apiHeaders = ['X-API-Key' => 'test-ci-face-key'];

    // 4a. Unauthenticated request blocked
    $unauth = httpJson('GET', "{$baseUrl}/api/face-enroll.php");
    check($unauth['status'] === 401, 'Unauthenticated API request returns HTTP 401');

    // 4b. Enroll student #1001 for web (faceapi-128d) with 3 samples
    $enrollWeb = httpJson('POST', "{$baseUrl}/api/face-enroll.php", [
        'studentId' => 1001,
        'model' => 'faceapi-128d',
        'samples' => [makeVec(1001, 0.0), makeVec(1001, 0.002), makeVec(1001, -0.002)],
    ], $apiHeaders);
    check(
        $enrollWeb['status'] === 201 && ($enrollWeb['body']['profile']['sampleCount'] ?? 0) === 3,
        'POST /api/face-enroll.php stores averaged 3-sample faceapi-128d profile'
    );

    // 4c. Enroll student #1002 for Python OpenCV (sface-128d)
    $enrollPy = httpJson('POST', "{$baseUrl}/api/face-enroll.php", [
        'studentId' => 1002,
        'model' => 'sface-128d',
        'samples' => [makeVec(1002)],
    ], $apiHeaders);
    check(
        $enrollPy['status'] === 201 && ($enrollPy['body']['profile']['model'] ?? '') === 'sface-128d',
        'POST /api/face-enroll.php stores L2-normalized sface-128d profile'
    );

    // 4d. Check in student #1001 via faceapi-128d
    $checkin1 = httpJson('POST', "{$baseUrl}/api/face-attendance.php", [
        'classId' => 1,
        'attendanceDate' => '2026-12-19',
        'model' => 'faceapi-128d',
        'embedding' => makeVec(1001, 0.004),
        'clientSource' => 'web-scanner',
    ], $apiHeaders);
    check(
        $checkin1['status'] === 200
        && ($checkin1['body']['matched'] ?? false) === true
        && ($checkin1['body']['alreadyMarked'] ?? true) === false
        && ($checkin1['body']['student']['studentId'] ?? 0) === 1001
        && ($checkin1['body']['confidence'] ?? 0) > 90.0,
        'POST /api/face-attendance.php matches student #1001 (faceapi-128d) and marks Present'
    );

    // 4e. Duplicate check-in is idempotent
    $checkinDup = httpJson('POST', "{$baseUrl}/api/face-attendance.php", [
        'classId' => 1,
        'attendanceDate' => '2026-12-19',
        'model' => 'faceapi-128d',
        'embedding' => makeVec(1001, 0.002),
        'clientSource' => 'web-scanner',
    ], $apiHeaders);
    check(
        $checkinDup['status'] === 200
        && ($checkinDup['body']['matched'] ?? false) === true
        && ($checkinDup['body']['alreadyMarked'] ?? false) === true,
        'Duplicate face scan returns alreadyMarked=true without double-marking'
    );

    // 4f. Check in student #1002 via Python OpenCV sface-128d
    $checkinPy = httpJson('POST', "{$baseUrl}/api/face-attendance.php", [
        'classId' => 1,
        'attendanceDate' => '2026-12-19',
        'model' => 'sface-128d',
        'embedding' => makeVec(1002, 0.001),
        'clientSource' => 'python-opencv',
    ], $apiHeaders);
    check(
        $checkinPy['status'] === 200
        && ($checkinPy['body']['matched'] ?? false) === true
        && ($checkinPy['body']['verificationMethod'] ?? '') === 'FACE_PYTHON'
        && ($checkinPy['body']['student']['studentId'] ?? 0) === 1002,
        'POST /api/face-attendance.php matches student #1002 (sface-128d) via Python client'
    );

    // 4g. Unknown face is rejected
    $unknown = httpJson('POST', "{$baseUrl}/api/face-attendance.php", [
        'classId' => 1,
        'attendanceDate' => '2026-12-19',
        'model' => 'faceapi-128d',
        'embedding' => makeVec(77777),
        'clientSource' => 'web-scanner',
    ], $apiHeaders);
    check(
        $unknown['status'] === 200 && ($unknown['body']['matched'] ?? true) === false,
        'Unknown face vector is rejected (matched=false)'
    );

    // 4h. Live roster reflects 2 present + audit feed populated
    $roster = httpJson('GET', "{$baseUrl}/api/attendance-live.php?classId=1&date=2026-12-19&model=faceapi-128d", null, $apiHeaders);
    check(
        $roster['status'] === 200
        && ($roster['body']['summary']['present'] ?? 0) === 2
        && count($roster['body']['logs'] ?? []) >= 4,
        'GET /api/attendance-live.php returns 2 Present students and >=4 audit log records'
    );
} finally {
    if (is_resource($proc)) {
        proc_terminate($proc);
        proc_close($proc);
    }
    @unlink($tmpDb);
}

echo "\nSummary: {$passed} passed, " . count($failures) . " failed.\n";
exit(count($failures) === 0 ? 0 : 1);
