<?php
require_once 'db_config.php';
session_start();
if (empty($_SESSION['AdminID'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['type'] ?? '') === 'staff' || ($_POST['type'] ?? '') === 'teacher') {
        if (!empty($_POST['name']) && !empty($_POST['contactNo']) && !empty($_POST['email']) && !empty($_POST['password'])) {
            $stmtStaff = $pdo->prepare(
                'INSERT INTO STAFFS (STAFF_NAME, STAFF_EMAIL, STAFF_PASSWORD, STAFF_CONTACTNO, STAFF_DATEOFBIRTH, STAFF_POSITION, STAFF_SALARY, STAFF_QUALIFICATION, STAFF_HIREDATE)
                 VALUES (:name, :email, :password, :contactNo, :dob, :position, :salary, :qualification, :hireDate)'
            );
            $stmtStaff->execute([
                ':name' => trim((string) $_POST['name']),
                ':email' => trim((string) $_POST['email']),
                ':password' => sams_hash_password((string) $_POST['password']),
                ':contactNo' => trim((string) $_POST['contactNo']),
                ':dob' => (string) ($_POST['dob'] ?? null),
                ':position' => trim((string) ($_POST['position'] ?? 'Staff')),
                ':salary' => (float) ($_POST['salary'] ?? 0),
                ':qualification' => trim((string) ($_POST['qualification'] ?? '')),
                ':hireDate' => (string) ($_POST['hireDate'] ?? date('Y-m-d')),
            ]);

            $staffId = (int) $pdo->lastInsertId();

            if ($_POST['type'] === 'teacher') {
                $stmtTeacher = $pdo->prepare(
                    'INSERT INTO TEACHERS (STAFF_ID, TEACHER_SPECIALIZATION, TEACHER_ACHIEVEMENT, TEACHER_STATUS)
                     VALUES (:staffId, :specialization, :achievement, :status)'
                );
                $stmtTeacher->execute([
                    ':staffId' => $staffId,
                    ':specialization' => trim((string) ($_POST['specialization'] ?? 'General')),
                    ':achievement' => trim((string) ($_POST['achievement'] ?? '')),
                    ':status' => trim((string) ($_POST['status'] ?? 'Active')),
                ]);
            } else {
                $stmtAdmin = $pdo->prepare(
                    'INSERT INTO ADMINISTRATORS (STAFF_ID, ADMIN_ROLE) VALUES (:staffId, :role)'
                );
                $stmtAdmin->execute([
                    ':staffId' => $staffId,
                    ':role' => trim((string) ($_POST['position'] ?? 'Staff Admin')),
                ]);
            }

            header('Location: registerstaff-admin.php');
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Staff Page</title>
    <link rel="stylesheet" href="css/regUser-admin-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <?php require 'sidebar-admin.php'; ?>

    <!-- Main Content -->
    <div class="main--content">
        <div class="header--wrapper">
            <div class="header--title">
                <span>Admin</span>
                <h2>Register Staff</h2>
            </div>
        </div>

        <div class="content">
            <!-- Register Form -->
            <div class="register-wrapper">
                <h2>Register Staff</h2>
                <form action="registerstaff-admin.php" method="POST">
                    <div>
                        <input type="radio" id="staff" name="type" value="staff" required>
                        <label for="staff">Staff</label>
                        <input type="radio" id="teacher" name="type" value="teacher">
                        <label for="teacher">Teacher</label>
                    </div>

                    <div class="form-group">
                        <label for="name">Name</label>
                        <input type="text" name="name" id="name" required />
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="text" name="password" id="password" required />
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" name="email" id="email" required />
                    </div>

                    <div class="form-group">
                        <label for="contactNo">Contact No</label>
                        <input type="tel" name="contactNo" id="contactNo" />
                    </div>

                    <div class="form-group">
                        <label for="dob">DOB</label>
                        <input type="date" name="dob" id="dob" />
                    </div>

                    <div class="form-group">
                        <label for="position">Position</label>
                        <input type="text" name="position" id="position" required />
                    </div>

                    <div class="form-group">
                        <label for="salary">Salary</label>
                        <input type="number" name="salary" id="salary" required />
                    </div>

                    <div class="form-group">
                        <label for="qualification">Qualification</label>
                        <input type="text" name="qualification" id="qualification" required />
                    </div>

                    <div class="form-group">
                        <label for="hireDate">Hire Date</label>
                        <input type="date" name="hireDate" id="hireDate" required />
                    </div>

                    <!-- Teacher Specific Fields -->
                    <div class="teacher-fields" style="display: none;">
                        <div class="form-group">
                            <label for="specialization">Specialization</label>
                            <input type="text" name="specialization" id="specialization" />
                        </div>

                        <div class="form-group">
                            <label for="achievement">Achievement</label>
                            <input type="text" name="achievement" id="achievement" />
                        </div>

                        <div class="form-group">
                            <label for="status">Status</label>
                            <input type="number" name="status" id="status" />
                        </div>
                    </div>

                    <div class="form-group">
                        <input type="submit" value="Add Staff">
                        <input type="reset" value="Reset">
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Toggle teacher fields based on selection
        document.querySelectorAll('input[name="type"]').forEach((input) => {
            input.addEventListener('change', function () {
                const teacherFields = document.querySelector('.teacher-fields');
                if (this.value === 'teacher') {
                    teacherFields.style.display = 'block';
                } else {
                    teacherFields.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>
