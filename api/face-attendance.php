<?php
declare(strict_types=1);

/**
 * Live Face Recognition Attendance Check-In API
 *
 * POST /api/face-attendance.php
 * Body:
 * {
 *   "classId": 1,
 *   "attendanceDate": "2026-12-19",   // optional, defaults to today (Y-m-d)
 *   "model": "faceapi-128d",          // or "sface-128d"
 *   "embedding": [ ... 128 floats ... ],
 *   "clientSource": "web-scanner"     // or "python-opencv"
 * }
 */

require_once __DIR__ . '/auth.php';

$auth = sams_require_face_api_auth();
if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    sams_json_response(['status' => 'error', 'message' => 'Only POST is allowed.'], 405);
}

$body = sams_read_json_body();
$classId = isset($body['classId']) ? (int) $body['classId'] : 0;
$model = isset($body['model']) ? trim((string) $body['model']) : 'faceapi-128d';
$clientSource = isset($body['clientSource']) ? trim((string) $body['clientSource']) : 'web-scanner';
$attendanceDate = isset($body['attendanceDate']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $body['attendanceDate'])
    ? (string) $body['attendanceDate']
    : date('Y-m-d');

if ($classId <= 0) {
    sams_json_response(['status' => 'error', 'message' => 'Valid classId is required.'], 422);
}
if (!sams_is_supported_model($model)) {
    sams_json_response([
        'status' => 'error',
        'message' => 'Unsupported model. Allowed: ' . implode(', ', SAMS_SUPPORTED_FACE_MODELS),
    ], 422);
}

try {
    $probe = sams_validate_embedding($body['embedding'] ?? null);
    if ($model === 'sface-128d') {
        $probe = sams_l2_normalize($probe);
    }
} catch (InvalidArgumentException $ex) {
    sams_json_response(['status' => 'error', 'message' => $ex->getMessage()], 422);
}

// Verify class exists (and teacher ownership when authenticated via teacher session)
$classStmt = $pdo->prepare('SELECT CLASS_ID, CLASS_NAME, TEACHER_ID FROM CLASSES WHERE CLASS_ID = :cid');
$classStmt->execute([':cid' => $classId]);
$classRow = $classStmt->fetch();
if (!$classRow) {
    sams_json_response(['status' => 'error', 'message' => 'Class not found.'], 404);
}
if ($auth['role'] === 'teacher' && (int) $classRow['TEACHER_ID'] !== (int) $auth['staffId']) {
    sams_json_response(['status' => 'error', 'message' => 'Forbidden: class is assigned to another teacher.'], 403);
}

// Fetch enrolled students who have a registered face profile for this model
$candStmt = $pdo->prepare(
    'SELECT s.STUDENT_ID, s.STUDENT_NAME, s.STUDENT_EMAIL, p.EMBEDDING_JSON
     FROM ENROLLS e
     JOIN STUDENTS s ON e.STUDENT_ID = s.STUDENT_ID
     JOIN STUDENT_FACE_PROFILES p ON s.STUDENT_ID = p.STUDENT_ID AND p.MODEL_NAME = :model
     WHERE e.CLASS_ID = :cid'
);
$candStmt->execute([':model' => $model, ':cid' => $classId]);

$candidates = [];
while ($row = $candStmt->fetch()) {
    $decoded = json_decode((string) $row['EMBEDDING_JSON'], true);
    if (!is_array($decoded) || count($decoded) !== SAMS_EMBEDDING_DIM) {
        continue;
    }
    $candidates[] = [
        'STUDENT_ID' => (int) $row['STUDENT_ID'],
        'STUDENT_NAME' => $row['STUDENT_NAME'],
        'STUDENT_EMAIL' => $row['STUDENT_EMAIL'],
        'EMBEDDING' => array_map('floatval', $decoded),
    ];
}

$threshold = sams_get_model_threshold($model);
$now = sams_now();

