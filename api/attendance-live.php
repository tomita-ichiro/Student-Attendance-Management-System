<?php
declare(strict_types=1);

/**
 * Live Class Attendance Roster & Face Recognition Audit Feed API
 *
 * GET /api/attendance-live.php?classId=1&date=2026-12-19&model=faceapi-128d
 */

require_once __DIR__ . '/auth.php';

$auth = sams_require_face_api_auth();

$classId = isset($_GET['classId']) ? (int) $_GET['classId'] : 0;
$model = isset($_GET['model']) && sams_is_supported_model((string) $_GET['model'])
    ? (string) $_GET['model']
    : 'faceapi-128d';
$date = isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['date'])
    ? (string) $_GET['date']
    : date('Y-m-d');

if ($classId <= 0) {
    sams_json_response(['status' => 'error', 'message' => 'Valid classId query param is required.'], 422);
}

$classStmt = $pdo->prepare('SELECT CLASS_ID, CLASS_NAME, CLASS_PLATFORM, TEACHER_ID FROM CLASSES WHERE CLASS_ID = :cid');
$classStmt->execute([':cid' => $classId]);
$classRow = $classStmt->fetch();
if (!$classRow) {
    sams_json_response(['status' => 'error', 'message' => 'Class not found.'], 404);
}
if ($auth['role'] === 'teacher' && (int) $classRow['TEACHER_ID'] !== (int) $auth['staffId']) {
    sams_json_response(['status' => 'error', 'message' => 'Forbidden.'], 403);
}

$rosterStmt = $pdo->prepare(
    "SELECT
        s.STUDENT_ID,
        s.STUDENT_NAME,
        s.STUDENT_EMAIL,
        p.PROFILE_ID,
        p.SAMPLE_COUNT,
        a.ATTENDED,
        a.ATTENDANCE_TIME,
        a.VERIFICATION_METHOD,
        a.CONFIDENCE_SCORE,
        a.VERIFIED_AT
     FROM ENROLLS e
     JOIN STUDENTS s ON e.STUDENT_ID = s.STUDENT_ID
     LEFT JOIN STUDENT_FACE_PROFILES p
        ON p.STUDENT_ID = s.STUDENT_ID AND p.MODEL_NAME = :model
     LEFT JOIN ATTENDANCE a
        ON a.STUDENT_ID = s.STUDENT_ID
        AND a.CLASS_ID = e.CLASS_ID
        AND SUBSTR(a.ATTENDANCE_TIME, 1, 10) = :attDate
     WHERE e.CLASS_ID = :cid
     ORDER BY s.STUDENT_ID ASC"
);
$rosterStmt->execute([
    ':model' => $model,
    ':attDate' => $date,
    ':cid' => $classId,
]);

$roster = [];
$presentCount = 0;
$faceEnrolledCount = 0;
while ($row = $rosterStmt->fetch()) {
    $isPresent = ($row['ATTENDED'] === 'Y');
    $hasFace = !empty($row['PROFILE_ID']);
    if ($isPresent) {
        $presentCount++;
    }
    if ($hasFace) {
        $faceEnrolledCount++;
    }

    $roster[] = [
        'studentId' => (int) $row['STUDENT_ID'],
        'name' => $row['STUDENT_NAME'],
        'email' => $row['STUDENT_EMAIL'],
        'faceEnrolled' => $hasFace,
        'sampleCount' => $hasFace ? (int) $row['SAMPLE_COUNT'] : 0,
        'attended' => $isPresent,
        'attendanceTime' => $row['ATTENDANCE_TIME'] ?? null,
        'verificationMethod' => $row['VERIFICATION_METHOD'] ?? ($isPresent ? 'MANUAL' : null),
        'confidence' => $row['CONFIDENCE_SCORE'] !== null ? (float) $row['CONFIDENCE_SCORE'] : null,
        'verifiedAt' => $row['VERIFIED_AT'] ?? null,
    ];
}

$logsStmt = $pdo->prepare(
    'SELECT
        l.LOG_ID,
        l.STUDENT_ID,
        s.STUDENT_NAME,
        l.MODEL_NAME,
        l.MATCHED,
        l.SCORE,
        l.METRIC,
        l.CONFIDENCE,
        l.CLIENT_SOURCE,
        l.NOTE,
        l.CREATED_AT
     FROM FACE_RECOGNITION_LOGS l
     LEFT JOIN STUDENTS s ON l.STUDENT_ID = s.STUDENT_ID
     WHERE l.CLASS_ID = :cid
     ORDER BY l.LOG_ID DESC
     LIMIT 15'
);
$logsStmt->execute([':cid' => $classId]);

$logs = [];
while ($l = $logsStmt->fetch()) {
    $logs[] = [
        'logId' => (int) $l['LOG_ID'],
        'studentId' => $l['STUDENT_ID'] !== null ? (int) $l['STUDENT_ID'] : null,
        'studentName' => $l['STUDENT_NAME'] ?? 'Unknown Face',
        'model' => $l['MODEL_NAME'],
        'matched' => ((int) $l['MATCHED']) === 1,
        'score' => $l['SCORE'] !== null ? (float) $l['SCORE'] : null,
        'metric' => $l['METRIC'],
        'confidence' => (float) $l['CONFIDENCE'],
        'clientSource' => $l['CLIENT_SOURCE'],
        'note' => $l['NOTE'],
        'createdAt' => $l['CREATED_AT'],
    ];
}

sams_json_response([
    'status' => 'ok',
    'class' => [
        'classId' => (int) $classRow['CLASS_ID'],
        'className' => $classRow['CLASS_NAME'],
        'platform' => $classRow['CLASS_PLATFORM'],
    ],
    'date' => $date,
    'model' => $model,
    'summary' => [
        'total' => count($roster),
        'present' => $presentCount,
        'absent' => count($roster) - $presentCount,
        'faceEnrolled' => $faceEnrolledCount,
    ],
    'roster' => $roster,
    'logs' => $logs,
]);
