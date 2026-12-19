<?php
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
?>
<div class="sidebar">
    <div class="logo"></div>
    <ul class="menu">
        <li class="<?= $currentPage === 'dashboard-student.php' ? 'active' : '' ?>">
            <a href="dashboard-student.php">
                <i class="fa-solid fa-house-user"></i>
                <span>Homepage</span>
            </a>
        </li>
        <li class="<?= $currentPage === 'attendance-student.php' ? 'active' : '' ?>">
            <a href="attendance-student.php">
                <i class="fa-regular fa-calendar-days"></i>
                <span>Attendance</span>
            </a>
        </li>
        <li class="<?= $currentPage === 'course-student.php' ? 'active' : '' ?>">
            <a href="course-student.php">
                <i class="fa-solid fa-book"></i>
                <span>Enroll</span>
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