if (count($candidates) === 0) {
    $logStmt = $pdo->prepare(
        'INSERT INTO FACE_RECOGNITION_LOGS
            (CLASS_ID, STUDENT_ID, MODEL_NAME, MATCHED, SCORE, METRIC, CONFIDENCE, CLIENT_SOURCE, NOTE, CREATED_AT)
         VALUES
            (:cid, NULL, :model, 0, NULL, :metric, 0, :src, :note, :createdAt)'
    );
    $logStmt->execute([
        ':cid' => $classId,
        ':model' => $model,
        ':metric' => $model === 'sface-128d' ? 'cosine' : 'euclidean',
        ':src' => $clientSource,
        ':note' => 'No enrolled students have face profiles for this model.',
        ':createdAt' => $now,
    ]);

    sams_json_response([
        'status' => 'no_profiles',
        'matched' => false,
        'message' => 'No students in this class have an enrolled face profile for model ' . $model . '.',
        'className' => $classRow['CLASS_NAME'],
    ], 200);
}

$result = sams_find_best_face_match($probe, $candidates, $model, $threshold);
$verificationMethod = ($clientSource === 'python-opencv' || $model === 'sface-128d') ? 'FACE_PYTHON' : 'FACE_WEB';

if (!$result['matched']) {
    $logStmt = $pdo->prepare(
        'INSERT INTO FACE_RECOGNITION_LOGS
            (CLASS_ID, STUDENT_ID, MODEL_NAME, MATCHED, SCORE, METRIC, CONFIDENCE, CLIENT_SOURCE, NOTE, CREATED_AT)
         VALUES
            (:cid, NULL, :model, 0, :score, :metric, :conf, :src, :note, :createdAt)'
    );
    $logStmt->execute([
        ':cid' => $classId,
        ':model' => $model,
        ':score' => $result['score'],
        ':metric' => $result['metric'],
        ':conf' => $result['confidence'],
        ':src' => $clientSource,
        ':note' => 'Face did not pass similarity threshold (' . $threshold . ').',
        ':createdAt' => $now,
    ]);

    sams_json_response([
        'status' => 'unmatched',
        'matched' => false,
        'message' => 'Face not recognized among students enrolled in this class.',
        'score' => $result['score'],
        'metric' => $result['metric'],
        'threshold' => $threshold,
        'confidence' => $result['confidence'],
    ], 200);
}

$matchedStudent = $result['candidate'];
$studentId = (int) $matchedStudent['STUDENT_ID'];

// Check existing attendance row for this class + student + date
$attCheck = $pdo->prepare(
    'SELECT ATTENDANCE_ID, ATTENDED, ATTENDANCE_TIME, VERIFICATION_METHOD, CONFIDENCE_SCORE
     FROM ATTENDANCE
     WHERE CLASS_ID = :cid
       AND STUDENT_ID = :sid
       AND SUBSTR(ATTENDANCE_TIME, 1, 10) = :attDate
     ORDER BY ATTENDANCE_ID DESC
     LIMIT 1'
);
$attCheck->execute([
    ':cid' => $classId,
    ':sid' => $studentId,
    ':attDate' => $attendanceDate,
]);
$existingAtt = $attCheck->fetch();

$alreadyMarked = false;
$attendanceTimeOut = $now;

