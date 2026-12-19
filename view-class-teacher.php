<?php
declare(strict_types=1);

require_once 'db_config.php';
session_start();

if (empty($_SESSION['teacherID'])) {
    header('Location: login.php');
    exit();
}

$classID = isset($_GET['classID']) ? (int) $_GET['classID'] : 0;
$classData = null;
$students = [];

if ($classID > 0) {
    $classStmt = $pdo->prepare('SELECT * FROM CLASSES WHERE CLASS_ID = :classID');
    $classStmt->execute([':classID' => $classID]);
    $classData = $classStmt->fetch();

    $studentStmt = $pdo->prepare(
        'SELECT
            s.STUDENT_ID,
            s.STUDENT_NAME,
            s.STUDENT_EMAIL,
            COUNT(p.PROFILE_ID) AS FACE_PROFILE_COUNT
         FROM ENROLLS e
         JOIN STUDENTS s ON e.STUDENT_ID = s.STUDENT_ID
         LEFT JOIN STUDENT_FACE_PROFILES p ON p.STUDENT_ID = s.STUDENT_ID
         WHERE e.CLASS_ID = :classID
         GROUP BY s.STUDENT_ID, s.STUDENT_NAME, s.STUDENT_EMAIL
         ORDER BY s.STUDENT_ID ASC'
    );
    $studentStmt->execute([':classID' => $classID]);
    $students = $studentStmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Class Roster | AI-SAMS</title>
    <link rel="stylesheet" href="css/classes-teacher-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php require 'sidebar-teacher.php'; ?>

    <div class="main-content">
        <div class="header-wrapper">
            <div class="header-title">
                <span>Teacher</span>
                <h2>Class Roster</h2>
            </div>
            <img src="images/teacher.png" alt="Teacher">
        </div>

        <div class="tabular-wrapper">
            <h3 class="main-title">
                <?= htmlspecialchars($classData['CLASS_NAME'] ?? 'Unknown Class') ?>
            </h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Bil.</th>
                            <th>Name</th>
                            <th>Student ID</th>
                            <th>Email</th>
                            <th>Face Biometric Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($students)): ?>
                            <?php foreach ($students as $index => $student): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= htmlspecialchars($student['STUDENT_NAME']) ?></td>
                                    <td><?= htmlspecialchars((string) $student['STUDENT_ID']) ?></td>
                                    <td><?= htmlspecialchars($student['STUDENT_EMAIL']) ?></td>
                                    <td>
                                        <?php if ((int) $student['FACE_PROFILE_COUNT'] > 0): ?>
                                            <span style="color:#166534; font-weight:600;">Enrolled</span>
                                        <?php else: ?>
                                            <a href="face-enroll-teacher.php?studentId=<?= (int) $student['STUDENT_ID'] ?>">Enroll Face</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5">No students found for this class.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="button-container">
                <a href="classes-teacher.php" class="btn return-btn">Return</a>
            </div>
        </div>
    </div>
</body>
</html>
