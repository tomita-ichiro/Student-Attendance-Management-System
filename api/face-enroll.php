<?php
declare(strict_types=1);

/**
 * Face Profile Enrollment API
 *
 * GET    /api/face-enroll.php?model=faceapi-128d
 * POST   /api/face-enroll.php   { studentId, model, embedding | samples[] }
 * DELETE /api/face-enroll.php   { studentId, model }
 */

require_once __DIR__ . '/auth.php';

$auth = sams_require_face_api_auth();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'GET') {
    $modelFilter = $_GET['model'] ?? '';
    $sql = "
        SELECT
            s.STUDENT_ID,
            s.STUDENT_NAME,
            s.STUDENT_EMAIL,
            s.STUDENT_GENDER,
            p.MODEL_NAME,
            p.SAMPLE_COUNT,
            p.UPDATED_AT
        FROM STUDENTS s
        LEFT JOIN STUDENT_FACE_PROFILES p
            ON s.STUDENT_ID = p.STUDENT_ID
            " . ($modelFilter !== '' ? "AND p.MODEL_NAME = :model" : "") . "
        ORDER BY s.STUDENT_ID ASC
    ";

    $stmt = $pdo->prepare($sql);
    if ($modelFilter !== '') {
        $stmt->execute([':model' => $modelFilter]);
    } else {
        $stmt->execute();
    }

    $grouped = [];
    while ($row = $stmt->fetch()) {
        $sid = (int) $row['STUDENT_ID'];
        if (!isset($grouped[$sid])) {
            $grouped[$sid] = [
                'studentId' => $sid,
                'name' => $row['STUDENT_NAME'],
                'email' => $row['STUDENT_EMAIL'],
                'gender' => $row['STUDENT_GENDER'],
                'profiles' => [],
            ];
        }
        if (!empty($row['MODEL_NAME'])) {
            $grouped[$sid]['profiles'][$row['MODEL_NAME']] = [
                'model' => $row['MODEL_NAME'],
                'sampleCount' => (int) $row['SAMPLE_COUNT'],
                'updatedAt' => $row['UPDATED_AT'],
            ];
        }
    }

    sams_json_response([
        'status' => 'ok',
        'supportedModels' => SAMS_SUPPORTED_FACE_MODELS,
        'students' => array_values($grouped),
    ]);
}

if ($method === 'POST') {
    $body = sams_read_json_body();
    $studentId = isset($body['studentId']) ? (int) $body['studentId'] : 0;
    $model = isset($body['model']) ? trim((string) $body['model']) : 'faceapi-128d';

    if ($studentId <= 0) {
        sams_json_response(['status' => 'error', 'message' => 'Valid studentId is required.'], 422);
    }
    if (!sams_is_supported_model($model)) {
        sams_json_response([
            'status' => 'error',
            'message' => 'Unsupported model. Allowed: ' . implode(', ', SAMS_SUPPORTED_FACE_MODELS),
        ], 422);
    }

    // Verify student exists
    $studentStmt = $pdo->prepare('SELECT STUDENT_ID, STUDENT_NAME, STUDENT_EMAIL FROM STUDENTS WHERE STUDENT_ID = :sid');
    $studentStmt->execute([':sid' => $studentId]);
    $student = $studentStmt->fetch();
    if (!$student) {
        sams_json_response(['status' => 'error', 'message' => 'Student not found.'], 404);
    }

    // Accept either a single `embedding` or multiple `samples` (averaged for higher robustness)
    $samples = [];
    if (isset($body['samples']) && is_array($body['samples']) && count($body['samples']) > 0) {
        $samples = $body['samples'];
    } elseif (isset($body['embedding']) && is_array($body['embedding'])) {
        $samples = [$body['embedding']];
    } else {
        sams_json_response([
            'status' => 'error',
            'message' => 'Provide either embedding (float[128]) or samples (array of float[128]).',
        ], 422);
    }

    try {
        $shouldNormalize = ($model === 'sface-128d');
        $finalVector = sams_average_embeddings($samples, $shouldNormalize);
    } catch (InvalidArgumentException $ex) {
        sams_json_response(['status' => 'error', 'message' => $ex->getMessage()], 422);
    }

    $now = sams_now();
    $sampleCount = count($samples);
    $embeddingJson = json_encode($finalVector);

    // Driver-agnostic upsert (works identically in SQLite and MySQL/MariaDB)
    $checkStmt = $pdo->prepare(
        'SELECT PROFILE_ID FROM STUDENT_FACE_PROFILES WHERE STUDENT_ID = :sid AND MODEL_NAME = :model'
    );
    $checkStmt->execute([':sid' => $studentId, ':model' => $model]);
    $existing = $checkStmt->fetch();

    if ($existing) {
        $upd = $pdo->prepare(
            'UPDATE STUDENT_FACE_PROFILES
             SET EMBEDDING_JSON = :emb,
                 SAMPLE_COUNT = :cnt,
                 ENROLLED_BY_STAFF_ID = :staffId,
                 UPDATED_AT = :updatedAt
             WHERE PROFILE_ID = :pid'
        );
        $upd->execute([
            ':emb' => $embeddingJson,
            ':cnt' => $sampleCount,
            ':staffId' => $auth['staffId'],
            ':updatedAt' => $now,
            ':pid' => $existing['PROFILE_ID'],
        ]);
    } else {
        $ins = $pdo->prepare(
            'INSERT INTO STUDENT_FACE_PROFILES
                (STUDENT_ID, MODEL_NAME, EMBEDDING_JSON, SAMPLE_COUNT, ENROLLED_BY_STAFF_ID, UPDATED_AT)
             VALUES
                (:sid, :model, :emb, :cnt, :staffId, :updatedAt)'
        );
        $ins->execute([
            ':sid' => $studentId,
            ':model' => $model,
            ':emb' => $embeddingJson,
            ':cnt' => $sampleCount,
            ':staffId' => $auth['staffId'],
            ':updatedAt' => $now,
        ]);
    }

    sams_json_response([
        'status' => 'ok',
        'message' => 'Face profile enrolled successfully.',
        'student' => [
            'studentId' => (int) $student['STUDENT_ID'],
            'name' => $student['STUDENT_NAME'],
            'email' => $student['STUDENT_EMAIL'],
        ],
        'profile' => [
            'model' => $model,
            'dimensions' => count($finalVector),
            'sampleCount' => $sampleCount,
            'updatedAt' => $now,
        ],
    ], 201);
}

if ($method === 'DELETE') {
    $body = sams_read_json_body();
    $studentId = isset($body['studentId']) ? (int) $body['studentId'] : 0;
    $model = isset($body['model']) ? trim((string) $body['model']) : '';

    if ($studentId <= 0) {
        sams_json_response(['status' => 'error', 'message' => 'Valid studentId is required.'], 422);
    }

    if ($model !== '') {
        $del = $pdo->prepare('DELETE FROM STUDENT_FACE_PROFILES WHERE STUDENT_ID = :sid AND MODEL_NAME = :model');
        $del->execute([':sid' => $studentId, ':model' => $model]);
    } else {
        $del = $pdo->prepare('DELETE FROM STUDENT_FACE_PROFILES WHERE STUDENT_ID = :sid');
        $del->execute([':sid' => $studentId]);
    }

    sams_json_response([
        'status' => 'ok',
        'deletedRows' => $del->rowCount(),
    ]);
}

sams_json_response(['status' => 'error', 'message' => 'Method not allowed.'], 405);