if ($existingAtt) {
    if ($existingAtt['ATTENDED'] === 'Y') {
        $alreadyMarked = true;
        $attendanceTimeOut = $existingAtt['ATTENDANCE_TIME'];
    } else {
        $updAtt = $pdo->prepare(
            'UPDATE ATTENDANCE
             SET ATTENDED = :attended,
                 VERIFICATION_METHOD = :vmethod,
                 CONFIDENCE_SCORE = :conf,
                 VERIFIED_AT = :verifiedAt
             WHERE ATTENDANCE_ID = :aid'
        );
        $updAtt->execute([
            ':attended' => 'Y',
            ':vmethod' => $verificationMethod,
            ':conf' => $result['confidence'],
            ':verifiedAt' => $now,
            ':aid' => $existingAtt['ATTENDANCE_ID'],
        ]);
        $attendanceTimeOut = $existingAtt['ATTENDANCE_TIME'];
    }
} else {
    $attendanceTimestamp = $attendanceDate . ' ' . date('H:i:s');
    $insAtt = $pdo->prepare(
        'INSERT INTO ATTENDANCE
            (CLASS_ID, STUDENT_ID, ATTENDANCE_TIME, ATTENDED, VERIFICATION_METHOD, CONFIDENCE_SCORE, VERIFIED_AT)
         VALUES
            (:cid, :sid, :attTime, :attended, :vmethod, :conf, :verifiedAt)'
    );
    $insAtt->execute([
        ':cid' => $classId,
        ':sid' => $studentId,
        ':attTime' => $attendanceTimestamp,
        ':attended' => 'Y',
        ':vmethod' => $verificationMethod,
        ':conf' => $result['confidence'],
        ':verifiedAt' => $now,
    ]);
    $attendanceTimeOut = $attendanceTimestamp;
}

// Write recognition audit entry
$logNote = $alreadyMarked ? 'Verified face (attendance already marked).' : 'Verified face and marked Present.';
$logStmt = $pdo->prepare(
    'INSERT INTO FACE_RECOGNITION_LOGS
        (CLASS_ID, STUDENT_ID, MODEL_NAME, MATCHED, SCORE, METRIC, CONFIDENCE, CLIENT_SOURCE, NOTE, CREATED_AT)
     VALUES
        (:cid, :sid, :model, 1, :score, :metric, :conf, :src, :note, :createdAt)'
);
$logStmt->execute([
    ':cid' => $classId,
    ':sid' => $studentId,
    ':model' => $model,
    ':score' => $result['score'],
    ':metric' => $result['metric'],
    ':conf' => $result['confidence'],
    ':src' => $clientSource,
    ':note' => $logNote,
    ':createdAt' => $now,
]);

// Compute updated live class attendance summary
$summaryStmt = $pdo->prepare(
    "SELECT
        COUNT(DISTINCT e.STUDENT_ID) AS TOTAL_ENROLLED,
        COUNT(DISTINCT CASE WHEN a.ATTENDED = 'Y' THEN e.STUDENT_ID END) AS TOTAL_PRESENT
     FROM ENROLLS e
     LEFT JOIN ATTENDANCE a
        ON a.STUDENT_ID = e.STUDENT_ID
        AND a.CLASS_ID = e.CLASS_ID
        AND SUBSTR(a.ATTENDANCE_TIME, 1, 10) = :attDate
     WHERE e.CLASS_ID = :cid"
);
$summaryStmt->execute([':cid' => $classId, ':attDate' => $attendanceDate]);
$summary = $summaryStmt->fetch() ?: ['TOTAL_ENROLLED' => 0, 'TOTAL_PRESENT' => 0];

sams_json_response([
    'status' => 'ok',
    'matched' => true,
    'alreadyMarked' => $alreadyMarked,
    'message' => $alreadyMarked
        ? ($matchedStudent['STUDENT_NAME'] . ' is already marked Present.')
        : ('Attendance marked Present for ' . $matchedStudent['STUDENT_NAME'] . '.'),
    'student' => [
        'studentId' => $studentId,
        'name' => $matchedStudent['STUDENT_NAME'],
        'email' => $matchedStudent['STUDENT_EMAIL'],
    ],
    'score' => $result['score'],
    'metric' => $result['metric'],
    'threshold' => $threshold,
    'confidence' => $result['confidence'],
    'verificationMethod' => $verificationMethod,
    'attendanceDate' => $attendanceDate,
    'attendanceTime' => $attendanceTimeOut,
    'summary' => [
        'present' => (int) $summary['TOTAL_PRESENT'],
        'total' => (int) $summary['TOTAL_ENROLLED'],
    ],
]);
