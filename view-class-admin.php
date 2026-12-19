<?php
declare(strict_types=1);

require_once 'db_config.php';
session_start();
if (empty($_SESSION['AdminID'])) {
    header('Location: login.php');
    exit();
}

if (!isset($_GET['CLASS_ID']) || empty($_GET['CLASS_ID'])) {
    die('Error: CLASS_ID is required.');
}

$classID = (int) $_GET['CLASS_ID'];

$stmt = $pdo->prepare('SELECT * FROM CLASSES WHERE CLASS_ID = :classID');
$stmt->execute([':classID' => $classID]);
$classDetails = $stmt->fetch();

if (!$classDetails) {
    die('Class not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_starttime = date('Y-m-d H:i:s', strtotime((string) $_POST['class_starttime']));
    $class_endtime = date('Y-m-d H:i:s', strtotime((string) $_POST['class_endtime']));

    $updateStmt = $pdo->prepare(
        'UPDATE CLASSES
         SET CLASS_NAME = :class_name,
             CLASS_DURATION = :class_duration,
             CLASS_CAPACITY = :class_capacity,
             CLASS_STARTTIME = :class_starttime,
             CLASS_ENDTIME = :class_endtime,
             CLASS_PLATFORM = :class_platform,
             SUBJECT_ID = :subject_id,
             TEACHER_ID = :teacher_id
         WHERE CLASS_ID = :classID'
    );
    $updateStmt->execute([
        ':class_name' => trim((string) $_POST['class_name']),
        ':class_duration' => trim((string) $_POST['class_duration']),
        ':class_capacity' => (int) $_POST['class_capacity'],
        ':class_starttime' => $class_starttime,
        ':class_endtime' => $class_endtime,
        ':class_platform' => trim((string) $_POST['class_platform']),
        ':subject_id' => (int) $_POST['subject_id'],
        ':teacher_id' => (int) $_POST['teacher_id'],
        ':classID' => $classID,
    ]);

    echo "<script>
            alert('Class details updated successfully!');
            window.location.href = 'admin-class-register.php';
          </script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Class Details | AI-SAMS</title>
    <link rel="stylesheet" href="css/admin-course-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php require 'sidebar-admin.php'; ?>

    <div class="main-content">
        <div class="header-wrapper">
            <div class="header-title">
                <span>Admin</span>
                <h2>Edit Class Details</h2>
            </div>
            <img src="images/student-icon2.jpg" alt="Admin">
        </div>

        <div class="wrapper">
            <div class="content-wrapper">
                <form class="class-form" method="POST">
                    <div class="form-group">
                        <label for="class-name">Class Name:</label>
                        <input type="text" id="class-name" name="class_name" value="<?= htmlspecialchars((string) $classDetails['CLASS_NAME']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="class-duration">Class Duration:</label>
                        <input type="text" id="class-duration" name="class_duration" value="<?= htmlspecialchars((string) $classDetails['CLASS_DURATION']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="class-capacity">Class Capacity:</label>
                        <input type="number" id="class-capacity" name="class_capacity" value="<?= htmlspecialchars((string) $classDetails['CLASS_CAPACITY']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="class-starttime">Class Start Time:</label>
                        <input type="datetime-local" id="class-starttime" name="class_starttime" value="<?= date('Y-m-d\TH:i', strtotime((string) $classDetails['CLASS_STARTTIME'])) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="class-endtime">Class End Time:</label>
                        <input type="datetime-local" id="class-endtime" name="class_endtime" value="<?= date('Y-m-d\TH:i', strtotime((string) $classDetails['CLASS_ENDTIME'])) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="class-platform">Class Platform:</label>
                        <input type="text" id="class-platform" name="class_platform" value="<?= htmlspecialchars((string) $classDetails['CLASS_PLATFORM']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="subject-id">Subject ID:</label>
                        <input type="number" id="subject-id" name="subject_id" value="<?= htmlspecialchars((string) $classDetails['SUBJECT_ID']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="teacher-id">Teacher ID:</label>
                        <input type="number" id="teacher-id" name="teacher_id" value="<?= htmlspecialchars((string) $classDetails['TEACHER_ID']) ?>" required>
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn-submit">Update Class</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
