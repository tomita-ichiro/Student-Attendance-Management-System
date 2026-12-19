<?php
declare(strict_types=1);

require_once 'db_config.php';
session_start();

if (empty($_SESSION['teacherID'])) {
    header('Location: login.php');
    exit();
}

$teacherID = (int) $_SESSION['teacherID'];
$stmt = $pdo->prepare('SELECT CLASS_ID, CLASS_NAME, CLASS_PLATFORM FROM CLASSES WHERE TEACHER_ID = :teacherID ORDER BY CLASS_ID DESC');
$stmt->execute([':teacherID' => $teacherID]);
$classes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Classes | AI-SAMS</title>
    <link rel="stylesheet" href="css/classes-teacher-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php require 'sidebar-teacher.php'; ?>

    <div class="main-content">
        <div class="header-wrapper">
            <div class="header-title">
                <span>Teacher</span>
                <h2>Classes</h2>
            </div>
            <img src="images/teacher.png" alt="Teacher">
        </div>

        <div class="tabular-wrapper">
            <h3 class="main-title">Assigned Classes</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Bil.</th>
                            <th>Class</th>
                            <th>Platform / Venue</th>
                            <th>Action</th>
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
                                        <a href="view-class-teacher.php?classID=<?= (int) $row['CLASS_ID'] ?>">View Roster</a> |
                                        <a href="face-attendance-teacher.php?classId=<?= (int) $row['CLASS_ID'] ?>">AI Face Scan</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4">No classes found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
