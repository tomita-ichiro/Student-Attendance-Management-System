<?php
declare(strict_types=1);

require_once 'db_config.php';
session_start();

if (empty($_SESSION['studentID'])) {
    header('Location: login.php');
    exit();
}

$studentID = (int) $_SESSION['studentID'];
$stmt = $pdo->prepare('SELECT STUDENT_NAME, STUDENT_EMAIL FROM STUDENTS WHERE STUDENT_ID = :studentID');
$stmt->execute([':studentID' => $studentID]);
$student = $stmt->fetch();

if (!$student) {
    echo 'Error fetching student details.';
    exit();
}

$studentName = $student['STUDENT_NAME'];
$studentEmail = $student['STUDENT_EMAIL'];

$enrolledStmt = $pdo->prepare(
    'SELECT c.CLASS_ID, c.CLASS_NAME, c.CLASS_PLATFORM
     FROM ENROLLS e
     JOIN CLASSES c ON e.CLASS_ID = c.CLASS_ID
     WHERE e.STUDENT_ID = :studentID
     ORDER BY c.CLASS_ID ASC'
);
$enrolledStmt->execute([':studentID' => $studentID]);
$enrolledClasses = $enrolledStmt->fetchAll();

$faceStmt = $pdo->prepare('SELECT COUNT(*) AS CNT FROM STUDENT_FACE_PROFILES WHERE STUDENT_ID = :studentID');
$faceStmt->execute([':studentID' => $studentID]);
$hasFaceProfile = ((int) ($faceStmt->fetch()['CNT'] ?? 0)) > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Student Dashboard | AI-SAMS</title>
    <link rel="stylesheet" href="css/dashboard-student-style.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>
<body>
    <?php require 'sidebar-student.php'; ?>

    <div class="main--content">
        <div class="header--wrapper">
            <div class="header--title">
                <span>Student</span>
                <h2>Dashboard</h2>
            </div>
            <div class="user--info">
                <img src="images/student-icon2.jpg" alt="Student">
            </div>
        </div>

        <div class="card--container">
            <h3 class="main--title">Menu</h3>
            <div class="card--wrapper">
                <div class="payment--card light-blue">
                    <div class="card--header">
                        <div class="amount">
                            <span class="title">Profile</span>
                            <span class="title">Name: <?= htmlspecialchars($studentName) ?></span>
                            <span class="title">Student ID: <?= htmlspecialchars((string) $studentID) ?></span>
                            <span class="title">Email: <?= htmlspecialchars($studentEmail) ?></span>
                        </div>
                        <i class="fas fa-user icon dark-blue"></i>
                    </div>
                </div>

                <a href="course-student.php" style="text-decoration:none; color:inherit;">
                    <div class="payment--card light-purple">
                        <div class="card--header">
                            <div class="amount">
                                <span class="title">Enrolled Classes</span>
                                <span class="card-detail">Total: <?= count($enrolledClasses) ?></span>
                            </div>
                            <i class="fas fa-briefcase icon dark-purple"></i>
                        </div>
                    </div>
                </a>

                <a href="attendance-student.php" style="text-decoration:none; color:inherit;">
                    <div class="payment--card light-red">
                        <div class="card--header">
                            <div class="amount">
                                <span class="title">AI Face Status</span>
                                <span class="card-detail"><?= $hasFaceProfile ? 'Face Profile Active' : 'Not Enrolled Yet' ?></span>
                            </div>
                            <i class="fas fa-id-card icon dark-red"></i>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <div class="tabular--wrapper">
            <h3 class="main--title">My Enrolled Classes</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Bil</th>
                            <th>Class ID</th>
                            <th>Class Name</th>
                            <th>Platform / Venue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($enrolledClasses)): ?>
                            <?php foreach ($enrolledClasses as $idx => $row): ?>
                                <tr>
                                    <td><?= $idx + 1 ?></td>
                                    <td><?= htmlspecialchars((string) $row['CLASS_ID']) ?></td>
                                    <td><?= htmlspecialchars($row['CLASS_NAME']) ?></td>
                                    <td><?= htmlspecialchars($row['CLASS_PLATFORM']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4">You are not enrolled in any classes yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
