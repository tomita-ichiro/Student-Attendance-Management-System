<?php
declare(strict_types=1);

require_once 'db_config.php';
session_start();

if (empty($_SESSION['teacherID'])) {
    header('Location: login.php');
    exit();
}

$teacherID = (int) $_SESSION['teacherID'];

$stmt = $pdo->prepare('SELECT STAFF_NAME, STAFF_EMAIL FROM STAFFS WHERE STAFF_ID = :teacherID');
$stmt->execute([':teacherID' => $teacherID]);
$teacher = $stmt->fetch();

if (!$teacher) {
    echo 'Error fetching teacher details.';
    exit();
}

$teacherName = $teacher['STAFF_NAME'];
$teacherEmail = $teacher['STAFF_EMAIL'];

$classStmt = $pdo->prepare('SELECT CLASS_ID, CLASS_NAME, CLASS_PLATFORM FROM CLASSES WHERE TEACHER_ID = :teacherID ORDER BY CLASS_ID DESC');
$classStmt->execute([':teacherID' => $teacherID]);
$classes = $classStmt->fetchAll();

$faceCountStmt = $pdo->query('SELECT COUNT(DISTINCT STUDENT_ID) AS CNT FROM STUDENT_FACE_PROFILES');
$faceEnrolledCount = (int) (($faceCountStmt->fetch()['CNT'] ?? 0));

$aiAttStmt = $pdo->prepare(
    "SELECT COUNT(*) AS CNT
     FROM ATTENDANCE a
     JOIN CLASSES c ON a.CLASS_ID = c.CLASS_ID
     WHERE c.TEACHER_ID = :teacherID
       AND a.ATTENDED = 'Y'
       AND a.VERIFICATION_METHOD LIKE 'FACE_%'"
);
$aiAttStmt->execute([':teacherID' => $teacherID]);
$aiVerifiedCount = (int) (($aiAttStmt->fetch()['CNT'] ?? 0));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Teacher Dashboard | AI-SAMS</title>
    <link rel="stylesheet" href="css/dashboard-teacher-style.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>
<body>
<?php require 'sidebar-teacher.php'; ?>

<div class="main--content">
    <div class="header--wrapper">
        <div class="header--title">
            <span>Teacher</span>
            <h2>Dashboard</h2>
        </div>
        <div class="user--info">
            <img src="images/teacher.png" alt="Teacher Profile">
        </div>
    </div>

    <div class="card--container">
        <h3 class="main--title">Overview & Quick Actions</h3>
        <div class="card--wrapper">
            <div class="payment--card light-blue">
                <div class="card--header">
                    <div class="amount">
                        <span class="title">Profile</span>
                        <span class="title">Name: <?= htmlspecialchars($teacherName) ?></span>
                        <span class="title">Teacher ID: <?= htmlspecialchars((string) $teacherID) ?></span>
                        <span class="title">Email: <?= htmlspecialchars($teacherEmail) ?></span>
                    </div>
                    <i class="fas fa-user icon dark-blue"></i>
                </div>
            </div>

            <a href="face-attendance-teacher.php" style="text-decoration:none; color:inherit;">
                <div class="payment--card light-pink">
                    <div class="card--header">
                        <div class="amount">
                            <span class="title">AI Face Scanner</span>
                            <span class="card-detail">AI Check-ins: <?= $aiVerifiedCount ?></span>
                        </div>
                        <i class="fas fa-camera icon purple"></i>
                    </div>
                </div>
            </a>

            <a href="face-enroll-teacher.php" style="text-decoration:none; color:inherit;">
                <div class="payment--card light-red">
                    <div class="card--header">
                        <div class="amount">
                            <span class="title">Face Enrollment</span>
                            <span class="card-detail">Enrolled Profiles: <?= $faceEnrolledCount ?></span>
                        </div>
                        <i class="fas fa-id-card icon red"></i>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="tabular--wrapper">
        <h3 class="main--title">List of Classes</h3>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Bil.</th>
                        <th>Class</th>
                        <th>Location / Platform</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($classes)): ?>
                        <?php foreach ($classes as $idx => $row): ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td><?= htmlspecialchars($row['CLASS_NAME']) ?></td>
                                <td><?= htmlspecialchars($row['CLASS_PLATFORM']) ?></td>
                                <td>
                                    <a href="view-class-teacher.php?classID=<?= (int) $row['CLASS_ID'] ?>">Roster</a> |
                                    <a href="face-attendance-teacher.php?classId=<?= (int) $row['CLASS_ID'] ?>">Launch AI Scan</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4">No classes assigned yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
