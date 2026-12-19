<?php
require_once 'db_config.php';
session_start();
if (empty($_SESSION['AdminID'])) {
    header('Location: login.php');
    exit();
}

$sqlStaff = "SELECT 
                s.STAFF_NAME, 
                s.STAFF_CONTACTNO, 
                s.STAFF_EMAIL, 
                s.STAFF_POSITION, 
                s.STAFF_HIREDATE, 
                s.STAFF_ID
             FROM STAFFS s 
             LEFT JOIN TEACHERS t ON s.STAFF_ID = t.STAFF_ID
             WHERE t.STAFF_ID IS NULL 
             ORDER BY s.STAFF_ID DESC";
$stmtStaff = $pdo->query($sqlStaff);

$sqlTeacher = "SELECT 
                    s.STAFF_NAME, 
                    s.STAFF_CONTACTNO, 
                    s.STAFF_EMAIL, 
                    s.STAFF_POSITION, 
                    s.STAFF_HIREDATE, 
                    t.TEACHER_SPECIALIZATION, 
                    t.TEACHER_ACHIEVEMENT, 
                    t.TEACHER_STATUS, 
                    s.STAFF_ID 
                FROM STAFFS s 
                JOIN TEACHERS t ON s.STAFF_ID = t.STAFF_ID 
                ORDER BY s.STAFF_ID DESC";
$stmtTeacher = $pdo->query($sqlTeacher);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Class</title>
    <link rel="stylesheet" href="css/admin-manage-student.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>
    <!-- Sidebar -->
    <?php require 'sidebar-admin.php'; ?>

    <div class="main-content">
        <div class="header-wrapper">
            <div class="header-title">
                <span>Admin</span>
                <h2>Manage Staff & Teachers</h2>
            </div>
            <img src="images/manager.png">
        </div>

        <!-- Staff Table (without teachers) -->
        <div class="tabular-wrapper">
            <h3 class="main-title">Staff</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Bil.</th>
                            <th>Name</th>
                            <th>Contact No</th>
                            <th>Staff ID</th>
                            <th>Email</th>
                            <th>Position</th>
                            <th>Hire Date</th>

                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    // Fetch the rows and display them for staff
                    $index = 1;
                    while ($row = $stmtStaff->fetch()) {
                        echo "<tr>";
                        echo "<td>" . $index . "</td>";
                        echo "<td>" . htmlspecialchars($row['STAFF_NAME']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['STAFF_CONTACTNO']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['STAFF_ID']) . "</td>"; // Assuming `staff_id` is a field
                        echo "<td>" . htmlspecialchars($row['STAFF_EMAIL']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['STAFF_POSITION']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['STAFF_HIREDATE']) . "</td>";
                        echo "</tr>";
                        $index++;
                    }

                    // Check if no staff records were found
                    if ($index == 1) {
                        echo "<tr><td colspan='8'>No staff found</td></tr>";
                    }

                    // Close the staff query
                    // Staff query complete
                    ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Teachers Table -->
        <div class="tabular-wrapper">
            <h3 class="main-title">Teachers</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Bil.</th>
                            <th>Name</th>
                            <th>Contact No</th>
                            <th>Staff ID</th>
                            <th>Email</th>
                            <th>Position</th>
                            <th>Hire Date</th>
                            <th>Specialization</th>
                            <th>Achievement</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    // Fetch the rows and display them for teachers
                    $index = 1;
                    while ($row = $stmtTeacher->fetch()) {
                        echo "<tr>";
                        echo "<td>" . $index . "</td>";
                        echo "<td>" . htmlspecialchars($row['STAFF_NAME']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['STAFF_CONTACTNO']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['STAFF_ID']) . "</td>"; // Assuming `staff_id` is a field
                        echo "<td>" . htmlspecialchars($row['STAFF_EMAIL']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['STAFF_POSITION']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['STAFF_HIREDATE']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['TEACHER_SPECIALIZATION']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['TEACHER_ACHIEVEMENT']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['TEACHER_STATUS']) . "</td>";
                        echo "</tr>";
                        $index++;
                    }

                    // Check if no teacher records were found
                    if ($index == 1) {
                        echo "<tr><td colspan='11'>No teachers found</td></tr>";
                    }

                    // Close the teacher query
                    // Teacher query complete
                    ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>
</html>
