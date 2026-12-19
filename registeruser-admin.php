<?php
require_once 'db_config.php';
session_start();
if (empty($_SESSION['AdminID'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['type'] ?? '') === 'student' && !empty($_POST['Email']) && !empty($_POST['password'])) {
        $stmt = $pdo->prepare(
            'INSERT INTO STUDENTS (STUDENT_NAME, STUDENT_EMAIL, STUDENT_PASSWORD, STUDENT_CONTACTNO, STUDENT_DATEOFBIRTH, STUDENT_GENDER)
             VALUES (:name, :Email, :password, :contactNo, :dob, :gender)'
        );
        $stmt->execute([
            ':name' => trim((string) ($_POST['name'] ?? '')),
            ':Email' => trim((string) $_POST['Email']),
            ':password' => sams_hash_password((string) $_POST['password']),
            ':contactNo' => trim((string) ($_POST['contactNo'] ?? '')),
            ':dob' => (string) ($_POST['dob'] ?? null),
            ':gender' => trim((string) ($_POST['gender'] ?? 'M')),
        ]);
        header('Location: registeruser-admin.php');
        exit;
    }
}

$stmtStud = $pdo->query('SELECT * FROM STUDENTS ORDER BY STUDENT_ID DESC LIMIT 10');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Student Page</title>
    <link rel="stylesheet" href="css/regUser-admin-styles.css">
    <!--Font Awesome Cdn link-->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
        />
</head>
  <body>
    <!-- sidebar -->
  <?php require 'sidebar-admin.php'; ?>

    <!-- Main Content -->
    <div class="main--content">
        <div class="header--wrapper">
            <div class="header--title">
                <span>Admin</span>
                <h2>Register Student</h2>
            </div>
            <div class="user--info">
                <img src="images/manager.png">
            </div>
        </div>

        <div class="content">
            <!-- Teacher and Student Tables -->
            <div class="teacher-student-wrapper">
                <!-- Student Section -->
                <section class="student-list">
                    <h2>Students</h2>
                    <a href="admin-manage-student.php">View All</a>
                    <table class="table" id="studentTable">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>contactNo</th>
                            <th>Student ID</th>
                            <th>Email</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        while ($row = $stmtStud->fetch()) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($row['STUDENT_NAME']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['STUDENT_CONTACTNO']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['STUDENT_ID']) . "</td>"; 
                            echo "<td>" . htmlspecialchars($row['STUDENT_EMAIL']) . "</td>"; 
                            echo "<td>" . "<a href='view-student-admin.php?Student_ID=" . $row['STUDENT_ID'] . "'>View</a>" . "</td>";
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
                </section>
            </div>

            <!-- Register Form -->
            <div class="register-wrapper">
                <h2>Register Student</h2>
                <form action="registeruser-admin.php" method="POST">
                    <div>
                    <input type="radio" id="Student" name="type" value="student" required>
                    <label for="Student">Student</label>
                    </div>
                    <div class="form-group">
                        <label >Name</label>
                        <input type="text"  name="name" required/>
                    </div>
                    <div class="form-group">
                        <label >Password</label>
                        <input type="text"  name="password" required />
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="Email"  name="Email" required />
                    </div>
                    <div class="form-group">
                        <label>Contact No</label>
                        <input type="tel"  name="contactNo"/>
                    </div>
                    <div class="form-group">
                        <label>DOB</label>
                        <input type="date"  name="dob"/>
                    </div>
                    <div class="form-group">
                    <label for="gender">Gender:</label>
                    <select name="gender" id="gender">
                    <option value="M">Male</option>
                    <option value="F">Female</option>   </select>
                    </div>
                    <div class="form-group">
                    <input type="submit" value="Add User">
                    <input type="reset" value="Reset">
                    </div>
                </form>
            </div>
        </div>       
    </body>
</html>
