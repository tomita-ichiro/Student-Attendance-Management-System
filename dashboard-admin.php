<?php
declare(strict_types=1);

require_once 'db_config.php';
session_start();

if (empty($_SESSION['AdminID'])) {
    header('Location: login.php');
    exit();
}

$totalStudents = (int) (($pdo->query('SELECT COUNT(*) AS CNT FROM STUDENTS')->fetch()['CNT']) ?? 0);
$totalStaff = (int) (($pdo->query('SELECT COUNT(*) AS CNT FROM STAFFS')->fetch()['CNT']) ?? 0);
$totalClasses = (int) (($pdo->query('SELECT COUNT(*) AS CNT FROM CLASSES')->fetch()['CNT']) ?? 0);
$totalFaceProfiles = (int) (($pdo->query('SELECT COUNT(DISTINCT STUDENT_ID) AS CNT FROM STUDENT_FACE_PROFILES')->fetch()['CNT']) ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Admin Dashboard | AI-SAMS</title>
    <link rel="stylesheet" href="css/dashboard-admin-style.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>
<body>
    <?php require 'sidebar-admin.php'; ?>

    <div class="main--content">
        <div class="header--wrapper">
            <div class="header--title">
                <span>Admin</span>
                <h2>Dashboard</h2>
            </div>
            <div class="user--info">
                <img src="images/manager.png" alt="Admin" />
            </div>
        </div>

        <div class="card--container">
            <h3 class="main--title">System Summary</h3>
            <div class="card--wrapper">
                <div class="payment--card light-blue">
                    <div class="card--header">
                        <div class="amount">
                            <span class="title">Students &amp; Staff</span>
                            <span class="card-detail"><?= $totalStudents ?> Students · <?= $totalStaff ?> Staff</span>
                        </div>
                        <i class="fas fa-user icon dark-blue"></i>
                    </div>
                </div>

                <div class="payment--card light-purple">
                    <div class="card--header">
                        <div class="amount">
                            <span class="title">Active Classes</span>
                            <span class="card-detail">Total Classes: <?= $totalClasses ?></span>
                        </div>
                        <i class="fas fa-briefcase icon dark-purple"></i>
                    </div>
                </div>

                <div class="payment--card light-red">
                    <div class="card--header">
                        <div class="amount">
                            <span class="title">AI Face Profiles</span>
                            <span class="card-detail">Enrolled: <?= $totalFaceProfiles ?> / <?= $totalStudents ?></span>
                        </div>
                        <i class="fas fa-id-card icon dark-red"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
