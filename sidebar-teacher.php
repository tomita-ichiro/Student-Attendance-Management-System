<?php
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
?>
<div class="sidebar">
    <div class="logo"></div>
    <ul class="menu">
        <li class="<?= $currentPage === 'dashboard-teacher.php' ? 'active' : '' ?>">
            <a href="dashboard-teacher.php">
                <i class="fa-solid fa-house-user"></i>
                <span>Homepage</span>
            </a>
        </li>
        <li class="<?= in_array($currentPage, ['classes-teacher.php', 'view-class-teacher.php'], true) ? 'active' : '' ?>">
            <a href="classes-teacher.php">
                <i class="fa-solid fa-users"></i>
                <span>Classes</span>
            </a>
        </li>
        <li class="<?= in_array($currentPage, ['manage-attendance.php', 'add-attendance-teacher.php'], true) ? 'active' : '' ?>">
            <a href="manage-attendance.php">
                <i class="fa-solid fa-square-check"></i>
                <span>Attendance</span>
            </a>
        </li>
        <li class="<?= $currentPage === 'face-attendance-teacher.php' ? 'active' : '' ?>">
            <a href="face-attendance-teacher.php">
                <i class="fa-solid fa-camera"></i>
                <span>AI Face Scan</span>
            </a>
        </li>
        <li class="<?= $currentPage === 'face-enroll-teacher.php' ? 'active' : '' ?>">
            <a href="face-enroll-teacher.php">
                <i class="fa-solid fa-id-card"></i>
                <span>Face Enroll</span>
            </a>
        </li>
        <li class="logout">
            <a href="logout.php">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>
</div>
