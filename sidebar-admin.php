<?php
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
?>
<div class="sidebar">
    <div class="logo"></div>
    <ul class="menu">
        <li class="<?= $currentPage === 'dashboard-admin.php' ? 'active' : '' ?>">
            <a href="dashboard-admin.php">
                <i class="fa-solid fa-house-user"></i>
                <span>Homepage</span>
            </a>
        </li>
        <li class="dropdown <?= in_array($currentPage, ['registeruser-admin.php', 'registerstaff-admin.php', 'admin-manage-student.php', 'admin-manage-staff.php', 'view-student-admin.php'], true) ? 'active' : '' ?>">
            <a href="#">
                <i class="fa-solid fa-users"></i>
                <span>User</span>
            </a>
            <ul class="dropdown-menu">
                <li><a href="registeruser-admin.php">Register Student</a></li>
                <li><a href="registerstaff-admin.php">Register Staff</a></li>
                <li><a href="admin-manage-student.php">Manage Student</a></li>
                <li><a href="admin-manage-staff.php">View Staff</a></li>
            </ul>
        </li>
        <li class="<?= in_array($currentPage, ['admin-class-register.php', 'view-class-admin.php'], true) ? 'active' : '' ?>">
            <a href="admin-class-register.php">
                <i class="fa-solid fa-book"></i>
                <span>Create Class</span>
            </a>
        </li>
        <li class="<?= in_array($currentPage, ['admin-subject-register.php', 'view-subject-admin.php'], true) ? 'active' : '' ?>">
            <a href="admin-subject-register.php">
                <i class="fa-solid fa-pencil"></i>
                <span>Create Subject</span>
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
