<?php
declare(strict_types=1);

require_once 'db_config.php';
session_start();

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['studentID'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Access denied. Please log in.']);
    exit();
}

$studentID = (int) $_SESSION['studentID'];
$inputData = json_decode((string) file_get_contents('php://input'), true);
$classID = isset($inputData['classID']) ? (int) $inputData['classID'] : 0;
$attendanceID = isset($inputData['attendanceID']) ? (int) $inputData['attendanceID'] : 0;

if ($classID <= 0) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Missing classID parameter.']);
    exit();
}

if ($attendanceID > 0) {
    $stmt = $pdo->prepare(
        "UPDATE ATTENDANCE
         SET ATTENDED = 'Y', VERIFICATION_METHOD = 'MANUAL', VERIFIED_AT = :now
         WHERE ATTENDANCE_ID = :aid AND STUDENT_ID = :studentID AND CLASS_ID = :classID AND ATTENDED = 'N'"
    );
    $stmt->execute([
        ':now' => sams_now(),
        ':aid' => $attendanceID,
        ':studentID' => $studentID,
        ':classID' => $classID,
    ]);
} else {
    $stmt = $pdo->prepare(
        "UPDATE ATTENDANCE
         SET ATTENDED = 'Y', VERIFICATION_METHOD = 'MANUAL', VERIFIED_AT = :now
         WHERE STUDENT_ID = :studentID AND CLASS_ID = :classID AND ATTENDED = 'N'"
    );
    $stmt->execute([
        ':now' => sams_now(),
        ':studentID' => $studentID,
        ':classID' => $classID,
    ]);
}

echo json_encode(['status' => 'success', 'updatedRows' => $stmt->rowCount()]);
