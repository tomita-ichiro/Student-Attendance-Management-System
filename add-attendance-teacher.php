<?php
declare(strict_types=1);

require_once 'db_config.php';
session_start();

if (empty($_SESSION['teacherID'])) {
    header('Location: login.php');
    exit();
}

$teacherID = (int) $_SESSION['teacherID'];

$stmt = $pdo->prepare('SELECT CLASS_ID, CLASS_NAME FROM CLASSES WHERE TEACHER_ID = :teacherID ORDER BY CLASS_ID ASC');
$stmt->execute([':teacherID' => $teacherID]);
$classes = $stmt->fetchAll();

$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $classID = (int) ($_POST['classid'] ?? 0);
    $rawDateTime = trim((string) ($_POST['dateTime'] ?? ''));

    // Verify class belongs to this teacher
    $ownStmt = $pdo->prepare('SELECT CLASS_ID FROM CLASSES WHERE CLASS_ID = :cid AND TEACHER_ID = :tid');
    $ownStmt->execute([':cid' => $classID, ':tid' => $teacherID]);

    if (!$ownStmt->fetch()) {
        $errorMessage = 'Invalid class selection.';
    } elseif ($rawDateTime === '') {
        $errorMessage = 'Please select a valid date and time.';
    } else {
        $formattedTime = date('Y-m-d H:i:s', strtotime($rawDateTime));
        $enrollStmt = $pdo->prepare('SELECT STUDENT_ID FROM ENROLLS WHERE CLASS_ID = :classID');
        $enrollStmt->execute([':classID' => $classID]);
        $students = $enrollStmt->fetchAll(PDO::FETCH_COLUMN);

        if (count($students) > 0) {
            $insertStmt = $pdo->prepare(
                "INSERT INTO ATTENDANCE (CLASS_ID, STUDENT_ID, ATTENDANCE_TIME, ATTENDED, VERIFICATION_METHOD)
                 VALUES (:classID, :studentID, :attTime, 'N', 'MANUAL')"
            );
            foreach ($students as $studentID) {
                $insertStmt->execute([
                    ':classID' => $classID,
                    ':studentID' => (int) $studentID,
                    ':attTime' => $formattedTime,
                ]);
            }
            $successMessage = 'Attendance session created for ' . count($students) . ' enrolled students.';
        } else {
            $errorMessage = 'No students enrolled in this class.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Attendance | AI-SAMS</title>
    <link rel="stylesheet" href="css/add-course-teacher.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<?php require 'sidebar-teacher.php'; ?>

<div class="main-content">
    <div class="header-wrapper">
        <div class="header-title">
            <span>Teacher</span>
            <h2>Add Attendance Session</h2>
        </div>
        <img src="images/teacher.png" alt="Teacher">
    </div>

    <div class="container">
        <h3 class="main-title">Create Attendance Session</h3>

        <?php if ($successMessage !== ''): ?>
            <div class="notification-message success"><?= htmlspecialchars($successMessage) ?></div>
        <?php elseif ($errorMessage !== ''): ?>
            <div class="notification-message error"><?= htmlspecialchars($errorMessage) ?></div>
        <?php endif; ?>

        <form id="add-attendance-form" class="add-course-form" method="POST" action="add-attendance-teacher.php">
            <label for="dateTime">Date and Time:</label>
            <input type="datetime-local" id="dateTime" name="dateTime" required>

            <label for="classid">Class:</label>
            <select id="classid" name="classid" required>
                <option value="" disabled selected>Select Class</option>
                <?php foreach ($classes as $class): ?>
                    <option value="<?= (int) $class['CLASS_ID'] ?>">
                        <?= htmlspecialchars($class['CLASS_NAME']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <div class="form-buttons">
                <a href="manage-attendance.php" class="cancel-btn">Cancel</a>
                <button type="submit" id="add-course-btn" class="submit-btn">Create Session</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
