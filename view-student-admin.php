<?php
require_once 'db_config.php';
session_start();
if (empty($_SESSION['AdminID'])) {
    header('Location: login.php');
    exit();
}

$studentID = isset($_GET['Student_ID']) ? (int) $_GET['Student_ID'] : 0;
if ($studentID <= 0) {
    echo 'Error: Student ID is missing.';
    exit;
}

$stmtStud = $pdo->prepare('SELECT * FROM STUDENTS WHERE STUDENT_ID = :studentID');
$stmtStud->execute([':studentID' => $studentID]);
$row = $stmtStud->fetch();

if (!$row) {
    die('Student not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete'])) {
        $stmtDelete = $pdo->prepare('DELETE FROM STUDENTS WHERE STUDENT_ID = :studentID');
        $stmtDelete->execute([':studentID' => $studentID]);
        echo "<script>
            alert('Student record deleted successfully!');
            window.location.href = 'admin-manage-student.php';
          </script>";
        exit;
    }

    if (!empty($_POST['name']) && !empty($_POST['contactNo']) && !empty($_POST['Email']) && !empty($_POST['dob']) && isset($_POST['gender'])) {
        $stmtUpdate = $pdo->prepare(
            'UPDATE STUDENTS
             SET STUDENT_NAME = :name,
                 STUDENT_CONTACTNO = :contactNo,
                 STUDENT_DATEOFBIRTH = :dob,
                 STUDENT_EMAIL = :email,
                 STUDENT_GENDER = :gender
             WHERE STUDENT_ID = :studentID'
        );
        $stmtUpdate->execute([
            ':name' => trim((string) $_POST['name']),
            ':contactNo' => trim((string) $_POST['contactNo']),
            ':dob' => (string) $_POST['dob'],
            ':email' => trim((string) $_POST['Email']),
            ':gender' => trim((string) $_POST['gender']),
            ':studentID' => $studentID,
        ]);
        echo "<script>
            alert('Student record updated successfully!');
            window.location.href = 'view-student-admin.php?Student_ID=" . $studentID . "';
          </script>";
        exit;
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View User</title>
    <link rel="stylesheet" href="css/view-user-admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <?php 
        require 'sidebar-admin.php';
    ?>

    <!-- Main Content -->
    <div class="main-content"> 
        <!-- Header -->
        <div class="header-wrapper"> 
            <div class="header-title"> 
                <span>Admin</span> 
                <h2>Update User</h2> 
            </div> 
            <img src="images/manager.png" alt=""> 
        </div> 
        
        <!-- Form -->
        <div class="form-container">
            <div class="view-user">
                <form action="view-student-admin.php?Student_ID=<?php echo htmlspecialchars($row['STUDENT_ID']) ?>" method="POST">
                    <label for="Student_ID">Student ID: <?php echo htmlspecialchars($row['STUDENT_ID']) ?></label>
                    <label for="name">Username:</label>
                    <input type="text" id="name" name="name" placeholder="Enter name" value="<?php echo htmlspecialchars($row['STUDENT_NAME']) ?>" required>

                    <label for="Email">Email</label>
                    <input type="email" id="Email" name="Email" placeholder="Enter email" value="<?php echo htmlspecialchars($row['STUDENT_EMAIL']) ?>" required>

                    <div class="form-group">
                        <label>Contact No</label>
                        <input type="tel"  name="contactNo" value="<?php echo htmlspecialchars($row['STUDENT_CONTACTNO']) ?>" required/>
                    </div>
                    <div class="form-group">
                        <label>DOB</label>
                        <input type="date" name="dob" value="<?php echo htmlspecialchars(date('Y-m-d', strtotime($row['STUDENT_DATEOFBIRTH']))) ?>" required />

                    </div>

                    <div class="form-group">
                        <label for="gender">Gender:</label>
                        <select name="gender" id="gender">
                            <option value="M" <?php echo (htmlspecialchars($row['STUDENT_GENDER']) == 'M') ? 'selected' : ''; ?>>Male</option>
                            <option value="F" <?php echo (htmlspecialchars($row['STUDENT_GENDER']) == 'F') ? 'selected' : ''; ?>>Female</option>
                        </select>
                    </div>

                    <div class="buttons">
                        <a class="btn btn-return" href="admin-manage-student.php">Return</a>
                        <input type="submit" class="btn btn-update" value="UPDATE">
                        <input type="submit" name="delete" class="btn btn-delete" value="DELETE">
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
