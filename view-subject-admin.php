<?php
require_once 'db_config.php';
session_start();
if (empty($_SESSION['AdminID'])) {
    header('Location: login.php');
    exit();
}

if (!isset($_GET['SUBJECT_ID']) || empty($_GET['SUBJECT_ID'])) {
    die('Error: SUBJECT_ID is required.');
}

$subjectID = (int) $_GET['SUBJECT_ID'];

$stmt = $pdo->prepare('SELECT * FROM SUBJECTS WHERE SUBJECT_ID = :subjectID');
$stmt->execute([':subjectID' => $subjectID]);
$subjectDetails = $stmt->fetch();

if (!$subjectDetails) {
    die('Subject not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $updateStmt = $pdo->prepare(
        'UPDATE SUBJECTS
         SET SUBJECT_NAME = :subject_name,
             SUBJECT_DESCRIPTION = :subject_description,
             SUBJECT_LISTOFCONTENT = :subject_LOC,
             SUBJECT_DIFFICULTY = :subject_difficulty
         WHERE SUBJECT_ID = :subjectID'
    );
    $updateStmt->execute([
        ':subject_name' => trim((string) $_POST['subject_name']),
        ':subject_description' => trim((string) $_POST['subject_description']),
        ':subject_LOC' => trim((string) $_POST['subject_LOC']),
        ':subject_difficulty' => trim((string) $_POST['subject_difficulty']),
        ':subjectID' => $subjectID,
    ]);

    echo "<script>
            alert('Subject details updated successfully!');
            window.location.href = 'admin-subject-register.php';
          </script>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Subject Details</title>
    <link rel="stylesheet" href="css/admin-course-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <?php require 'sidebar-admin.php'; ?>

    <div class="main-content">
        <div class="header-wrapper">
            <div class="header-title">
                <span>Admin</span>
                <h2>Edit Subject Details</h2>
            </div>
            <img src="images/student-icon2.jpg" alt="">
        </div>

        <div class="wrapper">
            <div class="content-wrapper">
                <form class="subject-form" method="POST">
                    <div class="form-group">
                        <label for="subject-name">Subject Name:</label>
                        <input type="text" id="subject-name" name="subject_name" value="<?= htmlspecialchars($subjectDetails['SUBJECT_NAME']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="subject-description">Subject Description:</label>
                        <input type="text" id="subject-description" name="subject_description" value="<?= htmlspecialchars($subjectDetails['SUBJECT_DESCRIPTION']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="subject-LOC">Subject List of Content:</label>
                        <input type="text" id="subject-LOC" name="subject_LOC" value="<?= htmlspecialchars($subjectDetails['SUBJECT_LISTOFCONTENT']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="subject-difficulty">Subject Difficulty (1-10):</label>
                        <input type="number" id="subject-difficulty" name="subject_difficulty" value="<?= htmlspecialchars($subjectDetails['SUBJECT_DIFFICULTY']) ?>" required>
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn-submit">Update Subject</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>


