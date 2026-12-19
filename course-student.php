<?php
declare(strict_types=1);

require_once 'db_config.php';
session_start();

if (empty($_SESSION['studentID'])) {
    header('Location: login.php');
    exit();
}

$studentID = (int) $_SESSION['studentID'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['classID'])) {
    $classID = (int) $_POST['classID'];
    $existsStmt = $pdo->prepare('SELECT 1 FROM ENROLLS WHERE STUDENT_ID = :sid AND CLASS_ID = :cid');
    $existsStmt->execute([':sid' => $studentID, ':cid' => $classID]);
    if (!$existsStmt->fetch()) {
        $insStmt = $pdo->prepare(
            'INSERT INTO ENROLLS (STUDENT_ID, CLASS_ID, ENROLLS_TIME) VALUES (:studentID, :classID, :enrollsTime)'
        );
        $insStmt->execute([
            ':studentID' => $studentID,
            ':classID' => $classID,
            ':enrollsTime' => sams_now(),
        ]);
    }
    header('Location: course-student.php');
    exit();
}

$enrolledStmt = $pdo->prepare(
    'SELECT c.CLASS_ID, c.CLASS_NAME
     FROM CLASSES c
     WHERE c.CLASS_ID IN (SELECT CLASS_ID FROM ENROLLS WHERE STUDENT_ID = :studentID)
     ORDER BY c.CLASS_ID ASC'
);
$enrolledStmt->execute([':studentID' => $studentID]);
$enrolledResult = $enrolledStmt->fetchAll();

$notEnrolledStmt = $pdo->prepare(
    'SELECT c.CLASS_ID, c.CLASS_NAME
     FROM CLASSES c
     WHERE c.CLASS_ID NOT IN (SELECT CLASS_ID FROM ENROLLS WHERE STUDENT_ID = :studentID)
     ORDER BY c.CLASS_ID ASC'
);
$notEnrolledStmt->execute([':studentID' => $studentID]);
$notEnrolledResult = $notEnrolledStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Enroll Class | AI-SAMS</title>
    <link rel="stylesheet" href="css/course-student-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php require 'sidebar-student.php'; ?>

    <div class="main-content">
        <div class="header-wrapper">
            <div class="header-title">
                <span>Student</span>
                <h2>Enroll Class</h2>
            </div>
            <img src="images/student-icon2.jpg" alt="Student" width="50" height="50">
        </div>

        <div class="container">
            <h3 class="main-title">Classes</h3>
            <div class="classes-section">
                <div class="enrolled-classes">
                    <h4>Enrolled Classes</h4>
                    <div class="class-list" id="enrolled">
                        <?php if (!empty($enrolledResult)): ?>
                            <?php foreach ($enrolledResult as $row): ?>
                                <div class="class-item">
                                    <h3><?= htmlspecialchars($row['CLASS_NAME']) ?></h3>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>No classes enrolled yet.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="not-enrolled-classes">
                    <h4>Classes Not Yet Enrolled</h4>
                    <div class="class-list" id="not-enrolled">
                        <?php if (!empty($notEnrolledResult)): ?>
                            <?php foreach ($notEnrolledResult as $row): ?>
                                <div class="class-item">
                                    <h3><?= htmlspecialchars($row['CLASS_NAME']) ?></h3>
                                </div>
                                <form action="course-student.php" method="POST">
                                    <input type="hidden" name="classID" value="<?= (int) $row['CLASS_ID'] ?>">
                                    <input type="submit" value="Enroll" class="register-btn">
                                </form>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>All available classes are enrolled.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
