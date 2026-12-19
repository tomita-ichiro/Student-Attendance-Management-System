<?php
declare(strict_types=1);

require_once 'db_config.php';
session_start();

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $type = trim((string) ($_POST['type'] ?? ''));

    if ($email === '' || $password === '' || !in_array($type, ['student', 'teacher', 'admin'], true)) {
        $errorMessage = 'Please select a role and enter both email and password.';
    } else {
        if ($type === 'student') {
            $stmt = $pdo->prepare('SELECT * FROM STUDENTS WHERE STUDENT_EMAIL = :email');
            $stmt->execute([':email' => $email]);
            $row = $stmt->fetch();

            if ($row && sams_verify_password($password, (string) $row['STUDENT_PASSWORD'])) {
                session_regenerate_id(true);
                $_SESSION['studentID'] = (int) $row['STUDENT_ID'];
                header('Location: dashboard-student.php');
                exit();
            }
            $errorMessage = 'Invalid student email or password.';
        } elseif ($type === 'teacher') {
            $stmt = $pdo->prepare(
                'SELECT s.* FROM STAFFS s
                 JOIN TEACHERS t ON s.STAFF_ID = t.STAFF_ID
                 WHERE s.STAFF_EMAIL = :email'
            );
            $stmt->execute([':email' => $email]);
            $row = $stmt->fetch();

            if ($row && sams_verify_password($password, (string) $row['STAFF_PASSWORD'])) {
                session_regenerate_id(true);
                $_SESSION['teacherID'] = (int) $row['STAFF_ID'];
                header('Location: dashboard-teacher.php');
                exit();
            }
            $errorMessage = 'Invalid teacher email or password.';
        } elseif ($type === 'admin') {
            $stmt = $pdo->prepare(
                'SELECT s.* FROM STAFFS s
                 JOIN ADMINISTRATORS a ON s.STAFF_ID = a.STAFF_ID
                 WHERE s.STAFF_EMAIL = :email'
            );
            $stmt->execute([':email' => $email]);
            $row = $stmt->fetch();

            if ($row && sams_verify_password($password, (string) $row['STAFF_PASSWORD'])) {
                session_regenerate_id(true);
                $_SESSION['AdminID'] = (int) $row['STAFF_ID'];
                header('Location: dashboard-admin.php');
                exit();
            }
            $errorMessage = 'Invalid administrator email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI-SAMS | Student Attendance Management System</title>
    <link rel="stylesheet" href="css/login-page-styles.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        body {
            background: url('images/aisams_bg.png') no-repeat center center fixed;
            background-size: cover;
        }
        .login-alert {
            background: rgba(220, 38, 38, 0.9);
            color: #fff;
            padding: 10px 14px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 14px;
            text-align: center;
        }
        .demo-box {
            margin-top: 16px;
            background: rgba(15, 23, 42, 0.72);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 12px;
            padding: 10px 14px;
            color: #e2e8f0;
            font-size: 12px;
            line-height: 1.5;
        }
        .demo-box strong { color: #93c5fd; }
        .demo-pills {
            display: flex;
            gap: 6px;
            margin-top: 8px;
            flex-wrap: wrap;
        }
        .demo-pill {
            border: 1px solid rgba(147, 197, 253, 0.45);
            background: rgba(37, 99, 235, 0.28);
            color: #fff;
            border-radius: 999px;
            padding: 4px 10px;
            font-size: 11px;
            cursor: pointer;
        }
        .demo-pill:hover {
            background: rgba(37, 99, 235, 0.55);
        }
    </style>
</head>
<body>
<div class="container">
    <div id="login-section">
        <form action="login.php" method="POST" id="loginForm">
            <div class="top">
                <header>AI-SAMS <br> Student Attendance System</header>
            </div>
            <div class="logo"></div>

            <?php if ($errorMessage !== ''): ?>
                <div class="login-alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <div class="two-forms">
                <div class="role-user">
                    <input class="role_input" type="radio" id="student" name="type" value="student" required>
                    <label class="role_label" for="student">Student</label><br>
                    <input class="role_input" type="radio" id="teacher" name="type" value="teacher" required>
                    <label class="role_label" for="teacher">Teacher</label><br>
                    <input class="role_input" type="radio" id="admin" name="type" value="admin" required>
                    <label class="role_label" for="admin">Admin</label><br>
                </div>

                <div class="input-box">
                    <input type="email" id="emailInput" name="email" class="input-field" placeholder="Email" required>
                    <i class="bx bx-user"></i>
                </div>

                <div class="input-box">
                    <input type="password" id="passwordInput" name="password" class="input-field" placeholder="Password" required>
                    <i class="bx bx-lock-alt"></i>
                </div>

                <div class="input-box flex justify-between items-center gap-4">
                    <input type="submit" class="submit" value="Sign In">
                    <input type="reset" class="reset" value="Reset">
                </div>
            </div>

            <div class="demo-box">
                <div><strong>Quick Local Demo Accounts</strong> (password: <code>demo1234</code>)</div>
                <div class="demo-pills">
                    <button type="button" class="demo-pill" onclick="fillDemo('teacher', 'teacher@sams.local')">Teacher (AI Scanner)</button>
                    <button type="button" class="demo-pill" onclick="fillDemo('admin', 'admin@sams.local')">Admin</button>
                    <button type="button" class="demo-pill" onclick="fillDemo('student', 'student@sams.local')">Student</button>
                </div>
            </div>
        </form>
    </div>
</div>
<script>
function fillDemo(role, email) {
    const radio = document.getElementById(role);
    if (radio) radio.checked = true;
    document.getElementById('emailInput').value = email;
    document.getElementById('passwordInput').value = 'demo1234';
}
</script>
</body>
</html>
